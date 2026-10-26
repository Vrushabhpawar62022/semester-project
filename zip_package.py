import zipfile
import os

files_to_zip = [
    "admin",
    "api",
    "assets",
    "includes",
    "student",
    "uploads",
    "cache",
    "index.php",
    "login.php",
    "logout.php",
    "verify.php",
    "verify_cert.php",
    "check_courses.php",
    "check_dept.php",
    "check_fees_schema.php",
    "check_student.php",
    "check_tables.php",
    "check_users.php",
    "describe_documents.php",
    "download_fpdf.php",
    "dump_schema.php",
    "find_admin.php",
    "fix_student.php",
    "get_admin.php",
    "get_users.php",
    "migrate.php",
    "mock_api.php",
    "replace_currency.php",
    "reset_pass.php",
    "run_alter_fees.php",
    "run_migration.php",
    "run_migration_fees2.php",
    "run_migration_installments.php",
    "run_migration_notice.php",
    "run_migration_notice_targets.php",
    "run_migration_phase7.php",
    "run_migration_study.php",
    "run_migration_timetable.php",
    "run_migration_timetable_advanced.php",
    "seed_syllabus.php",
    "update_admin.php",
    "update_courses.php",
    "whoami.php",
    "Start Campus AI.bat",
    "Stop Campus AI.bat",
    "setup.bat",
    ".env.example",
    ".gitignore",
    "SETUP.md",
    "PORTABILITY.md",
    "DATABASE_MIGRATION.md",
    "TROUBLESHOOTING.md",
    "DEPENDENCIES.md",
    "database.sql",
    "database_phase2.sql",
    "database_phase3.sql",
    "database_phase4.sql",
    "database_phase5.sql",
    "database_phase7.sql",
    "new_fees_tables.sql"
]

destination = r"C:\Users\Jayesh\Desktop\CampusAI_Transfer_Package.zip"

with zipfile.ZipFile(destination, 'w', zipfile.ZIP_DEFLATED) as zipf:
    for item in files_to_zip:
        if os.path.exists(item):
            if os.path.isdir(item):
                for root, dirs, files in os.walk(item):
                    for file in files:
                        file_path = os.path.join(root, file)
                        zipf.write(file_path, os.path.relpath(file_path, '.'))
            else:
                zipf.write(item, os.path.relpath(item, '.'))

print(f"Created ZIP at {destination}")
