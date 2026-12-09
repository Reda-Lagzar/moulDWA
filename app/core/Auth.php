<?php
declare(strict_types=1);

final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => !empty($_SERVER['HTTPS'])
            ]);
            session_start();
        }
    }

    public static function user(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function login(array $u): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['user'] = self::sessionData($u);
    }

    public static function refresh(array $u): void
    {
        self::start();
        $_SESSION['user'] = self::sessionData($u);
    }

    private static function sessionData(array $u): array
    {
        return [
            'id' => (int) ($u['id_utilisateur'] ?? $u['id'] ?? $u['user_id'] ?? 0),
            'user_id' => (int) ($u['id_utilisateur'] ?? $u['user_id'] ?? $u['id'] ?? 0),
            'nom' => $u['nom'] ?? '',
            'prenom' => $u['prenom'] ?? '',
            'email' => $u['email'] ?? '',
            'role' => $u['role'] ?? '',
            'id_pharmacie' => ($u['id_pharmacie'] ?? null) === null
                ? null
                : (int) $u['id_pharmacie'],
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    public static function connecter(array $u): void
    {
        self::login($u);
    }

    public static function utilisateur(): ?array
    {
        return self::user();
    }

    public static function deconnecter(): void
    {
        self::logout();
    }

    public static function requireLogin(bool $api = false): array
    {
        $u = self::user();

        if (!$u) {
            if ($api) {
                self::jsonResponse(['erreur' => 'Non authentifié'], 401);
            }
            self::redirect('login.html');
        }

        return $u;
    }

    public static function requireAdmin(bool $api = false): array
    {
        $u = self::requireLogin($api);

        if (!in_array($u['role'], ['admin', 'administrateur'], true)) {
            if ($api) {
                self::jsonResponse(['erreur' => 'Accès refusé'], 403);
            }

            http_response_code(403);
            exit('Accès réservé aux administrateurs.');
        }

        return $u;
    }

    public static function csrfToken(): string
    {
        self::start();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function checkCsrf(bool $api = false): void
    {
        self::start();

        $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            if ($api) {
                self::jsonResponse(
                    ['erreur' => 'Session expirée, rechargez la page.'],
                    419
                );
            }

            http_response_code(419);
            exit('Session expirée, rechargez la page.');
        }
    }

    private static function jsonResponse(array $data, int $status): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
        exit;
    }

    private static function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}
