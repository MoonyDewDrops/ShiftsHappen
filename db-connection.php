<?php
include 'docker/db_credentials.php';

try {
    $conn = new PDO("mysql:host=$dbhost;dbname=$dbname", $dbusername, $dbpassword);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Connected succesfully";
} catch(PDOException $error) {
    echo "Connection failed: " . $error->getMessage();
}

?>