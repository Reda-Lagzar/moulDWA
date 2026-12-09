<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/AuthModel.php';

class AuthController extends Controller
{
    public function utilisateurConnecte(): void
    {
        $utilisateur = Auth::user();

        $this->json([
            'ok' => true,
            'connecte' => $utilisateur !== null,
            'nom' => $utilisateur['nom'] ?? '',
            'role' => $utilisateur['role'] ?? '',
        ]);
    }

    public function login(): void
    {
        $this->exigerPost();

        $email = trim($_POST['email'] ?? '');
        $motDePasse = $_POST['password'] ?? '';

        if ($email === '' || $motDePasse === '') {
            $this->erreur('Saisissez votre adresse e-mail et votre mot de passe.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->erreur('Adresse e-mail invalide.');
        }

        $utilisateur = (new AuthModel())->trouverParEmail($email);

        if (
            $utilisateur === null
            || !password_verify($motDePasse, $utilisateur['mot_de_passe'])
        ) {
            $this->erreur('Adresse e-mail ou mot de passe incorrect.', 401);
        }

        Auth::login($utilisateur);

        $this->json([
            'ok' => true,
            'message' => 'Connexion réussie.',
        ]);
    }

    public function logout(): void
    {
        $this->exigerPost();
        Auth::logout();

        $this->json([
            'ok' => true,
            'message' => 'Déconnexion réussie.',
        ]);
    }
}
