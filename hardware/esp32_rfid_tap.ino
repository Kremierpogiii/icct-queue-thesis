/*
 * ICCT Queue - ESP32 WiFi RFID Tap (standalone kiosk)
 *
 * Hardware: ESP32 + MFRC522 + LCD + Keypad (same pins as UNO sketch where possible)
 * Connects directly to your XAMPP website — no PC bridge needed.
 *
 * Board: ESP32 Dev Module
 * Libraries: MFRC522, LiquidCrystal, Keypad, WiFi, HTTPClient, ArduinoJson
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <SPI.h>
#include <MFRC522.h>
#include <LiquidCrystal.h>
#include <Keypad.h>

// --- WiFi (set your router credentials) ---
const char* WIFI_SSID = "YOUR_WIFI_NAME";
const char* WIFI_PASS = "YOUR_WIFI_PASSWORD";

// Use your PC LAN IP — NOT "localhost" from the ESP32
// Find it: ipconfig → IPv4 Address (e.g. 192.168.5.52)
const char* API_URL = "http://192.168.5.52/icct-queue-thesis/api/rfid_tap.php";

// RFID
#define SS_PIN 5
#define RST_PIN 22
MFRC522 myRFID(SS_PIN, RST_PIN);

// LCD (adjust pins for your ESP32 wiring)
LiquidCrystal lcd(2, 3, 4, 5, 6, 7);

// Keypad (same as Final.ino)
const byte ROWS = 4;
const byte COLS = 4;
char hexaKeys[ROWS][COLS] = {
  {'1','2','3','A'},
  {'4','5','6','B'},
  {'7','8','9','C'},
  {'*','0','#','D'}
};
byte rowPins[ROWS] = {32, 33, 25, 26};
byte colPins[COLS] = {27, 14, 12, 13};
Keypad customKeypad = Keypad(makeKeymap(hexaKeys), rowPins, colPins, ROWS, COLS);

enum SystemState { WAIT_FOR_RFID, SELECT_DOC, CONFIRMATION };
SystemState currentState = WAIT_FOR_RFID;

String studentUID = "";
char selectedChoice = ' ';

char serviceCodeForChoice(char choice) {
  if (choice == '1') return "PROS";  // Prospectus -> Window 2
  if (choice == '2') return "REG";   // SOG / grades -> Window 1
  if (choice == '3') return "ENR";   // Letter / enrollment -> Window 3
  return "REG";
}

void showWelcomeMessage() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("  STUDENT PLS ");
  lcd.setCursor(0, 1);
  lcd.print("Scan RFID Card..");
}

void showSelectionMenu() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("S1:Pros S2:SOG");
  lcd.setCursor(0, 1);
  lcd.print("S3:Letter");
}

void showConfirmationMenu() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Selected: ");
  if (selectedChoice == '1') lcd.print("Pros");
  if (selectedChoice == '2') lcd.print("SOG");
  if (selectedChoice == '3') lcd.print("Letter");
  lcd.setCursor(0, 1);
  lcd.print("S4=Conf  S8=Back");
}

bool sendToWebsite(const String& uid, const char* serviceCode) {
  if (WiFi.status() != WL_CONNECTED) {
    lcd.clear();
    lcd.print("WiFi offline!");
    return false;
  }

  HTTPClient http;
  http.begin(API_URL);
  http.addHeader("Content-Type", "application/json");

  StaticJsonDocument<128> doc;
  doc["uid"] = uid;
  doc["service_code"] = serviceCode;
  String body;
  serializeJson(doc, body);

  int code = http.POST(body);
  String response = http.getString();
  http.end();

  if (code != 200) {
    lcd.clear();
    lcd.print("Server error");
    return false;
  }

  StaticJsonDocument<512> res;
  if (deserializeJson(res, response)) {
    lcd.clear();
    lcd.print("Bad response");
    return false;
  }

  if (!res["ok"]) {
    lcd.clear();
    lcd.print("API error");
    return false;
  }

  const char* ticketNo = res["ticket"]["ticket_no"];
  int windowNo = res["service"]["window_no"];

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Ticket:");
  lcd.setCursor(0, 1);
  lcd.print(ticketNo);
  delay(2000);

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Go to Window:");
  lcd.setCursor(0, 1);
  lcd.print("Window ");
  lcd.print(windowNo);
  delay(5000);

  return true;
}

void setup() {
  Serial.begin(115200);
  lcd.begin(16, 2);
  SPI.begin();
  myRFID.PCD_Init();

  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  lcd.print("Connecting WiFi");
  int tries = 0;
  while (WiFi.status() != WL_CONNECTED && tries < 30) {
    delay(500);
    tries++;
  }

  if (WiFi.status() == WL_CONNECTED) {
    lcd.clear();
    lcd.print("WiFi OK");
    delay(1000);
  } else {
    lcd.clear();
    lcd.print("WiFi FAILED");
    delay(2000);
  }

  showWelcomeMessage();
}

void loop() {
  char key = customKeypad.getKey();

  switch (currentState) {
    case WAIT_FOR_RFID:
      if (!myRFID.PICC_IsNewCardPresent() || !myRFID.PICC_ReadCardSerial()) return;

      studentUID = "";
      for (byte i = 0; i < myRFID.uid.size; i++) {
        if (myRFID.uid.uidByte[i] < 0x10) studentUID.concat("0");
        studentUID.concat(String(myRFID.uid.uidByte[i], HEX));
      }
      studentUID.toUpperCase();
      myRFID.PICC_HaltA();

      currentState = SELECT_DOC;
      showSelectionMenu();
      delay(500);
      break;

    case SELECT_DOC:
      if (key == '1' || key == '2' || key == '3') {
        selectedChoice = key;
        currentState = CONFIRMATION;
        showConfirmationMenu();
      } else if (key) {
        lcd.clear();
        lcd.print("Invalid Choice!");
        delay(1200);
        showSelectionMenu();
      }
      break;

    case CONFIRMATION:
      if (key == 'A') {
        const char* svc = serviceCodeForChoice(selectedChoice);
        lcd.clear();
        lcd.print("Sending...");
        sendToWebsite(studentUID, svc);
        currentState = WAIT_FOR_RFID;
        showWelcomeMessage();
      } else if (key == 'B') {
        currentState = SELECT_DOC;
        showSelectionMenu();
      }
      break;
  }
}
