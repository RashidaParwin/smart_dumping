<?php
// config/db.php
// Database connection using PDO and automatic creation/seeding
$host = 'localhost';
$db   = 'smart_dumping';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    if ($e->getCode() == 1049) { // Database does not exist
        try {
            // Connect to MySQL server directly
            $pdo_init = new PDO("mysql:host=$host;charset=$charset", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            // Create database
            $pdo_init->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Connect to newly created database
            $pdo = new PDO($dsn, $user, $pass, $options);
            
            // Run schema.sql
            $schemaFile = __DIR__ . '/../sql/schema.sql';
            if (file_exists($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                $pdo->exec($sql);
            }
        } catch (PDOException $ex) {
            die('Database auto-initialization failed: ' . $ex->getMessage());
        }
    } else {
        die('Database connection failed: ' . $e->getMessage());
    }
}
?>

