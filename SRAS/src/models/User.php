<?php
// src/models/User.php


require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

class User {


    public static function validateRegistration(array $data): array {
        $errors = [];

        // First name
        if (empty(trim($data['first_name'] ?? ''))) {
            $errors['first_name'] = 'First name is required.';
        } elseif (strlen($data['first_name']) > 100) {
            $errors['first_name'] = 'First name must be under 100 characters.';
        }

        // Last name
        if (empty(trim($data['last_name'] ?? ''))) {
            $errors['last_name'] = 'Last name is required.';
        }

        // School ID (optional but validated if provided)
        if (!empty($data['school_id']) && !preg_match('/^[A-Za-z0-9\-]{3,30}$/', $data['school_id'])) {
            $errors['school_id'] = 'School ID must be 3–30 alphanumeric characters.';
        }

        // Email
        if (empty($data['email'])) {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (self::emailExists($data['email'])) {
            $errors['email'] = 'This email address is already registered.';
        }

        // Password
        if (empty($data['password'])) {
            $errors['password'] = 'Password is required.';
        } elseif (strlen($data['password']) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        } elseif (!preg_match('/[A-Z]/', $data['password'])) {
            $errors['password'] = 'Password must contain at least one uppercase letter.';
        } elseif (!preg_match('/[0-9]/', $data['password'])) {
            $errors['password'] = 'Password must contain at least one number.';
        }

        // Confirm password
        if (($data['password'] ?? '') !== ($data['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        return $errors;
    }


    public static function validateLogin(array $data): array {
        $errors = [];

        if (empty($data['email'])) {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if (empty($data['password'])) {
            $errors['password'] = 'Password is required.';
        }

        return $errors;
    }


    public static function create(array $data): string {
        $db = Database::getInstance();

        $stmt = $db->prepare("
            INSERT INTO users
                (role_id, school_id, email, password_hash,
                 first_name, last_name, middle_name, phone)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $data['role_id']    ?? 1,          // default: student
            $data['school_id']  ?? null,
            strtolower(trim($data['email'])),
            password_hash($data['password'], HASH_ALGO, ['cost' => HASH_COST]),
            trim($data['first_name']),
            trim($data['last_name']),
            trim($data['middle_name'] ?? '') ?: null,
            trim($data['phone'] ?? '') ?: null,
        ]);

        return $db->lastInsertId();
    }


    public static function findById(string $id): ?array {
        $db   = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.*, r.name AS role
            FROM   users u
            JOIN   roles r ON u.role_id = r.id
            WHERE  u.id = ? AND u.deleted_at IS NULL
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }


    public static function emailExists(string $email): bool {
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT 1 FROM users WHERE email = ? AND deleted_at IS NULL");
        $stmt->execute([strtolower(trim($email))]);
        return (bool) $stmt->fetch();
    }
}
