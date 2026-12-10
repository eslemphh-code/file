
<?php
$host = "127.0.0.1";
$user = "root";
$password = "";
$database = "restocare";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>

