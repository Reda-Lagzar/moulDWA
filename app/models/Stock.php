<?php
// Modèle de la table stock (uniquement du SQL).
// Toutes les méthodes reçoivent $idPharmacie : chaque pharmacie ne voit que SON stock.
class Stock extends Model
{
    // Requête commune : ligne de stock + infos du médicament
    private function requeteBase()
    {
        return 'SELECT s.id_stock, s.id_medicament, s.quantite, s.seuil_alerte, s.date_expiration, s.date_maj,
                       m.nom, m.dosage, m.forme
                FROM stock s
                JOIN medicament m ON m.id_medicament = s.id_medicament ';
    }

    // Liste du stock d'une pharmacie (recherche sur le nom du médicament)
    public function liste($idPharmacie, $recherche)
    {
        $like = '%' . $recherche . '%';
        $st = $this->db->prepare(
            $this->requeteBase() . 'WHERE s.id_pharmacie = ? AND m.nom LIKE ? ORDER BY m.nom ASC'
        );
        $st->bind_param('is', $idPharmacie, $like);
        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Une ligne de stock (null si elle n'existe pas ou si elle est à une autre pharmacie)
    public function trouver($idPharmacie, $idStock)
    {
        $st = $this->db->prepare($this->requeteBase() . 'WHERE s.id_pharmacie = ? AND s.id_stock = ?');
        $st->bind_param('ii', $idPharmacie, $idStock);
        $st->execute();
        return $st->get_result()->fetch_assoc();
    }

    // Catalogue des médicaments (lecture seule) pour la liste de saisie du nom
    public function catalogue()
    {
        $res = $this->db->query('SELECT id_medicament, nom, dosage, forme FROM medicament ORDER BY nom ASC');
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    // Vrai si le médicament existe dans le catalogue
    public function medicamentExiste($idMedicament)
    {
        $st = $this->db->prepare('SELECT id_medicament FROM medicament WHERE id_medicament = ?');
        $st->bind_param('i', $idMedicament);
        $st->execute();
        return $st->get_result()->fetch_assoc() !== null;
    }

    // Ajoute $quantite au stock. Crée la ligne si le médicament n'y est pas encore.
    
    public function ajouterQuantite($idPharmacie, $idMedicament, $quantite, $seuil, $dateExpiration)
    {
        $st = $this->db->prepare(
            'INSERT INTO stock (id_pharmacie, id_medicament, quantite, seuil_alerte, date_expiration)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE quantite = quantite + ?,
                                     date_expiration = COALESCE(?, date_expiration)'
        );
        $st->bind_param('iiiisis', $idPharmacie, $idMedicament, $quantite, $seuil,
            $dateExpiration, $quantite, $dateExpiration);
        $st->execute();
    }

    // Retire $quantite du stock. Renvoie false si le stock est insuffisant.
    public function retirerQuantite($idPharmacie, $idStock, $quantite)
    {
        $st = $this->db->prepare(
            'UPDATE stock SET quantite = quantite - ?
             WHERE id_stock = ? AND id_pharmacie = ? AND quantite >= ?'
        );
        $st->bind_param('iiii', $quantite, $idStock, $idPharmacie, $quantite);
        $st->execute();
        return $st->affected_rows === 1;
    }

    // Remplace la quantité, le seuil et la date d'expiration d'une ligne
    public function modifier($idPharmacie, $idStock, $quantite, $seuil, $dateExpiration)
    {
        $st = $this->db->prepare(
            'UPDATE stock SET quantite = ?, seuil_alerte = ?, date_expiration = ?
             WHERE id_stock = ? AND id_pharmacie = ?'
        );
        $st->bind_param('iisii', $quantite, $seuil, $dateExpiration, $idStock, $idPharmacie);
        $st->execute();
    }

    // Supprime une ligne de stock
    public function supprimer($idPharmacie, $idStock)
    {
        $st = $this->db->prepare('DELETE FROM stock WHERE id_stock = ? AND id_pharmacie = ?');
        $st->bind_param('ii', $idStock, $idPharmacie);
        $st->execute();
    }
}
