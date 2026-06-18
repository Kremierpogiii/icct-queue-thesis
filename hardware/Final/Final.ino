#include <SPI.h>
#include <MFRC522.h>
#include <LiquidCrystal.h>
#include <Keypad.h>

// RFID Configuration
#define SS_PIN 10
#define RST_PIN 9
MFRC522 myRFID(SS_PIN, RST_PIN);

// LCD Configuration (RS, E, D4, D5, D6, D7)
LiquidCrystal lcd(2, 3, 4, 5, 6, 7);

// Keypad Configuration
const byte ROWS = 4;
const byte COLS = 4;

char hexaKeys[ROWS][COLS] = {
  {'1','2','3','A'},
  {'4','5','6','B'},
  {'7','8','9','C'},
  {'*','0','#','D'}
};

byte rowPins[ROWS] = {A3, A2, A1, A0};
byte colPins[COLS] = {A5, A4, 1, 8};

Keypad customKeypad = Keypad(makeKeymap(hexaKeys), rowPins, colPins, ROWS, COLS);

enum SystemState { WAIT_FOR_RFID, SELECT_DOC, CONFIRMATION, AWAITING_SERVER };
SystemState currentState = WAIT_FOR_RFID;

String studentUID = "";
char selectedChoice = ' ';

// Maps keypad choice to website service codes (database.sql services table)
const char* serviceCodeForChoice(char choice) {
  if (choice == '1') return "PROS";  // Prospectus -> Window 2
  if (choice == '2') return "REG";   // SOG / grades -> Window 1
  if (choice == '3') return "ENR";   // Letter -> Window 3
  return "REG";
}

void showTicketOnLcd(const String& ticket, int windowNo) {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Ticket:");
  lcd.setCursor(0, 1);
  // LCD is 16 chars — show tail of ticket number if long
  if (ticket.length() > 16) {
    lcd.print(ticket.substring(ticket.length() - 16));
  } else {
    lcd.print(ticket);
  }
  delay(2500);

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Go to Window:");
  lcd.setCursor(0, 1);
  lcd.print("Window ");
  lcd.print(windowNo);
  delay(5000);
}

void setup() {
  Serial.begin(9600);
  SPI.begin();
  myRFID.PCD_Init();
  lcd.begin(16, 2);
  showWelcomeMessage();
}

void loop() {
  char key = customKeypad.getKey();

  // Response from PC bridge (serial_bridge.py on XAMPP PC)
  if (Serial.available()) {
    String resp = Serial.readStringUntil('\n');
    resp.trim();

    if (resp.startsWith("OK:")) {
      int wPos = resp.lastIndexOf(":W");
      if (wPos > 0) {
        String ticket = resp.substring(3, wPos);
        int windowNo = resp.substring(wPos + 2).toInt();
        showTicketOnLcd(ticket, windowNo);
        currentState = WAIT_FOR_RFID;
        showWelcomeMessage();
      }
    } else if (resp.startsWith("ERR:")) {
      lcd.clear();
      lcd.setCursor(0, 0);
      lcd.print("Server error!");
      lcd.setCursor(0, 1);
      String err = resp.substring(4);
      if (err.length() > 16) err = err.substring(0, 16);
      lcd.print(err);
      delay(3000);
      currentState = WAIT_FOR_RFID;
      showWelcomeMessage();
    }
    return;
  }

  if (currentState == AWAITING_SERVER) {
    return;
  }

  switch (currentState) {
    case WAIT_FOR_RFID:
      if (!myRFID.PICC_IsNewCardPresent() || !myRFID.PICC_ReadCardSerial()) {
        return;
      }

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
      if (key) {
        if (key == '1' || key == '2' || key == '3') {
          selectedChoice = key;
          currentState = CONFIRMATION;
          showConfirmationMenu();
        } else {
          lcd.clear();
          lcd.setCursor(0, 0);
          lcd.print("Invalid Choice!");
          delay(1200);
          showSelectionMenu();
        }
      }
      break;

    case CONFIRMATION:
      if (key) {
        if (key == 'A') {
          const char* svc = serviceCodeForChoice(selectedChoice);

          lcd.clear();
          lcd.setCursor(0, 0);
          lcd.print("Sending...");
          currentState = AWAITING_SERVER;

          Serial.print("{\"event\":\"rfid_tap\",\"uid\":\"");
          Serial.print(studentUID);
          Serial.print("\",\"service_code\":\"");
          Serial.print(svc);
          Serial.println("\"}");
        } else if (key == 'B') {
          currentState = SELECT_DOC;
          showSelectionMenu();
        }
      }
      break;
  }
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
