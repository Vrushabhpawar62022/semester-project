# CampusAI Setup Guide

This guide explains how to perform a first-time setup of CampusAI on a new Windows computer.

## 1. Prerequisites

Before starting the setup, ensure the following software is installed on the target machine:

1.  **PHP 8.0 or newer**: Required to run the backend application.
    *   *Recommended:* Install [XAMPP for Windows](https://www.apachefriends.org/index.html) which includes PHP, MySQL, and phpMyAdmin.
2.  **MySQL / MariaDB**: Required for the database.
    *   *Included in XAMPP.*
3.  **Ollama**: Required for running the local AI Study Assistant.
    *   Download from [Ollama's official website](https://ollama.com/) and install it.

## 2. Setting up the Local AI (Ollama)

Once Ollama is installed:
1. Open PowerShell or Command Prompt.
2. Run the following command to download the required AI model:
   ```cmd
   ollama run qwen2.5:3b
   ```
   *(Note: This download is approximately ~2GB. A fast internet connection is recommended.)*
3. Wait for the download to finish. You can close the terminal once the prompt `>>>` appears.

## 3. Database Setup

1. Start your MySQL Server (e.g., open XAMPP Control Panel and click "Start" next to MySQL).
2. Follow the instructions in `DATABASE_MIGRATION.md` to import the `campusai` database using phpMyAdmin or the MySQL command line.

## 4. Application Configuration

1. In the `CampusAI` project folder, rename `.env.example` to `.env`.
2. Open `.env` in a text editor (like Notepad).
3. Confirm the Database credentials match your local setup (default XAMPP credentials are usually `root` with a blank password).
   ```env
   DB_HOST=localhost 
   DB_USER=root 
   DB_PASS= 
   DB_NAME=campusai 
   ```

## 5. Starting the Application

1. Double-click the **`Start Campus AI.bat`** file in the project folder.
2. The script will automatically:
   * Verify PHP is installed.
   * Verify MySQL is running.
   * Verify Ollama is running and the `qwen2.5:3b` model is installed.
   * Start a dedicated PHP web server.
   * Open the application in your default web browser (`http://localhost:8000/login.php`).

## 6. Stopping the Application

To safely shut down the CampusAI backend, double click the **`Stop Campus AI.bat`** file.
