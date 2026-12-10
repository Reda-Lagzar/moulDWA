<?php
// Modèle de gestion du profil utilisateur.

require_once __DIR__ . '/../core/Model.php';

class Profil extends Model
{
    /**
     * Récupérer les informations d'un utilisateur.
     */
    public function trouverParId($id)
    {
        $sql = "
            SELECT
                u.id_utilisateur,
                u.nom,
                u.email,
                u.role,
                u.id_pharmacie,
                p.nom AS nom_pharmacie,
                p.ville,
                p.adresse,
                p.telephone
            FROM utilisateur u
            LEFT JOIN pharmacie p
                ON p.id_pharmacie = u.id_pharmacie
            WHERE u.id_utilisateur = ?
            LIMIT 1
        ";

        $st = $this->db->prepare($sql);
        $st->bind_param('i', $id);
        $st->execute();

        return $st->get_result()->fetch_assoc();
    }

    
     // Modifier le nom et l'adresse email.
     
    public function modifierInformations($id, $nom, $email)
    {
        $sql = "
            UPDATE utilisateur
            SET nom = ?, email = ?
            WHERE id_utilisateur = ?
        ";

        $st = $this->db->prepare($sql);
        $st->bind_param('ssi', $nom, $email, $id);

        return $st->execute();
    }

    
    // Récupérer le hash du mot de passe.
    
    public function trouverMotDePasse($id)
    {
        $st = $this->db->prepare(
            'SELECT mot_de_passe FROM utilisateur WHERE id_utilisateur = ?'
        );

        $st->bind_param('i', $id);
        $st->execute();

        $resultat = $st->get_result()->fetch_assoc();

        return $resultat ? $resultat['mot_de_passe'] : null;
    }

    
    // Modifier le mot de passe après vérification.
    
    public function changerMotDePasse($id, $nouveauMotDePasse)
    {
        $hash = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);

        $st = $this->db->prepare(
            'UPDATE utilisateur SET mot_de_passe = ? WHERE id_utilisateur = ?'
        );

        $st->bind_param('si', $hash, $id);

        return $st->execute();
    }
}