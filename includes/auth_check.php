<?php

/**
 * ============================================
 * ThreadLine Studio
 * Authentication Check & CSRF Protection
 * ============================================
 */

declare(strict_types=1);


// ============================================
// 1. START PHP SESSION SAFELY
// ============================================

if (session_status() === PHP_SESSION_NONE) {

    // Enable stricter session security.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    // Detect HTTPS connection.
    $isSecure = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    // Configure session cookie.
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}


// ============================================
// 2. CSRF TOKEN GENERATION
// ============================================

if (!function_exists('generateCsrfToken')) {

    function generateCsrfToken(): string
    {
        // Generate a secure token if one does not exist.
        if (
            empty($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token'])
        ) {

            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );

        }

        return $_SESSION['csrf_token'];
    }

}


// ============================================
// 3. CSRF TOKEN VERIFICATION
// ============================================

if (!function_exists('verifyCsrfToken')) {

    function verifyCsrfToken(?string $submittedToken): bool
    {
        // Check whether a valid session token exists.
        if (
            empty($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token']) ||
            $submittedToken === null
        ) {

            return false;

        }

        // Compare tokens securely.
        return hash_equals(
            $_SESSION['csrf_token'],
            $submittedToken
        );
    }

}


// ============================================
// 4. CHECK USER AUTHENTICATION
// ============================================

if (empty($_SESSION['user_id'])) {

    // Set warning flash message.
    $_SESSION['flash_message'] = [
        'type' => 'warning',
        'message' => 'Please login first to access this page.'
    ];


    // ========================================
    // 5. DETECT APPLICATION BASE PATH
    // ========================================

    $scriptName = str_replace(
        '\\',
        '/',
        $_SERVER['SCRIPT_NAME'] ?? '/'
    );

    $scriptDirectory = rtrim(
        dirname($scriptName),
        '/'
    );

    // Handle pages inside the auth folder.
    if (basename($scriptDirectory) === 'auth') {

        $scriptDirectory = rtrim(
            dirname($scriptDirectory),
            '/'
        );

    }

    // Handle root directory.
    if (
        $scriptDirectory === '.' ||
        $scriptDirectory === '/'
    ) {

        $scriptDirectory = '';

    }


    // ========================================
    // 6. REDIRECT TO LOGIN PAGE
    // ========================================

    $loginUrl = $scriptDirectory . '/auth/login.php';

    header('Location: ' . $loginUrl);

    exit;

}


// ============================================
// END OF AUTHENTICATION CHECK
// ============================================

?>