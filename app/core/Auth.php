<?php

class Auth
{
    public static function connecter($u)
    {
        session_regenerate_id(true);
        $_SESSION['user_id']      = (int) $u['id_utilisateur'];
        $_SESSION['nom']          = $u['nom'];
        $_SESSION['role']         = $u['role'];
        $_SESSION['id_pharmacie'] = $u['id_pharmacie'] === null ? null : (int) $u['id_pharmacie'];
    }

    public static function deconnecter()
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function utilisateur()
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        return [
            'user_id'      => $_SESSION['user_id'],
            'nom'          => $_SESSION['nom'],
            'role'         => $_SESSION['role'],
            'id_pharmacie' => $_SESSION['id_pharmacie'],
        ];
    }
}
