<?php
// Modèle de la table utilisateur (uniquement du SQL ici).
class Utilisateur extends Model
{
    public function trouverParEmail($email)
    {
        $st = $this->db->prepare('SELECT * FROM utilisateur WHERE email = ?');
        $st->bind_param('s', $email);
        $st->execute();
        return $st->get_result()->fetch_assoc();   // null si introuvable
    }

    public function trouverParId($id)
    {
        $st = $this->db->prepare('SELECT * FROM utilisateur WHERE id_utilisateur = ?');
        $st->bind_param('i', $id);
        $st->execute();
        return $st->get_result()->fetch_assoc();
    }

    // Crée un compte (le mot de passe est haché ici). Renvoie le nouvel id.
    public function creer($nom, $email, $motDePasse, $role, $idPharmacie)
    {
        if ($role !== 'pharmacien' && $role !== 'admin') {
            throw new InvalidArgumentException('Rôle invalide.');
        }
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
        $st = $this->db->prepare(
            'INSERT INTO utilisateur (nom, email, mot_de_passe, role, id_pharmacie) VALUES (?,?,?,?,?)'
        );
        $st->bind_param('ssssi', $nom, $email, $hash, $role, $idPharmacie);
        $st->execute();
        return $this->db->insert_id;
    }

    // Utilisé par l'admin quand une demande est acceptée
    public function lierPharmacie($idUtilisateur, $idPharmacie)
    {
        $st = $this->db->prepare('UPDATE utilisateur SET id_pharmacie = ? WHERE id_utilisateur = ?');
        $st->bind_param('ii', $idPharmacie, $idUtilisateur);
        $st->execute();
    }
}
