<?php

include 'db-connection.php';

$query = "SELECT * FROM contactberichten";
$stmt = $conn->prepare($query);
$stmt->execute();
$berichten = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($berichten);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berichten</title>
</head>
<body>


    
</body>
</html>