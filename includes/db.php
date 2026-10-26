<?php
// includes/db.php
require_once 'config.php';

function connectDatabase() {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        // If connection was refused (code 2002) and local portable MariaDB is bundled, auto-start it!
        if ($e->getCode() == 2002 || strpos($e->getMessage(), '2002') !== false || strpos($e->getMessage(), 'refused') !== false) {
            $mysqld = realpath(__DIR__ . '/../mysql/bin/mysqld.exe');
            $dataDir = realpath(__DIR__ . '/../mysql/data');
            if ($mysqld && file_exists($mysqld) && $dataDir && is_dir($dataDir)) {
                $cmd = 'start /b "" "' . $mysqld . '" --port=' . DB_PORT . ' --datadir="' . $dataDir . '" --console';
                @pclose(@popen($cmd, "r"));
                sleep(2);
                try {
                    $pdo = new PDO($dsn, DB_USER, DB_PASS);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                    return $pdo;
                } catch (PDOException $e2) {
                    throw $e2;
                }
            }
        }
        throw $e;
    }
}

try {
    $pdo = connectDatabase();
} catch(PDOException $e) {
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        http_response_code(503);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database connection failed. Please ensure MySQL/MariaDB server is running.']);
        exit;
    }
    die("<div style='font-family:sans-serif;max-width:650px;margin:50px auto;padding:25px;border:1px solid #f5c6cb;border-radius:10px;background:#f8d7da;color:#721c24;box-shadow:0 4px 12px rgba(0,0,0,0.1);'>
        <h3 style='margin-top:0;'>⚠️ Database Connection Error (Port " . htmlspecialchars(DB_PORT) . ")</h3>
        <p><strong>SQLSTATE[2002]:</strong> The database server is currently stopped or unreachable.</p>
        <p><strong>How to solve:</strong></p>
        <ol style='padding-left:20px;line-height:1.6;'>
            <li>Double-click <code>Start Campus AI.bat</code> in the project folder to start both PHP & MariaDB automatically.</li>
            <li>Or start the bundled database manually: <code>mysql\\bin\\mysqld.exe --port=" . htmlspecialchars(DB_PORT) . " --datadir=mysql\\data --console</code></li>
        </ol>
        <small style='color:#666;'>Technical details: " . htmlspecialchars($e->getMessage()) . "</small>
    </div>");
}
