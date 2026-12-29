<?php
require '../config/connexion_bdd.php';
header('Content-Type: application/json');

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(['erreur' => 'Non connecté']);
    exit;
}

$donnees = json_decode(file_get_contents('php://input'), true);
$endpoint = $donnees['endpoint'] ?? '';
$p256dh = $donnees['keys']['p256dh'] ?? '';
$auth = $donnees['keys']['auth'] ?? '';

if (!$endpoint || !$p256dh || !$auth) {
    http_response_code(400);
    echo json_encode(['erreur' => 'Abonnement invalide']);
    exit;
}

// On vérifie si l'abonnement existe déjà pour cet utilisateur
$req = $conn->prepare("SELECT id FROM push_subscriptions WHERE utilisateur_id = :uid AND endpoint = :endpoint");
$req->execute(['uid' => $userId, 'endpoint' => $endpoint]);

if ($req->fetch()) {
    echo json_encode(['ok' => true]);
    exit;
}

$req = $conn->prepare("INSERT INTO push_subscriptions (utilisateur_id, endpoint, p256dh, auth) VALUES (:uid, :endpoint, :p256dh, :auth)");
$req->execute([
    'uid' => $userId,
    'endpoint' => $endpoint,
    'p256dh' => $p256dh,
    'auth' => $auth
]);

echo json_encode(['ok' => true]);