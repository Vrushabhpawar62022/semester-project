# Dependency Checklist

## Required Software
- [ ] **Windows OS** (Tested on Windows 10/11)
- [ ] **XAMPP** (or equivalent WAMP stack) containing:
  - PHP 8.0+
  - MySQL / MariaDB
- [ ] **Ollama** (For Local AI)

## Required AI Models
- [ ] **qwen2.5:3b** (Installed via Ollama)

## Required PHP Extensions
- [ ] `pdo_mysql` (For database connections)
- [ ] `curl` (For AI API calls)
- [ ] `mbstring`

## Hardware Requirements
- [ ] Minimum 8GB RAM
- [ ] At least 3GB of free disk space

## Port Requirements
- [ ] Port **3306** must be free for MySQL
- [ ] Port **11434** must be free for Ollama
- [ ] Port **8000** (or an alternative like 8080) for the PHP web server
