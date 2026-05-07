<?php
// src/controllers/AuthController.php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {

    public static function register(): void {
        Auth::verifyCsrf();

        $data   = self::sanitizeInput($_POST);
        $errors = User::validateRegistration($data);

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_old']    = $data;
            header('Location: ' . BASE_URL . '/register.php');
            exit;
        }

        try {
            $data['role_id'] = 1;
            User::create($data);

            $_SESSION['flash'] = [
                'type'    => 'success',
                'message' => 'Account created! You can now log in.',
            ];

            header('Location: ' . BASE_URL . '/login.php');
            exit;

        } catch (PDOException $e) {
            error_log('Registration error: ' . $e->getMessage());
            $_SESSION['form_errors'] = ['general' => 'Registration failed. Please try again.'];
            header('Location: ' . BASE_URL . '/register.php');
            exit;
        }
    }

    public static function login(): void {
        Auth::verifyCsrf();

        $data   = self::sanitizeInput($_POST);
        $errors = User::validateLogin($data);

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_old']    = ['email' => $data['email']];
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }

        $user = Auth::attempt($data['email'], $data['password']);

        if (!$user) {
            $_SESSION['form_errors'] = ['general' => 'Invalid email or password.'];
            $_SESSION['form_old']    = ['email' => $data['email']];
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }

        // 1. This creates the session (sets $_SESSION['user_role'])
        Auth::createSession($user);
        
        // 2. Get the role from the session we just created
        $role = strtolower($_SESSION['user_role'] ?? 'student'); 

        // 3. Perform the redirect
        if (in_array($role, ['admin', 'registrar'])) {
            $redirect = '/SRAS/public/admin/dashboard.php';
        } else {
            $redirect = $_SESSION['redirect_after_login'] ?? '/SRAS/public/dashboard.php';
            unset($_SESSION['redirect_after_login']);
        }

        header('Location: ' . $redirect);
        exit;
    }

    public static function logout(): void {
        Auth::logout();
        $_SESSION['flash'] = ['type' => 'info', 'message' => 'You have been logged out.'];
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    private static function sanitizeInput(array $input): array {
        return array_map(fn($v) => is_string($v) ? trim(strip_tags($v)) : $v, $input);
    }
}


if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    AuthController::logout();
}