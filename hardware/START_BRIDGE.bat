@echo off
title ICCT Queue - Arduino Bridge
cd /d "%~dp0"

echo Installing Python packages (if needed)...
python -m pip install pyserial requests --quiet

echo.
python serial_bridge.py

echo.
echo Bridge stopped.
pause
