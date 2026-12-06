<?php
require_once __DIR__ . '/../models/Utilisateur.php';

class AuthController extends Controller
{
    // POST : email, mot_de_passe
    public function login()
    {
        $this->exigerPost();
        $email = trim($_POST['email'] ?? '');
        $mdp   = $_POST['mot_de_passe'] ?? '';

        $modele = new Utilisateur();
        $u = $modele->trouverParEmail($email);

        // Même message dans les deux cas : on ne révèle pas si l'email existe
        if (!$u || !password_verify($mdp, $u['mot_de_passe'])) {
            $this->erreur('Email ou mot de passe incorrect.', 401);
        }

        Auth::connecter($u);
        $this->json(['ok' => true, 'role' => $u['role'], 'nom' => $u['nom']]);
    }

    // POST : nom, email, mot_de_passe, confirmation  (rôle toujours 'pharmacien')
    public function inscription()
    {
        $this->exigerPost();
        $nom   = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mdp   = $_POST['mot_de_passe'] ?? '';
        $conf  = $_POST['confirmation'] ?? '';

        if ($nom === '' || $email === '' || $mdp === '') {
            $this->erreur('Tous les champs sont obligatoires.');
        }
        if (mb_strlen($nom) > 100 || mb_strlen($email) > 150) {
            $this->erreur('Nom ou email trop long.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->erreur("L'adresse email n'est pas valide.");
        }
        if (strlen($mdp) < 6) {
            $this->erreur('Le mot de passe doit contenir au moins 6 caractères.');
        }
        if ($mdp !== $conf) {
            $this->erreur('Les mots de passe ne correspondent pas.');
        }

        $modele = new Utilisateur();
        if ($modele->trouverParEmail($email)) {
            $this->erreur('Cet email est déjà utilisé.', 409);
        }

        // Le rôle n'est JAMAIS lu depuis le formulaire
        $modele->creer($nom, $email, $mdp, 'pharmacien', null);
        $this->json(['ok' => true, 'message' => 'Compte créé. Vous pouvez vous connecter.'], 201);
    }

    public function logout()
    {
        Auth::deconnecter();
        $this->json(['ok' => true]);
    }

    // Utilisé par les pages pour savoir qui est connecté
    public function utilisateurConnecte()
    {
        $u = Auth::utilisateur();
        if ($u === null) {
            $this->json(['connecte' => false, 'role' => 'client']);
        }
        $this->json(['connecte' => true, 'nom' => $u['nom'], 'role' => $u['role'], 'id_pharmacie' => $u['id_pharmacie']]);
    }
}
