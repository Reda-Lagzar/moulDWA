<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/controllers/ProfilController.php';

header('Content-Type: application/json; charset=utf-8');

function api_repondre(array $donnees, int $statut): never
{
    http_response_code($statut);
    echo json_encode(
        $donnees,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    exit;
}

$routes = [
    'auth' => [
        'utilisateurConnecte' => [AuthController::class, 'utilisateurConnecte'],
        'login' => [AuthController::class, 'login'],
        'logout' => [AuthController::class, 'logout'],
    ],
    'dashboard' => [
        'statistiques' => [DashboardController::class, 'statistiques'],
        'repartition' => [DashboardController::class, 'repartition'],
        'alertes' => [DashboardController::class, 'alertes'],
        'dernieresMisesAJour' => [DashboardController::class, 'dernieresMisesAJour'],
        'rechercheRapide' => [DashboardController::class, 'rechercheRapide'],
    ],
    'profil' => [
        'get' => [ProfilController::class, 'get'],
        'modifier' => [ProfilController::class, 'modifier'],
        'changerMotDePasse' => [ProfilController::class, 'changerMotDePasse'],
    ],
];

$page = $_GET['page'] ?? '';
$action = $_GET['action'] ?? '';
$route = $routes[$page][$action] ?? null;

if ($route === null) {
    api_repondre([
        'ok' => false,
        'erreur' => 'Page ou action inconnue.',
    ], 404);
}

[$classe, $methode] = $route;

try {
    (new $classe())->$methode();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    api_repondre([
        'ok' => false,
        'erreur' => 'Erreur de base de données. Vérifiez sa configuration.',
    ], 500);
} catch (RuntimeException $e) {
    error_log($e->getMessage());
    api_repondre([
        'ok' => false,
        'erreur' => 'Configuration serveur incomplète.',
    ], 500);
} catch (JsonException $e) {
    error_log($e->getMessage());
    api_repondre([
        'ok' => false,
        'erreur' => 'Impossible de générer la réponse JSON.',
    ], 500);
}
