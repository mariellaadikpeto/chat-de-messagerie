<?php
require 'config.php';
verifierConnexion();

$utilisateur_id = $_SESSION['utilisateur_id'];
$groupe_id = intval($_GET['id'] ?? 0);

if ($groupe_id === 0) {
    die("Groupe non spécifié.");
}

// Vérifier si utilisateur est membre du groupe
$stmt = $conn->prepare("SELECT g.nom FROM groupes g INNER JOIN groupe_membres gm ON g.id = gm.groupe_id WHERE g.id = ? AND gm.utilisateur_id = ?");
$stmt->bind_param("ii", $groupe_id, $utilisateur_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Vous n'êtes pas membre de ce groupe ou groupe inexistant.");
}

$groupe = $res->fetch_assoc();

// Envoi du message via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $message = trim($_POST['message']);
    if ($message !== '') {
        $stmt = $conn->prepare("INSERT INTO messages_groupes (groupe_id, utilisateur_id, message, date_envoi) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $groupe_id, $utilisateur_id, $message);
        $stmt->execute();
    }
    header("Location: chat_groupe.php?id=$groupe_id");
    exit;
}

// Récupérer les messages du groupe
$stmt = $conn->prepare("
    SELECT m.*, u.prenom, u.nom 
    FROM messages_groupes m 
    INNER JOIN utilisateur u ON m.utilisateur_id = u.id 
    WHERE m.groupe_id = ? ORDER BY m.date_envoi ASC
");
$stmt->bind_param("i", $groupe_id);
$stmt->execute();
$res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Groupe: <?= htmlspecialchars($groupe['nom']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        #messages {
            height: 400px;
            overflow-y: auto;
            border: 1px solid #ddd;
            padding: 15px;
            background: #f8f9fa;
            margin-bottom: 20px;
        }
        .message {
            margin-bottom: 10px;
            padding: 8px 12px;
            border-radius: 12px;
            max-width: 70%;
            display: block;
        }
        .message-expediteur {
            background-color: #007bff;
            color: white;
            margin-left: auto;
        }
        .message-autre {
            background-color: #e2e3e5;
            color: #333;
        }
        .pseudo {
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="container mt-3">
    <h3>Groupe: <?= htmlspecialchars($groupe['nom']) ?></h3>
    <a href="groupes.php" class="btn btn-secondary mb-3">Retour aux groupes</a>

    <div id="messages">
        <?php while ($msg = $res->fetch_assoc()): ?>
            <?php 
                $classe = ($msg['utilisateur_id'] === $utilisateur_id) ? 'message-expediteur' : 'message-autre'; 
            ?>
            <div class="message <?= $classe ?>">
                <div class="pseudo"><?= htmlspecialchars($msg['prenom'] . ' ' . $msg['nom']) ?></div>
                <?= nl2br(htmlspecialchars($msg['message'])) ?>
                <br>
                <small class="text-muted"><?= $msg['date_envoi'] ?></small>
            </div>
        <?php endwhile; ?>
    </div>

    <form method="POST" class="mt-3">
        <div class="input-group">
            <textarea name="message" class="form-control" placeholder="Écrire un message..." required></textarea>
            <button class="btn btn-primary" type="submit">Envoyer</button>
        </div>
    </form>
</div>

<script>
    // Scroll vers le bas au chargement
    const messagesDiv = document.getElementById('messages');
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
</script>
</body>
</html>
