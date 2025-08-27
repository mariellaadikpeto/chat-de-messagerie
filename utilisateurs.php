<?php
require 'config.php';
verifierConnexion();

$uid = $_SESSION['utilisateur_id'];

// Récupérer tous les utilisateurs sauf l'utilisateur connecté
$stmt = $conn->prepare("SELECT id, nom, prenom FROM utilisateur WHERE id != ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>Liste des utilisateurs</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
  <div class="container mt-5">
    <h2>Liste des utilisateurs</h2>
    <a href="logout.php" class="btn btn-danger mb-3">Se déconnecter</a>
    <ul class="list-group">
      <?php while ($user = $result->fetch_assoc()): ?>
        <li class="list-group-item d-flex justify-content-between align-items-center">
          <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?>
          <a href="chat_prive.php?avec=<?= $user['id'] ?>" class="btn btn-primary btn-sm">Discuter</a>
        </li>
      <?php endwhile; ?>
    </ul>
  </div>
</body>
</html>
