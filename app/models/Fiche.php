<?php
// Modèle Fiche : lit les infos d'une pharmacie (uniquement du SQL ici).
class Fiche extends Model
{
    // Renvoie la pharmacie active avec le nom de son pharmacien, ou null
    public function trouver($id)
    {
        $st = $this->db->prepare(
            "SELECT p.nom, p.ville, p.adresse, p.telephone, p.horaires, p.garde,
                    u.nom AS pharmacien
             FROM pharmacie p
             LEFT JOIN utilisateur u
                    ON u.id_pharmacie = p.id_pharmacie AND u.role = 'pharmacien'
             WHERE p.id_pharmacie = ? AND p.statut = 'active'
             LIMIT 1"
        );
        $st->bind_param('i', $id);
        $st->execute();
        return $st->get_result()->fetch_assoc();   // null si introuvable
    }
}