#!/usr/bin/env python3
"""
ICCT Queue - Arduino UNO Serial Bridge

Double-click START_BRIDGE.bat or run:
  pip install pyserial requests
  python serial_bridge.py
"""

import json
import sys
import time
from datetime import datetime
from pathlib import Path

try:
    import serial
    import serial.tools.list_ports
    import requests
except ImportError:
    print("Install dependencies: pip install pyserial requests")
    sys.exit(1)

HERE = Path(__file__).resolve().parent
CONFIG_PATH = HERE / "bridge_config.json"
STATUS_PATH = HERE / "bridge_status.json"

DEFAULT_CONFIG = {
    "serial_port": "auto",
    "api_url": "http://localhost/icct-queue-thesis/api/rfid_tap.php",
    "baud": 9600,
}


def load_config() -> dict:
    if CONFIG_PATH.exists():
        with CONFIG_PATH.open(encoding="utf-8") as f:
            data = json.load(f)
        cfg = DEFAULT_CONFIG.copy()
        cfg.update(data)
        return cfg
    return DEFAULT_CONFIG.copy()


def write_status(**fields) -> None:
    payload = {
        "updated_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        **fields,
    }
    with STATUS_PATH.open("w", encoding="utf-8") as f:
        json.dump(payload, f, indent=2)


def find_arduino_port():
    for port in serial.tools.list_ports.comports():
        desc = (port.description or "").upper()
        hwid = (port.hwid or "").upper()
        if "ARDUINO" in desc or "CH340" in desc or "USB SERIAL" in desc or "2341" in hwid:
            return port.device
    ports = list(serial.tools.list_ports.comports())
    return ports[0].device if ports else None


def open_serial(cfg: dict) -> serial.Serial:
    port = cfg["serial_port"]
    if port == "auto":
        port = find_arduino_port()
        if not port:
            raise serial.SerialException("No USB serial port found. Plug in Arduino UNO.")

    ser = serial.Serial(port, int(cfg["baud"]), timeout=1)
    print(f"Connected: {port} @ {cfg['baud']} baud")
    return ser


def post_tap(api_url: str, uid: str, service_code: str) -> dict:
    payload = {"uid": uid, "service_code": service_code}
    r = requests.post(api_url, json=payload, timeout=10)
    try:
        return r.json()
    except json.JSONDecodeError:
        return {"ok": False, "error": f"Bad JSON (HTTP {r.status_code})"}


def main() -> None:
    cfg = load_config()
    api_url = cfg["api_url"]

    print("=" * 50)
    print("ICCT Queue - Arduino UNO Bridge")
    print("=" * 50)
    print(f"API: {api_url}")
    print("Keep this window open while the kiosk is running.")
    print()

    write_status(connected=False, message="Starting bridge...")

    try:
        ser = open_serial(cfg)
    except serial.SerialException as e:
        write_status(connected=False, message=str(e))
        print(f"ERROR: {e}")
        print("Edit bridge_config.json and set serial_port to COMx from Arduino IDE.")
        sys.exit(1)

    time.sleep(2)
    write_status(connected=True, message="Bridge ready. Scan RFID on kiosk.")

    while True:
        line = ser.readline().decode("utf-8", errors="ignore").strip()
        if not line:
            continue

        if not line.startswith("{") and not line.startswith("OK:") and not line.startswith("ERR:"):
            print(f"[arduino] {line}")
            continue

        if not line.startswith("{"):
            continue

        try:
            data = json.loads(line)
        except json.JSONDecodeError:
            print(f"[skip] bad json: {line}")
            continue

        if data.get("event") != "rfid_tap":
            continue

        uid = str(data.get("uid", "")).strip().upper()
        service_code = str(data.get("service_code", "REG")).strip().upper()
        print(f"[tap] uid={uid} service={service_code}")

        write_status(connected=True, message="Processing tap...", last_uid=uid, last_service=service_code)

        try:
            result = post_tap(api_url, uid, service_code)
            if result.get("ok"):
                ticket = result.get("ticket", {})
                service = result.get("service", {})
                student = result.get("student", {})
                ticket_no = str(ticket.get("ticket_no", ""))
                window = service.get("window_no", "?")
                print(f"  OK -> {ticket_no} | Window {window}")
                ser.write(f"OK:{ticket_no}:W{window}\n".encode())
                write_status(
                    connected=True,
                    message="Last tap OK",
                    last_uid=uid,
                    last_service=service_code,
                    last_ticket=ticket_no,
                    last_window=window,
                    last_student=student.get("fullname", ""),
                    last_error="",
                )
            else:
                err = str(result.get("error", "unknown"))
                print(f"  FAIL -> {err}")
                ser.write(f"ERR:{err}\n".encode())
                write_status(connected=True, message="API error", last_error=err)
        except requests.RequestException as e:
            print(f"  HTTP error: {e}")
            ser.write("ERR:server\n".encode())
            write_status(connected=True, message="Cannot reach XAMPP", last_error=str(e))


if __name__ == "__main__":
    main()
