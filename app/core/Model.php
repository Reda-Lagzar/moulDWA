<?php

abstract class Model
{
    protected mysqli $db;

    public function __construct()
    {
        $host = self::environmentValue('DB_HOST', '127.0.0.1');
        $database = self::environmentValue('DB_NAME', 'mouldwa_test');
        $user = self::environmentValue('DB_USER', 'root');
        $password = getenv('DB_PASSWORD');

        if ($password === false) {
            $password = '';
        }

        $portValue = getenv('DB_PORT');
        $port = $portValue === false || $portValue === ''
            ? 3306
            : filter_var($portValue, FILTER_VALIDATE_INT);

        if ($port === false || $port < 1 || $port > 65535) {
            throw new RuntimeException('La variable DB_PORT est invalide.');
        }

        $this->db = new mysqli($host, $user, $password, $database, $port);
        $this->db->set_charset('utf8mb4');
    }

    private static function environmentValue(
        string $name,
        string $default
    ): string
    {
        $value = getenv($name);

        return $value === false || $value === '' ? $default : $value;
    }
}
