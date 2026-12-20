<?php

/**
 * ============================================
 * ThreadLine Studio
 * Shared Header
 * ============================================
 */

// Start session if it has not already started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ============================================
// DETECT APPLICATION BASE PATH
// ============================================

// Get the current PHP script path.
$scriptName = str_replace(
    '\\',
    '/',
    $_SERVER['SCRIPT_NAME'] ?? '/'
);

// Get the directory of the current script.
$scriptDirectory = rtrim(dirname($scriptName), '/');

// If the page is inside /auth/, go back to project root.
if (basename($scriptDirectory) === 'auth') {
    $scriptDirectory = rtrim(dirname($scriptDirectory), '/');
}

// Handle root directory.
if ($scriptDirectory === '.' || $scriptDirectory === '/') {
    $scriptDirectory = '';
}

$appBaseUrl = $scriptDirectory;


// ============================================
// NAVIGATION PATHS
// ============================================

// Use /auth/ when the authentication folder exists.
// Otherwise, use the project root.
$projectRoot = dirname(__DIR__);

$authPath = is_dir($projectRoot . '/auth')
    ? '/auth'
    : '';

$homeUrl = $appBaseUrl . '/index.php';

$inventoryUrl = $appBaseUrl . '/inventory.php';

$addItemUrl = $appBaseUrl . '/add_item.php';

$loginUrl = $appBaseUrl . $authPath . '/login.php';

$registerUrl = $appBaseUrl . $authPath . '/register.php';

$logoutUrl = $appBaseUrl . $authPath . '/logout.php';

$cssUrl = $appBaseUrl . '/assets/css/style.css';

// Use the active script filename so the highlight follows the current page.
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');


// ============================================
// LOGIN SESSION STATUS
// ============================================

$isLoggedIn = isset($_SESSION['user_id']);

$userName = $_SESSION['full_name'] ?? '';


// ============================================
// FLASH MESSAGE HANDLING
// ============================================

// Flash messages are displayed once and then removed.
$flashMessage = $_SESSION['flash_message'] ?? null;

unset($_SESSION['flash_message']);

$alertType = 'success';
$alertText = '';

// Check whether a flash message exists.
if (is_array($flashMessage)) {

    $alertText = $flashMessage['message'] ?? '';

    $allowedTypes = [
        'success',
        'danger',
        'warning',
        'info',
        'primary',
        'secondary'
    ];

    $requestedType = $flashMessage['type'] ?? 'success';

    if (in_array($requestedType, $allowedTypes, true)) {
        $alertType = $requestedType;
    }

} elseif (is_string($flashMessage)) {

    $alertText = $flashMessage;

}


// Escape output for security.
$alertText = htmlspecialchars(
    (string) $alertText,
    ENT_QUOTES,
    'UTF-8'
);

$userName = htmlspecialchars(
    (string) $userName,
    ENT_QUOTES,
    'UTF-8'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="ThreadLine Studio Shop Inventory Management System">
    <meta name="theme-color" content="#FAF7F5">

    <title>ThreadLine Studio</title>

    <!-- Bootstrap 5 CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Custom CSS -->
    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($cssUrl, ENT_QUOTES, 'UTF-8') ?>"
    >

</head>

<body>


<!-- ============================================
     NAVIGATION BAR
============================================ -->

<nav class="navbar navbar-expand-lg navbar-light site-navbar sticky-top">

    <div class="container">

        <!-- Brand Name -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>">
            <span class="brand-mark" aria-hidden="true">T</span>
            <span>ThreadLine <span class="brand-studio">Studio</span></span>
        </a>


        <!-- Mobile Toggle Button -->
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavbar"
            aria-controls="mainNavbar"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >

            <span class="navbar-toggler-icon"></span>

        </button>


        <!-- Navigation Links -->
        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center">


                <!-- Home Link -->
                <li class="nav-item">

                    <a
                        class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>"
                        href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>
                    >
                        Home
                    </a>

                </li>


                <?php if ($isLoggedIn): ?>

                    <!-- Inventory Link -->
                    <li class="nav-item">

                        <a
                            class="nav-link <?= in_array($currentPage, ['inventory.php', 'edit_item.php', 'delete_item.php'], true) ? 'active' : '' ?>"
                            href="<?= htmlspecialchars($inventoryUrl, ENT_QUOTES, 'UTF-8') ?>"
                            <?= in_array($currentPage, ['inventory.php', 'edit_item.php', 'delete_item.php'], true) ? 'aria-current="page"' : '' ?>
                        >
                            Inventory
                        </a>

                    </li>


                    <!-- Add Item Link -->
                    <li class="nav-item">

                        <a
                            class="nav-link <?= $currentPage === 'add_item.php' ? 'active' : '' ?>"
                            href="<?= htmlspecialchars($addItemUrl, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $currentPage === 'add_item.php' ? 'aria-current="page"' : '' ?>
                        >
                            Add Item
                        </a>

                    </li>


                    <!-- Logout Link -->
                    <li class="nav-item">

                        <a
                            class="nav-link <?= $currentPage === 'logout.php' ? 'active' : '' ?>"
                            href="<?= htmlspecialchars($logoutUrl, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $currentPage === 'logout.php' ? 'aria-current="page"' : '' ?>
                        >
                            Logout
                        </a>

                    </li>


                <?php else: ?>

                    <!-- Logged-out Navigation -->

                    <li class="nav-item">

                        <a
                            class="nav-link <?= $currentPage === 'login.php' ? 'active' : '' ?>"
                            href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $currentPage === 'login.php' ? 'aria-current="page"' : '' ?>
                        >
                            Login
                        </a>

                    </li>


                    <li class="nav-item">

                        <a
                            class="nav-link <?= $currentPage === 'register.php' ? 'active' : '' ?>"
                            href="<?= htmlspecialchars($registerUrl, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $currentPage === 'register.php' ? 'aria-current="page"' : '' ?>
                        >
                            Register
                        </a>

                    </li>

                <?php endif; ?>


            </ul>

        </div>

    </div>

</nav>


<!-- ============================================
     MAIN CONTENT
============================================ -->

<main class="container py-4">


    <!-- ========================================
         FLASH MESSAGE ALERT
    ========================================= -->

    <?php if (!empty($alertText)): ?>

        <div
            class="alert alert-<?= htmlspecialchars($alertType, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show"
            role="alert"
        >

            <?= $alertText ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"
            ></button>

        </div>

    <?php endif; ?>