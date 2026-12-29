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
    if ($methode === 'GET') {
        $tacheId = isset($_GET['tache_id']) ? (int)$_GET['tache_id'] : 0;

        if (!$tacheId) {
            http_response_code(400);
            echo json_encode(['erreur' => 'ID de tâche manquant']);
            exit;
        }

        $req = $conn->prepare(
            "SELECT t.id FROM taches t
             WHERE t.id = :id AND t.utilisateur_id = :uid"
        );
        $req->execute(['id' => $tacheId, 'uid' => $userId]);

        if (!$req->fetch()) {
            http_response_code(404);
            echo json_encode(['erreur' => 'Tâche introuvable']);
            exit;
        }

        $req = $conn->prepare(
            "SELECT id, contenu, tache_id, cree_le
             FROM notes
             WHERE tache_id = :id
             ORDER BY cree_le ASC, id ASC"
        );
        $req->execute(['id' => $tacheId]);

        echo json_encode($req->fetchAll());
        exit;
    }

    if ($methode === 'POST') {
        $donnees = json_decode(file_get_contents('php://input'), true);

        if (!is_array($donnees)) {
            http_response_code(400);
            echo json_encode(['erreur' => 'Requête invalide']);
            exit;
        }

        $tacheId = isset($donnees['tache_id']) ? (int)$donnees['tache_id'] : 0;
        $contenu = trim($donnees['contenu'] ?? '');

        if (!$tacheId || $contenu === '') {
            http_response_code(400);
            echo json_encode(['erreur' => 'Commentaire vide ou tâche manquante']);
            exit;
        }

        $req = $conn->prepare(
            "SELECT id FROM taches
             WHERE id = :id AND utilisateur_id = :uid"
        );
        $req->execute(['id' => $tacheId, 'uid' => $userId]);

        if (!$req->fetch()) {
            http_response_code(404);
            echo json_encode(['erreur' => 'Tâche introuvable']);
            exit;
        }

        $req = $conn->prepare(
            "INSERT INTO notes (contenu, tache_id, cree_le)
             VALUES (:contenu, :tache_id, NOW())"
        );
        $req->execute([
            'contenu'  => $contenu,
            'tache_id' => $tacheId
        ]);

        echo json_encode([
            'ok'  => true,
            'id'  => (int)$conn->lastInsertId()
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['erreur' => 'Méthode non autorisée']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erreur' => 'Erreur BDD : ' . $e->getMessage()]);
}