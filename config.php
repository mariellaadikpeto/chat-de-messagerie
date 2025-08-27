<?php
session_start();

function verifierConnexion() {
    if (!isset($_SESSION['utilisateur_id'])) {
        header("Location: connexion.php");
        exit;
    }
}

$conn = new mysqli("localhost", "root", "", "chat");
if ($conn->connect_error) {
    die("Erreur connexion BDD: " . $conn->connect_error);
}
?>
