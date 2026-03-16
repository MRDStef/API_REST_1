<?php
$host = 'localhost';
$user = 'root';
$password = '';
$db = 'compito17_03_25';

$conn = new mysqli($host, $user, $password, $db);

if ($conn->connect_error) {
    die('Connessione fallita: ' . $conn->connect_error);
}
?>