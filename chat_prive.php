<?php
require 'config.php';
verifierConnexion();

$utilisateur_id = $_SESSION['utilisateur_id'];
$avec_id = intval($_GET['avec'] ?? 0);

if ($avec_id === 0) {
    die("Utilisateur non spécifié.");
}

if ($avec_id === $utilisateur_id) {
    die("Impossible de discuter avec soi-même.");
}

// Récupérer infos utilisateur avec qui discuter
$stmt = $conn->prepare("SELECT nom, prenom FROM utilisateur WHERE id = ?");
$stmt->bind_param("i", $avec_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Utilisateur introuvable.");
}

$user_avec = $res->fetch_assoc();

// Envoi du message via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $message = trim($_POST['message']);

    if ($message !== '') {
        $stmt = $conn->prepare("INSERT INTO messages_prives (expediteur_id, destinataire_id, message, date_envoi) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $utilisateur_id, $avec_id, $message);
        $stmt->execute();
    }
    header("Location: chat_prive.php?avec=$avec_id");
    exit;
}

// Récupérer les messages entre les deux utilisateurs (ordre chronologique)
$stmt = $conn->prepare("SELECT * FROM messages_prives 
    WHERE (expediteur_id = ? AND destinataire_id = ?) OR (expediteur_id = ? AND destinataire_id = ?) 
    ORDER BY date_envoi ASC");
$stmt->bind_param("iiii", $utilisateur_id, $avec_id, $avec_id, $utilisateur_id);
$stmt->execute();
$res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Discussion privée avec <?= htmlspecialchars($user_avec['prenom'] . ' ' . $user_avec['nom']) ?></title>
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
        .message-expediteur {
            text-align: right;
        }
        .message-destinataire {
            text-align: left;
        }
        .message {
            margin-bottom: 10px;
            padding: 8px 12px;
            border-radius: 12px;
            display: inline-block;
            max-width: 70%;
        }
        .expediteur {
            background-color: #007bff;
            color: white;
        }
        .destinataire {
            background-color: #e2e3e5;
            color: #333;
        }
    </style>
</head>
<body>
<div class="container mt-3">
    <h3>Discussion avec <?= htmlspecialchars($user_avec['prenom'] . ' ' . $user_avec['nom']) ?></h3>
    <a href="utilisateurs.php" class="btn btn-secondary mb-3">Retour à la liste</a>
    <div id="messages">
        <?php while ($msg = $res->fetch_assoc()): ?>
            <?php 
                $classe = ($msg['expediteur_id'] === $utilisateur_id) ? 'expediteur' : 'destinataire'; 
                $align = ($msg['expediteur_id'] === $utilisateur_id) ? 'message-expediteur' : 'message-destinataire';
            ?>
            <div class="message <?= $classe ?> <?= $align ?>">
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
