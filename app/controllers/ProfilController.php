<?php
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Profil.php';

class ProfilController extends Controller
{
  
    public function get()
    {
        $u = $this->requireLogin();

        $modele = new Profil();
        $profil = $modele->trouverParId((int) $u['user_id']);

        if (!$profil) {
            $this->erreur('Utilisateur introuvable.', 404);
        }

        $this->json([
            'ok' => true,
            'data' => $profil
        ]);
    }

    /**
     * Modifier le nom et l'email.
     * POST : nom, email
     */
    public function modifier()
    {
        $this->exigerPost();
        $u = $this->requireLogin();

        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($nom === '' || $email === '') {
            $this->erreur('Le nom et l’email sont obligatoires.');
        }

        if (mb_strlen($nom) > 100 || mb_strlen($email) > 150) {
            $this->erreur('Le nom ou l’email est trop long.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->erreur('Adresse email invalide.');
        }

        $modele = new Profil();

        try {
            $modele->modifierInformations(
                (int) $u['user_id'],
                $nom,
                $email
            );
        } catch (mysqli_sql_exception $e) {
            // Code MySQL 1062 : email déjà utilisé.
            if ((int) $e->getCode() === 1062) {
                $this->erreur('Cette adresse email est déjà utilisée.', 409);
            }

            throw $e;
        }

        // Actualiser le nom dans la session.
        $_SESSION['nom'] = $nom;

        $this->json([
            'ok' => true,
            'message' => 'Profil modifié avec succès.'
        ]);
    }

   
    public function changerMotDePasse()
    {
        $this->exigerPost();
        $u = $this->requireLogin();

        $ancien = $_POST['ancien_mot_de_passe'] ?? '';
        $nouveau = $_POST['nouveau_mot_de_passe'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        if ($ancien === '' || $nouveau === '' || $confirmation === '') {
            $this->erreur('Tous les champs sont obligatoires.');
        }

        if (strlen($nouveau) < 6) {
            $this->erreur(
                'Le nouveau mot de passe doit contenir au moins 6 caractères.'
            );
        }

        if ($nouveau !== $confirmation) {
            $this->erreur('Les nouveaux mots de passe ne correspondent pas.');
        }

        $modele = new Profil();

        $hashActuel = $modele->trouverMotDePasse((int) $u['user_id']);

        if (!$hashActuel || !password_verify($ancien, $hashActuel)) {
            $this->erreur('L’ancien mot de passe est incorrect.', 401);
        }

        $modele->changerMotDePasse(
            (int) $u['user_id'],
            $nouveau
        );

        $this->json([
            'ok' => true,
            'message' => 'Mot de passe modifié avec succès.'
        ]);
    }
}