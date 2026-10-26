# Troubleshooting Guide

If you experience issues while running CampusAI, refer to the common problems below.

## 1. Application Won't Start (Port 8000 Error)
**Symptom:** `Start Campus AI.bat` closes immediately or says port 8000 is occupied.
**Solution:**
Another program (like another web server or Skype) is using port 8000. 
The startup script will automatically try port 8080. If that fails, edit `Start Campus AI.bat` and change `set APP_PORT=8000` to `set APP_PORT=8888`.

## 2. Database Connection Failed
**Symptom:** `[ERROR] MySQL database is currently offline or unreachable.`
**Solution:**
1. Ensure XAMPP is open and the **MySQL** service has a green background indicating it is running.
2. Ensure your credentials in `.env` match your database (default XAMPP uses `root` and an empty password).
3. If you changed your MySQL port from `3306`, you must update `.env` or your PHP configuration.

## 3. AI Chatbot is Unresponsive or Shows Network Errors
**Symptom:** `[System Error] Ollama Provider timeout or network failure. Is Ollama running on http://127.0.0.1:11434?`
**Cause:** Ollama is not installed or the Ollama service is not running on port 11434.
**Solution:**
- **Easy 1-Click Fix:** Double-click **`install_ollama.bat`** in the project folder. It will download and install Ollama, start the service, and download the `qwen2.5:3b` AI model automatically.
- **Manual Fix:**
  1. Download and install Ollama from [https://ollama.com/download](https://ollama.com/download).
  2. Open Command Prompt and run: `ollama run qwen2.5:3b`.
  3. Verify by visiting `http://127.0.0.1:11434` in your browser (it should show "Ollama is running").
- **Cloud Alternative (No local installation needed):**
  If you don't want to install Ollama locally, you can use Groq (100% Free):
  1. Get a free API key from [https://console.groq.com/keys](https://console.groq.com/keys).
  2. In `.env`, set:
     ```env
     AI_PROVIDER=groq
     GROQ_API_KEY=gsk_your_key_here
     ```

## 4. Blank Page or "500 Internal Server Error"
**Symptom:** You can see the login screen, but submitting a form causes a blank page.
**Solution:**
Check the `CampusAI Server` command prompt window that opened in the background. It will print any fatal PHP errors. You may be missing a PHP extension (like `pdo_mysql`) which can be enabled in XAMPP's `php.ini`.

## 5. Cannot Login (Invalid Credentials)
**Symptom:** Setup is complete, but no passwords work.
**Solution:**
You likely forgot to import the original database. The default `.env` creates a connection, but the tables must be imported via `campusai.sql`. Follow the steps in `DATABASE_MIGRATION.md`.
