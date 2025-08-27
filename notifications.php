<?php
require '../config.php';
verifierConnexion();

header('Content-Type: application/json; charset=utf-8');

$uid = $_SESSION['utilisateur_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

$actions_valides = ['compte', 'liste', 'marquer_lues'];

if (!in_array($action, $actions_valides)) {
    http_response_code(400);
    echo json_encode(['error' => 'Action invalide']);
    exit;
}

if ($action === 'compte') {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE utilisateur_id = ? AND lu = 0");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => $conn->error]);
        exit;
    }
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $count = $res->fetch_assoc()['cnt'];
    echo json_encode(['count' => $count]);
}

elseif ($action === 'liste') {
    // Pour l'affichage en JSON, retourne un tableau
    $stmt = $conn->prepare("SELECT type, reference_id, date_notif FROM notifications WHERE utilisateur_id = ? ORDER BY date_notif DESC LIMIT 10");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => $conn->error]);
        exit;
    }
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result();

    $notifications = [];
    while ($n = $res->fetch_assoc()) {
        $notifications[] = [
            'type' => $n['type'],
            'reference_id' => $n['reference_id'],
            'date_notif' => $n['date_notif']
        ];
    }
    echo json_encode($notifications);
}

elseif ($action === 'marquer_lues') {
    $stmt = $conn->prepare("UPDATE notifications SET lu = 1 WHERE utilisateur_id = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => $conn->error]);
        exit;
    }
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    echo json_encode(['success' => true]);
}
