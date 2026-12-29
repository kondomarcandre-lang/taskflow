<?php
require '../config/connexion_bdd.php';
header('Content-Type: application/json');

$methode = $_SERVER['REQUEST_METHOD'];
$userId  = $_SESSION['user_id'] ?? null;

if (!$userId) {
    http_response_code(401);
    echo json_encode(['erreur' => 'Non connecté']);
    exit;
}

try {
    if ($methode === 'POST') {
        $donnees = json_decode(file_get_contents('php://input'), true);

        if (!is_array($donnees) || empty($donnees['titre_tache']) || empty($donnees['priority'])) {
            http_response_code(400);
            echo json_encode(['erreur' => 'Veuillez remplir les champs']);
            exit;
        }

        $req = $conn->prepare(
            "INSERT INTO taches (titre, priorite, fait, utilisateur_id)
             VALUES (:titre, :priorite, 0, :id)"
        );
        $req->execute([
            'titre'    => $donnees['titre_tache'],
            'priorite' => $donnees['priority'],
            'id'       => $userId
        ]);

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($methode === 'GET') {
        $req = $conn->prepare(
            "SELECT id, titre, priorite, fait FROM taches
             WHERE utilisateur_id = :id
             ORDER BY
               fait ASC,
               CASE priorite
                 WHEN 'urgent' THEN 1
                 WHEN 'normal' THEN 2
                 ELSE 3
               END,
               id DESC"
        );
        $req->execute(['id' => $userId]);

        echo json_encode($req->fetchAll());
        exit;
    }

    if ($methode === 'PATCH') {
        $id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $donnees = json_decode(file_get_contents('php://input'), true);

        if (!$id || !is_array($donnees) || !array_key_exists('fait', $donnees)) {
            http_response_code(400);
            echo json_encode(['erreur' => 'Données invalides']);
            exit;
        }

        $req = $conn->prepare(
            "SELECT id FROM taches WHERE id = :id AND utilisateur_id = :uid"
        );
        $req->execute(['id' => $id, 'uid' => $userId]);

        if (!$req->fetch()) {
            http_response_code(404);
            echo json_encode(['erreur' => 'Tâche introuvable']);
            exit;
        }

        $fait = $donnees['fait'] ? 1 : 0;

        $req = $conn->prepare(
            "UPDATE taches SET fait = :fait
             WHERE id = :id AND utilisateur_id = :uid"
        );
        $req->execute(['fait' => $fait, 'id' => $id, 'uid' => $userId]);

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($methode === 'DELETE') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if (!$id) {
            http_response_code(400);
            echo json_encode(['erreur' => 'ID manquant']);
            exit;
        }

        $req = $conn->prepare(
            "SELECT id FROM taches WHERE id = :id AND utilisateur_id = :uid"
        );
        $req->execute(['id' => $id, 'uid' => $userId]);

        if (!$req->fetch()) {
            http_response_code(404);
            echo json_encode(['erreur' => 'Tâche introuvable']);
            exit;
        }

        $req = $conn->prepare("DELETE FROM notes WHERE tache_id = :id");
        $req->execute(['id' => $id]);

        $req = $conn->prepare(
            "DELETE FROM taches WHERE id = :id AND utilisateur_id = :uid"
        );
        $req->execute(['id' => $id, 'uid' => $userId]);

        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['erreur' => 'Méthode non autorisée']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erreur' => 'Erreur BDD : ' . $e->getMessage()]);
}