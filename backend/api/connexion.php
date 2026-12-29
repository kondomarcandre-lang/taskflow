<?php
require '../config/connexion_bdd.php';
header('Content-Type: application/json');

try {
    $raw     = file_get_contents('php://input');
    $donnees = json_decode($raw, true);

    if (!is_array($donnees)) {
        http_response_code(400);
        echo json_encode(['erreur' => 'Requête invalide']);
        exit;
    }

    $email = trim($donnees['email'] ?? '');
    $mdp   = $donnees['mot_de_passe'] ?? '';

    if ($email === '' || $mdp === '') {
        http_response_code(400);
        echo json_encode(['erreur' => 'Veuillez remplir tous les champs']);
        exit;
    }

    $req = $conn->prepare(
        "SELECT id, nom, mot_de_passe FROM utilisateurs WHERE email = :email"
    );
    $req->execute(['email' => $email]);
    $utilisateur = $req->fetch();

    if (!$utilisateur || !password_verify($mdp, $utilisateur['mot_de_passe'])) {
        http_response_code(401);
        echo json_encode(['erreur' => 'Email ou mot de passe incorrect']);
        exit;
    }

    $_SESSION['user_id']  = (int)$utilisateur['id'];
    $_SESSION['user_nom'] = $utilisateur['nom'];

    echo json_encode(['succes' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erreur' => 'Erreur BDD : ' . $e->getMessage()]);
}