<?php
// Magic connection to treasure chest
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'wearon_toys';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Oops! Can't connect: " . $e->getMessage();
    die();
}
?>