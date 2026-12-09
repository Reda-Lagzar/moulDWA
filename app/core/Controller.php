<?php

require_once __DIR__ . '/Auth.php';

abstract class Controller
{
    protected function requireLogin(): array
    {
        $utilisateur = Auth::user();

        if ($utilisateur === null) {
            $this->erreur('Non authentifié.', 401);
        }

        return $utilisateur;
    }

    protected function exigerPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->erreur('Méthode non autorisée.', 405);
        }
    }

    protected function json(array $donnees, int $statut = 200): never
    {
        http_response_code($statut);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            $donnees,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
        exit;
    }

    protected function erreur(string $message, int $statut = 400): never
    {
        $this->json([
            'ok' => false,
            'erreur' => $message,
        ], $statut);
    }
}