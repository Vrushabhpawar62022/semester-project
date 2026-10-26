# Portability & Deployment Options

CampusAI is designed to be highly portable while maintaining strict data privacy via Local AI inference.

## Option A: Portable Offline Windows Package (Recommended)

This is the easiest way to run the software on another computer inside your local network or for demonstrations.

**How it works:**
The application runs locally on the target Windows machine. The database (MySQL) and AI (Ollama) run on the same machine, meaning **zero reliance on the internet**.

**Prerequisites & Footprint:**
*   **Disk Space:** ~3 GB (mainly due to the ~1.9 GB size of the `qwen2.5:3b` AI model).
*   **Hardware:** Requires a CPU capable of running Ollama and at least 8GB of RAM for smooth AI inference.
*   **Dependencies:** PHP 8+, MySQL (e.g. XAMPP), and Ollama. 

**Setup:**
1. Install XAMPP and Ollama on the target machine.
2. Copy the `CampusAI` project folder.
3. Import the database (see `DATABASE_MIGRATION.md`).
4. Run `Start Campus AI.bat`.

**Security Note:**
The `Start Campus AI.bat` automatically binds the PHP server to `localhost:8000`, ensuring the application is only accessible from the machine it is running on.

---

## Option B: Hosted Web Application

If you intend to host CampusAI so that students can access it from their own smartphones or laptops over a network, you must deploy it as a traditional web application.

**Architecture:**
*   **Web Server:** An Apache or Nginx server hosted on a central machine, VPS, or cloud provider.
*   **Database:** A secure MySQL instance on the same server.
*   **AI Server (Ollama):** Because running LLMs requires significant compute, you can host Ollama on the same server (if it has a dedicated GPU or high-end CPU), or point the application to a dedicated internal inference server.

**How to Configure:**
1. Host the project files on your web server.
2. Edit the `.env` file to set `DB_HOST`, `DB_USER`, and `DB_PASS` to your secure production database credentials.
3. Update `OLLAMA_BASE_URL` in `.env` to point to the IP address of the machine running Ollama (e.g., `http://192.168.1.100:11434`).

**Critical Security Requirements:**
*   **Do not expose Ollama to the public internet:** Ensure Ollama's port (`11434`) is firewalled and only accepts requests from the IP address of your PHP web server.
*   **Use HTTPS:** Ensure the web server is secured with an SSL certificate to protect student login sessions.
*   **Do not use the `.bat` files:** `Start Campus AI.bat` is meant for local Windows development environments, not production servers.
