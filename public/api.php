<?php
// Point d'entrée unique : api.php?page=<nom>&action=<nom>
// Exemple : api.php?page=auth&action=login  ->  AuthController::login()
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function repondre($data, $code)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$racine = __DIR__ . '/..';
if (!file_exists("$racine/config/config.php")) {
    repondre(['erreur' => 'Fichier config/config.php manquant : copiez config.example.php.'], 500);
}
$config = require "$racine/config/config.php";

require "$racine/app/core/Model.php";
require "$racine/app/core/Auth.php";
require "$racine/app/core/Controller.php";

$page   = $_GET['page']   ?? '';
$action = $_GET['action'] ?? '';

// Seules les lettres sont acceptées (évite d'inclure un fichier quelconque)
if (!preg_match('/^[a-zA-Z]+$/', $page) || !preg_match('/^[a-zA-Z]+$/', $action)) {
    repondre(['erreur' => 'Requête invalide.'], 400);
}

$classe  = ucfirst($page) . 'Controller';
$fichier = "$racine/app/controllers/$classe.php";
if (!file_exists($fichier)) {
    repondre(['erreur' => 'Page introuvable.'], 404);
}
require $fichier;

$controleur = new $classe();
if (!is_callable([$controleur, $action])) {
    repondre(['erreur' => 'Action introuvable.'], 404);
}

try {
    $controleur->$action();
} catch (Throwable $e) {
    $rep = ['erreur' => 'Erreur serveur.'];
    if (!empty($config['debug'])) {
        $rep['detail'] = $e->getMessage();
    }
    repondre($rep, 500);
}
