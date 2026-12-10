<?php
require_once __DIR__ . '/../models/Fiche.php';

class FicheController extends Controller
{
    // GET : id   ->   api.php?page=fiche&action=afficher&id=2
    // Page publique : pas besoin d'être connecté
    public function afficher()
    {
        $id = (int) ($_GET['id'] ?? 0);

        $modele = new Fiche();
        $pharmacie = $modele->trouver($id);

        if (!$pharmacie) {
            $this->erreur('Pharmacie introuvable.', 404);
        }
        $this->json($pharmacie);
    }
}