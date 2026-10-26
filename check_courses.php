<?php
require 'includes/db.php';
print_r($pdo->query('DESCRIBE courses')->fetchAll(PDO::FETCH_ASSOC));
