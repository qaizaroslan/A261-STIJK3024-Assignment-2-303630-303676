<?php

/**
 * ============================================
 * ThreadLine Studio
 * User Logout
 * ============================================
 */

declare(strict_types=1);


// ============================================
// START SESSION
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ============================================
// CLEAR ALL SESSION VARIABLES
// ============================================

$_SESSION = [];


// ============================================
// EXPIRE SESSION COOKIE
// ============================================

if (ini_get('session.use_cookies')) {

    $cookieParams = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $cookieParams['path'],
            'domain' => $cookieParams['domain'],
            'secure' => $cookieParams['secure'],
            'httponly' => $cookieParams['httponly'],
            'samesite' => $cookieParams['samesite'] ?? 'Lax'
        ]
    );

}


// ============================================
// DESTROY OLD SESSION
// ============================================

session_destroy();


// ============================================
// CREATE A NEW SESSION FOR FLASH MESSAGE
// ============================================

// Clear the old session ID before starting
// a completely new session.

session_id('');

session_start();


// ============================================
// SET LOGOUT CONFIRMATION MESSAGE
// ============================================

$_SESSION['flash_message'] = [
    'type' => 'success',
    'message' => 'You have been logged out successfully.'
];


// ============================================
// REDIRECT TO LOGIN PAGE
// ============================================

header('Location: login.php');
exit;

?>