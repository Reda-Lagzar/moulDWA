<?php
// Modèle Demande : table `demande` (demande "Devenir partenaire").
class Demande extends Model
{
    // Enregistre une demande (statut = en_attente par défaut). Renvoie le nouvel id.
    public function creer($nomPharmacie, $ville, $adresse, $telephone, $nomResponsable, $email, $motDePasse)
    {
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
        $st = $this->db->prepare(
            'INSERT INTO demande (nom_pharmacie, ville, adresse, telephone, nom_responsable, email, mot_de_passe)
             VALUES (?,?,?,?,?,?,?)'
        );
        $st->bind_param('sssssss', $nomPharmacie, $ville, $adresse, $telephone, $nomResponsable, $email, $hash);
        $st->execute();
        return $this->db->insert_id;
    }
}