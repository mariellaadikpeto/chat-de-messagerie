<?php
require 'config.php';
verifierConnexion();

$utilisateur_id = $_SESSION['utilisateur_id'];

// Préparation de la requête pour récupérer les groupes où l'utilisateur est membre
$stmt = $conn->prepare("
    SELECT g.id, g.nom, g.createur_id 
    FROM groupes g 
    INNER JOIN groupe_membres gm ON g.id = gm.groupe_id 
    WHERE gm.utilisateur_id = ?
");

if (!$stmt) {
    die("Erreur lors de la préparation de la requête : " . $conn->error);
}

$stmt->bind_param("i", $utilisateur_id);
$stmt->execute();
$res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes groupes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2 class="mb-4">Mes groupes</h2>

    <a href="creer_groupe.php" class="btn btn-success mb-3">Créer un nouveau groupe</a>

    <?php if (!$res || $res->num_rows === 0): ?>
        <div class="alert alert-info">Vous n'êtes membre d'aucun groupe pour le moment.</div>
    <?php else: ?>
        <ul class="list-group">
            <?php while ($groupe = $res->fetch_assoc()): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= htmlspecialchars($groupe['nom']) ?>
                    <a href="chat_groupe.php?id=<?= urlencode($groupe['id']) ?>" class="btn btn-primary btn-sm">
                        Accéder au groupe
                    </a>
                </li>
            <?php endwhile; ?>
        </ul>
    <?php endif; ?>

    <a href="utilisateurs.php" class="btn btn-secondary mt-4">Retour à la liste des utilisateurs</a>
</div>
</body>
</html>
