<?php
// Classe de base de tous les contrôleurs.
// Les méthodes "protected" ne peuvent pas être appelées depuis l'URL.
class Controller
{
    // Envoie une réponse JSON et arrête le script
    protected function json($data, $code = 200)
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Envoie une erreur : {"erreur": "message"}
    protected function erreur($message, $code = 400)
    {
        $this->json(['erreur' => $message], $code);
    }

    // À mettre au début d'une action qui modifie des données
    protected function exigerPost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->erreur('Méthode non autorisée (POST requis).', 405);
        }
    }

    // L'utilisateur doit être connecté
    protected function requireLogin()
    {
        $u = Auth::utilisateur();
        if ($u === null) {
            $this->erreur('Vous devez être connecté.', 401);
        }
        return $u;
    }

    // L'utilisateur doit avoir exactement ce rôle ('pharmacien' ou 'admin')
    protected function requireRole($role)
    {
        $u = $this->requireLogin();
        if ($u['role'] !== $role) {
            $this->erreur('Accès refusé.', 403);
        }
        return $u;
    }

    // Pharmacien rattaché à une pharmacie : renvoie son id_pharmacie
    protected function requirePharmacie()
    {
        $u = $this->requireRole('pharmacien');
        if (empty($u['id_pharmacie'])) {
            $this->erreur("Votre compte n'est lié à aucune pharmacie.", 403);
        }
        return $u['id_pharmacie'];
    }
}
