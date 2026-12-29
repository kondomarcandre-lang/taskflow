<?php
header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json; charset=utf-8");

session_start();

try {

    $conn = new PDO("mysql:host=localhost;port=3307;dbname=mon_projet;charset=utf8", 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {

    http_response_code(500);
    echo json_encode(['erreur' => 'Connexion BDD échouée']);
    exit;
}
