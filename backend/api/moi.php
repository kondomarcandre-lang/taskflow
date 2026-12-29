<?php
require '../config/connexion_bdd.php';
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['erreur' => 'Non connecté']);
    exit;
}

echo json_encode([
    'id'  => $_SESSION['user_id'],
    'nom' => $_SESSION['user_nom'] ?? ''
]);