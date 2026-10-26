# Database Migration & Backup Guide

When moving CampusAI to a new computer, you must also migrate the database so that student records, course material, and administrator accounts are preserved.

## Step 1: Exporting the Existing Database (Backup)

On your original machine where the database is currently running:

**Option A: Using phpMyAdmin (GUI)**
1. Open XAMPP Control Panel and ensure MySQL is running.
2. Click the `Admin` button next to MySQL (or visit `http://localhost/phpmyadmin`).
3. Select the `campusai` database from the left sidebar.
4. Click the **Export** tab at the top.
5. Choose the **Quick** export method and **SQL** format.
6. Click **Export** to download the `campusai.sql` file.

**Option B: Using Command Line**
1. Open PowerShell or Command Prompt.
2. Navigate to your MySQL bin directory (e.g., `C:\xampp\mysql\bin`).
3. Run the following command:
   ```cmd
   mysqldump -u root campusai > campusai_backup.sql
   ```
4. Copy `campusai_backup.sql` to your USB drive or transfer it to the new computer.

*Warning: Ensure you securely store this backup. Do not upload database backups containing real student data to public GitHub repositories.*

## Step 2: Importing the Database on the New Computer

On the new machine where you want to run CampusAI:

**Option A: Using phpMyAdmin (GUI)**
1. Open XAMPP Control Panel and ensure MySQL is running.
2. Click the `Admin` button next to MySQL (or visit `http://localhost/phpmyadmin`).
3. Click on the **Databases** tab.
4. Create a new database named `campusai` with `utf8mb4_general_ci` collation.
5. Select the newly created `campusai` database.
6. Click the **Import** tab at the top.
7. Click **Choose File** and select your `campusai.sql` backup file.
8. Click **Import** at the bottom of the page to restore your data.

**Option B: Using Command Line**
1. Open PowerShell or Command Prompt.
2. Navigate to your MySQL bin directory.
3. Run the following commands:
   ```cmd
   mysql -u root -e "CREATE DATABASE campusai CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
   mysql -u root campusai < path\to\your\campusai_backup.sql
   ```

## Final Verification
After importing, open the CampusAI application using `Start Campus AI.bat` and attempt to log in using an existing account to confirm the migration was successful.
