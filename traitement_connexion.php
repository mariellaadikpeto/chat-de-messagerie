<?php
require 'config.php';

$email = $_POST['email'] ?? '';
$mot_de_passe = $_POST['mot_de_passe'] ?? '';

$stmt = $conn->prepare("SELECT id, mot_de_passe FROM utilisateur WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 1) {
    $user = $res->fetch_assoc();
    if (password_verify($mot_de_passe, $user['mot_de_passe'])) {
        $_SESSION['utilisateur_id'] = $user['id'];
        echo "success";
    } else {
        echo "<div class='alert alert-danger'>Mot de passe incorrect.</div>";
    }
} else {
    echo "<div class='alert alert-danger'>Email introuvable.</div>";
}
