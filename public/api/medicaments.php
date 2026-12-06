<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/MedicamentController.php';

$controller = new MedicamentController($pdo);
$action = $_GET['action'] ?? 'liste';
$id     = (int) ($_GET['id'] ?? 0);
$post   = $_SERVER['REQUEST_METHOD'] === 'POST';

switch (true) {
    case $action === 'liste' && !$post:      $controller->liste();        break;
    case $action === 'get' && !$post:        $controller->get($id);       break;
    case $action === 'ajouter' && $post:     $controller->ajouter();      break;
    case $action === 'modifier' && $post:    $controller->modifier($id);  break;
    case $action === 'supprimer' && $post:   $controller->supprimer($id); break;
    default:
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['succes'=>false,'message'=>'Action non autorisée','data'=>null]);
}