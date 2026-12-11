<?php
require_once __DIR__ . '/../models/Stock.php';

// Gestion du stock d'UNE pharmacie (réservé au pharmacien connecté).
// L'id de la pharmacie vient toujours de la session, jamais du formulaire :
// chaque pharmacien ne voit et ne modifie que le stock de sa pharmacie.
class StockController extends Controller
{
    //  Fonctions utiles (privées : non appelables depuis l'URL) 

    // Statut calculé (il n'est pas stocké en base)
    private function statut($quantite, $seuil)
    {
        if ($quantite == 0) {
            return 'Rupture';
        }
        if ($quantite <= $seuil) {
            return 'Stock faible';
        }
        return 'Disponible';
    }

    // Ajoute statut et "expire" à une ligne de stock
    private function completer($ligne)
    {
        $ligne['statut'] = $this->statut($ligne['quantite'], $ligne['seuil_alerte']);
        $ligne['expire'] = $ligne['date_expiration'] !== null && $ligne['date_expiration'] < date('Y-m-d');
        return $ligne;
    }

    // Lit un entier  dans $_POST (sinon erreur)
    private function lireEntier($nom, $min, $message)
    {
        $valeur = filter_var($_POST[$nom] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
        if ($valeur === false) {
            $this->erreur($message);
        }
        return $valeur;
    }

    // Lit la date d'expiration AAAA-MM-JJ (null si le champ est vide)
    private function lireDate()
    {
        $texte = trim($_POST['date_expiration'] ?? '');
        if ($texte === '') {
            return null;
        }
        $d = DateTime::createFromFormat('Y-m-d', $texte);
        if (!$d || $d->format('Y-m-d') !== $texte) {
            $this->erreur("La date d'expiration n'est pas valide.");
        }
        return $texte;
    }

    // Seuil d'alerte facultatif : $defaut si le champ est vide
    private function lireSeuil($defaut)
    {
        if (trim($_POST['seuil_alerte'] ?? '') === '') {
            return $defaut;
        }
        return $this->lireEntier('seuil_alerte', 0, "Le seuil d'alerte doit être un entier positif ou nul.");
    }

    // Actions 

    // GET : q (recherche), statut (Disponible / Stock faible / Rupture)
    // Renvoie la liste (quantité, date d'expiration, statut) + les chiffres des cartes
    public function liste()
    {
        $idPharmacie = $this->requirePharmacie();
        $recherche   = trim($_GET['q'] ?? '');
        $filtre      = trim($_GET['statut'] ?? '');

        $modele = new Stock();
        $stock = [];
        $stats = ['total' => 0, 'disponible' => 0, 'alerte' => 0];

        foreach ($modele->liste($idPharmacie, $recherche) as $ligne) {
            $ligne = $this->completer($ligne);

            // Les cartes comptent tout le stock (avant le filtre de statut)
            $stats['total']++;
            if ($ligne['statut'] === 'Disponible') {
                $stats['disponible']++;
            } else {
                $stats['alerte']++;
            }

            if ($filtre === '' || $filtre === $ligne['statut']) {
                $stock[] = $ligne;
            }
        }
        $this->json(['stock' => $stock, 'stats' => $stats]);
    }

    // GET : id_stock -> une ligne de stock
    public function get()
    {
        $idPharmacie = $this->requirePharmacie();
        $modele = new Stock();
        $ligne = $modele->trouver($idPharmacie, (int) ($_GET['id_stock'] ?? 0));
        if (!$ligne) {
            $this->erreur('Ligne de stock introuvable.', 404);
        }
        $this->json($this->completer($ligne));
    }

    // GET : catalogue des médicaments (pour choisir le médicament à ajouter)
    public function medicaments()
    {
        $this->requirePharmacie();
        $modele = new Stock();
        $this->json(['medicaments' => $modele->catalogue()]);
    }

    // POST : id_medicament, quantite (à ajouter, >= 1), date_expiration (facultative),
    //        seuil_alerte (facultatif, utilisé seulement si le médicament n'est pas encore en stock)
    // Crée la ligne si besoin, sinon augmente la quantité
    public function ajouter()
    {
        $this->exigerPost();
        $idPharmacie = $this->requirePharmacie();

        $idMedicament = (int) ($_POST['id_medicament'] ?? 0);
        $quantite = $this->lireEntier('quantite', 1, 'La quantité à ajouter doit être un entier supérieur à 0.');
        $date  = $this->lireDate();
        $seuil = $this->lireSeuil(5);

        // On ne reçoit pas un médicament déjà expiré
        if ($date !== null && $date < date('Y-m-d')) {
            $this->erreur("Ce médicament est déjà expiré (date d'expiration dépassée).");
        }

        $modele = new Stock();
        if (!$modele->medicamentExiste($idMedicament)) {
            $this->erreur("Ce médicament n'existe pas dans le catalogue.", 404);
        }

        $modele->ajouterQuantite($idPharmacie, $idMedicament, $quantite, $seuil, $date);
        $this->json(['ok' => true, 'message' => 'Quantité ajoutée au stock.'], 201);
    }

    // POST : id_stock, quantite (nouvelle quantité totale, >= 0), date_expiration (vide = effacer),
    //        seuil_alerte (facultatif)
    public function modifier()
    {
        $this->exigerPost();
        $idPharmacie = $this->requirePharmacie();

        $idStock  = (int) ($_POST['id_stock'] ?? 0);
        $quantite = $this->lireEntier('quantite', 0, 'La quantité doit être un entier positif ou nul.');
        $date     = $this->lireDate();

        $modele = new Stock();
        $ligne = $modele->trouver($idPharmacie, $idStock);
        if (!$ligne) {
            $this->erreur('Ligne de stock introuvable.', 404);
        }
        $seuil = $this->lireSeuil((int) $ligne['seuil_alerte']);

        $modele->modifier($idPharmacie, $idStock, $quantite, $seuil, $date);
        $this->json(['ok' => true, 'message' => 'Stock modifié.']);
    }

    // POST : id_stock, quantite 
    public function retirer()
    {
        $this->exigerPost();
        $idPharmacie = $this->requirePharmacie();

        $idStock  = (int) ($_POST['id_stock'] ?? 0);
        $quantite = $this->lireEntier('quantite', 1, 'La quantité à retirer doit être un entier supérieur à 0.');

        $modele = new Stock();
        $ligne = $modele->trouver($idPharmacie, $idStock);
        if (!$ligne) {
            $this->erreur('Ligne de stock introuvable.', 404);
        }
        // Le modèle refuse aussi si le stock est insuffisant
        if (!$modele->retirerQuantite($idPharmacie, $idStock, $quantite)) {
            $this->erreur('Stock insuffisant : il reste ' . $ligne['quantite'] . ' unité(s).', 409);
        }
        $this->json(['ok' => true, 'message' => 'Quantité retirée du stock.']);
    }

    // POST : id_stock
    // Règle : on ne supprime une ligne que si son stock est vide (quantité = 0)
    public function supprimer()
    {
        $this->exigerPost();
        $idPharmacie = $this->requirePharmacie();

        $idStock = (int) ($_POST['id_stock'] ?? 0);
        $modele = new Stock();
        $ligne = $modele->trouver($idPharmacie, $idStock);
        if (!$ligne) {
            $this->erreur('Ligne de stock introuvable.', 404);
        }
        if ($ligne['quantite'] > 0) {
            $this->erreur('Impossible de supprimer : il reste ' . $ligne['quantite']
                . ' unité(s) en stock. Retirez-les d\'abord.', 409);
        }

        $modele->supprimer($idPharmacie, $idStock);
        $this->json(['ok' => true, 'message' => 'Médicament retiré du stock.']);
    }
}
