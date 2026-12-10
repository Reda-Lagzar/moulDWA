<?php
require_once __DIR__ . '/../models/Demande.php';

class DemandeController extends Controller
{
    // POST : nom_pharmacie, nom_responsable, telephone, ville, quartier (facultatif),
    //        email, adresse, mot_de_passe, confirmation
    public function creer()
    {
        $this->exigerPost();
        $nom       = trim($_POST['nom_pharmacie'] ?? '');
        $resp      = trim($_POST['nom_responsable'] ?? '');
        $tel       = trim($_POST['telephone'] ?? '');
        $ville     = trim($_POST['ville'] ?? '');
        $quartier  = trim($_POST['quartier'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $adresse   = trim($_POST['adresse'] ?? '');
        $mdp       = $_POST['mot_de_passe'] ?? '';
        $conf      = $_POST['confirmation'] ?? '';

        if ($nom === '' || $resp === '' || $tel === '' || $ville === '' || $email === '' || $adresse === '' || $mdp === '') {
            $this->erreur('Veuillez remplir tous les champs obligatoires.');
        }
        if (mb_strlen($nom) > 100 || mb_strlen($resp) > 100 || mb_strlen($email) > 150) {
            $this->erreur('Un des champs est trop long.');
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

        // La table demande n'a pas de colonne "quartier" : on l'ajoute à l'adresse
        if ($quartier !== '') {
            $adresse = $adresse . ', ' . $quartier;
        }

        $modele = new Demande();
        $modele->creer($nom, $ville, $adresse, $tel, $resp, $email, $mdp);
        $this->json(['ok' => true, 'message' => "Votre demande a été envoyée. Elle sera étudiée par l'administrateur."], 201);
    }
}