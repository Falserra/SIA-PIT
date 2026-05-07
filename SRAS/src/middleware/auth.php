<?php
// src/middleware/auth.php


require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';


class Auth {


    public static function requireLogin(): array {
        if (empty($_SESSION['user_id'])) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }

        // Validate that the session token in DB is still valid
        $user = self::validateSession($_SESSION['session_token'] ?? '');
        if (!$user) {
            self::logout();
            header('Location: ' . BASE_URL . '/login.php?reason=session_expired');
            exit;
        }

        return $user;
    }


    public static function requireRole(string|array $roles): array {
        $user = self::requireLogin();
        $roles = is_array($roles) ? $roles : [$roles];

        if (!in_array($user['role'], $roles)) {
            http_response_code(403);
            include __DIR__ . '/../../src/views/errors/403.php';
            exit;
        }

        return $user;
    }


    public static function redirectIfLoggedIn(): void {
        if (!empty($_SESSION['user_id'])) {
            // Check the role to decide where to send them
            $role = strtolower($_SESSION['user_role'] ?? 'student');
            
            if (in_array($role, ['admin', 'registrar'])) {
                header('Location: ' . BASE_URL . '/admin/dashboard.php');
            } else {
                header('Location: ' . BASE_URL . '/dashboard.php');
            }
            exit;
        }
    }



    public static function attempt(string $email, string $password): array|false {
        $db = Database::getInstance();

        $stmt = $db->prepare("
            SELECT u.id, u.email, u.password_hash, u.first_name, u.last_name,
                u.is_active, u.is_verified, u.role_id, r.name AS role
            FROM   users u
            JOIN   roles r ON u.role_id = r.id
            WHERE  u.email = ?
            AND  u.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        if (!$user['is_active']) {
            return false;
        }

        return $user;
    }

    public static function createSession(array $user): void {
        $db = Database::getInstance();

        session_regenerate_id(true);

        $token = bin2hex(random_bytes(32));
        $ip    = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua    = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);

        $stmt = $db->prepare("
            INSERT INTO user_sessions (id, user_id, ip_address, user_agent, expires_at)
            VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))
        ");
        $stmt->execute([$token, $user['id'], $ip, $ua, SESSION_LIFETIME]);
        error_log('createSession INSERT rows: ' . $stmt->rowCount());

        $db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?")
        ->execute([$user['id']]);

        $_SESSION['user_id']       = $user['id'];
        $_SESSION['user_role']     = $user['role'];    // role name (Admin, User)
        $_SESSION['user_role_id']  = $user['role_id']; // add this
        $_SESSION['session_token'] = $token;
        error_log('createSession SESSION set, token: ' . $token);
    }

    public static function validateSession(string $token): array|false {
        if (empty($token)) return false;

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.email, u.first_name, u.last_name,
                u.is_active, u.role_id, r.name AS role
            FROM user_sessions s
            JOIN users u ON s.user_id = u.id
            JOIN roles r ON u.role_id = r.id
            WHERE s.id = ?
            AND s.expires_at > NOW()
            AND u.deleted_at IS NULL
            AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) return false;

        // Update session values
        $_SESSION['user_id']       = $user['id'];
        $_SESSION['user_role']     = $user['role'];
        $_SESSION['user_role_id']  = $user['role_id'];

        $db->prepare("UPDATE user_sessions SET last_active = NOW() WHERE id = ?")
        ->execute([$token]);

        return $user;
    }


    public static function logout(): void {
        $db = Database::getInstance();

        if (!empty($_SESSION['session_token'])) {
            $db->prepare("DELETE FROM user_sessions WHERE id = ?")
               ->execute([$_SESSION['session_token']]);
        }

        $_SESSION = [];
        session_destroy();

        // Delete session cookie
        setcookie(SESSION_NAME, '', time() - 3600, '/');
    }


    public static function csrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(): void {
        $submitted = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
            http_response_code(419);
            die('CSRF token mismatch. Please go back and try again.');
        }
    }


    public static function user(): ?array {
        if (empty($_SESSION['user_id'])) return null;
        return [
            'id'    => $_SESSION['user_id'],
            'email' => $_SESSION['user_email'],
            'name'  => $_SESSION['user_name'],
            'role'  => $_SESSION['user_role'],
        ];
    }
}
