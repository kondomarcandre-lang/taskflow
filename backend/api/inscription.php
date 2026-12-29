<?php
require '../config/connexion_bdd.php';
header('Content-Type: application/json');

try {

    
    $donnees = json_decode(file_get_contents('php://input'), true);

    if (!is_array($donnees)) {
        http_response_code(400);
        echo json_encode(['erreur' => 'Requête invalide']);
        exit;
    }

    $nom   = trim($donnees['nom'] ?? '');
    $email = trim($donnees['email'] ?? '');
    $mdp   = $donnees['mot_de_passe'] ?? '';

    if ($nom === '' || $email === '' || $mdp === '') {
        http_response_code(400);
        echo json_encode(['erreur' => 'Veuillez remplir tous les champs']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['erreur' => 'Email invalide']);
        exit;
    }

    if (strlen($mdp) < 6) {
        http_response_code(400);
        echo json_encode(['erreur' => 'Mot de passe trop court']);
        exit;
    }

    $req = $conn->prepare("SELECT id FROM utilisateurs WHERE email = :email");
    $req->execute(['email' => $email]);

    if ($req->fetch()) {
        http_response_code(409);
        echo json_encode(['erreur' => 'Cet email existe déjà']);
        exit;
    }

    $hash = password_hash($mdp, PASSWORD_DEFAULT);

    $req = $conn->prepare(
        "INSERT INTO utilisateurs (nom, email, mot_de_passe)
         VALUES (:nom, :email, :mot_de_passe)"
    );
    $req->execute([
        'nom'          => $nom,
        'email'        => $email,
        'mot_de_passe' => $hash
    ]);

    $_SESSION['user_id']  = (int)$conn->lastInsertId();
    $_SESSION['user_nom'] = $nom;

    http_response_code(201);
    echo json_encode(['succes' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erreur' => 'Erreur BDD : ' . $e->getMessage()]);
}