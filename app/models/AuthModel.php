<?php

require_once __DIR__ . '/../core/Model.php';

class AuthModel extends Model
{
    public function trouverParEmail(string $email): ?array
    {
        $st = $this->db->prepare(
            'SELECT id_utilisateur, nom, email, mot_de_passe, role, id_pharmacie
             FROM utilisateur
             WHERE email = ?
             LIMIT 1'
        );
        $st->bind_param('s', $email);
        $st->execute();

        $utilisateur = $st->get_result()->fetch_assoc();

        return $utilisateur ?: null;
    }
}
