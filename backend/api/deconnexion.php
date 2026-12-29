<?php
require '../config/connexion_bdd.php';
header('Content-Type: application/json');

session_unset();
session_destroy();

echo json_encode(['succes' => true]);