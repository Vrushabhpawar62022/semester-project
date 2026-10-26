<?php
if (php_sapi_name() !== 'cli') die("CLI only.");

require_once __DIR__ . '/includes/config.php';

$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$setup_pass = getenv('MYSQL_ROOT_PASS') !== false ? getenv('MYSQL_ROOT_PASS') : '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", 'root', $setup_pass, [
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create DB
    $pdo->exec("CREATE DATABASE IF NOT EXISTS campusai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "[OK] Database 'campusai' created or already exists.\n";
    
    // Create dedicated user
    $app_user = 'campusai_user';
    $app_pass = bin2hex(random_bytes(8));
    
    $pdo->exec("CREATE USER IF NOT EXISTS '$app_user'@'localhost' IDENTIFIED BY '$app_pass'");
    $pdo->exec("ALTER USER '$app_user'@'localhost' IDENTIFIED BY '$app_pass'");
    $pdo->exec("GRANT ALL PRIVILEGES ON campusai.* TO '$app_user'@'localhost'");
    $pdo->exec("FLUSH PRIVILEGES");
    echo "[OK] Dedicated application user created.\n";
    
    // Update .env
    $envPath = __DIR__ . '/.env';
    if (file_exists($envPath)) {
        $env = file_get_contents($envPath);
        $env = preg_replace('/^DB_USER=.*$/m', "DB_USER=$app_user", $env);
        $env = preg_replace('/^DB_PASS=.*$/m', "DB_PASS=$app_pass", $env);
        file_put_contents($envPath, $env);
        echo "[OK] .env updated with secure credentials.\n";
    }
    
    // Import
    $pdo->exec("USE campusai");
    $stmt = $pdo->query("SHOW TABLES");
    if ($stmt->rowCount() == 0) {
        if (file_exists(__DIR__ . '/database_full_backup.sql')) {
            echo "[INFO] Importing database backup...\n";
            $sql = file_get_contents(__DIR__ . '/database_full_backup.sql');
            $pdo->exec($sql);
            $stmt = $pdo->query("SHOW TABLES");
            echo "[OK] Backup imported successfully. (" . $stmt->rowCount() . " tables created)\n";
        } else {
            echo "[WARNING] Backup file missing.\n";
        }
    } else {
        echo "[INFO] Database already contains data. Preserving existing records.\n";
    }
    
} catch (PDOException $e) {
    echo "[ERROR] Database setup failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
