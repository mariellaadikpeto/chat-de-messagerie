<?php
require 'config.php';
verifierConnexion();

$utilisateur_id = $_SESSION['utilisateur_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $membres = $_POST['membres'] ?? [];

    if (empty($nom)) {
        $message = "Le nom du groupe est obligatoire.";
    } elseif (count($membres) === 0) {
        $message = "Vous devez sélectionner au moins un membre.";
    } else {
        // Insérer le groupe
        $stmt = $conn->prepare("INSERT INTO groupes (nom, createur_id) VALUES (?, ?)");
        $stmt->bind_param("si", $nom, $utilisateur_id);
        if ($stmt->execute()) {
            $groupe_id = $stmt->insert_id;
            $stmt->close();

            // Ajouter le créateur au groupe
            $stmt = $conn->prepare("INSERT INTO groupe_membres (groupe_id, utilisateur_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $groupe_id, $utilisateur_id);
            $stmt->execute();
            $stmt->close();

            // Ajouter les membres sélectionnés
            $stmt = $conn->prepare("INSERT INTO groupe_membres (groupe_id, utilisateur_id) VALUES (?, ?)");
            foreach ($membres as $membre_id) {
                $membre_id = intval($membre_id);
                if ($membre_id !== $utilisateur_id) {
                    $stmt->bind_param("ii", $groupe_id, $membre_id);
                    $stmt->execute();
                }
            }
            $stmt->close();

            header("Location: groupes.php");
            exit;
        } else {
            $message = "Erreur lors de la création du groupe.";
        }
    }
}

// Récupérer tous les utilisateurs sauf le connecté
$stmt = $conn->prepare("SELECT id, nom, prenom FROM utilisateur WHERE id != ?");
$stmt->bind_param("i", $utilisateur_id);
$stmt->execute();
$res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Créer un groupe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-3">
    <h2>Créer un groupe</h2>
    <?php if (!empty($message)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label for="nom" class="form-label">Nom du groupe</label>
            <input type="text" id="nom" name="nom" class="form-control" required />
        </div>
        <div class="mb-3">
            <label class="form-label">Ajouter des membres</label>
            <select name="membres[]" multiple class="form-select" required>
                <?php while ($user = $res->fetch_assoc()): ?>
                    <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></option>
                <?php endwhile; ?>
            </select>
            <small class="form-text text-muted">Utilisez Ctrl (Cmd) + clic pour sélectionner plusieurs membres.</small>
        </div>
        <button type="submit" class="btn btn-primary">Créer le groupe</button>
        <a href="groupes.php" class="btn btn-secondary ms-2">Annuler</a>
    </form>
</div>
</body>
</html>
