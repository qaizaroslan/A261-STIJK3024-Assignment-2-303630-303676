<?php

/**
 * ============================================
 * ThreadLine Studio
 * Protected Dashboard / Homepage
 * ============================================
 */

declare(strict_types=1);


// ============================================
// 1. CHECK USER AUTHENTICATION
// ============================================

// Users must log in before accessing this page.

require_once __DIR__ . '/includes/auth_check.php';


// ============================================
// 2. GET USER SESSION INFORMATION
// ============================================

$userId = $_SESSION['user_id'];

$fullName = $_SESSION['full_name'] ?? 'User';

$email = $_SESSION['email'] ?? '';


// Escape output for security.
$fullName = htmlspecialchars(
    (string) $fullName,
    ENT_QUOTES,
    'UTF-8'
);

$email = htmlspecialchars(
    (string) $email,
    ENT_QUOTES,
    'UTF-8'
);


// ============================================
// 3. INCLUDE SHARED HEADER
// ============================================

require_once __DIR__ . '/includes/header.php';

?>


<!-- ============================================
     THREADLINE STUDIO DASHBOARD
============================================ -->

<div class="container-fluid">


    <!-- PAGE WELCOME SECTION -->

    <div class="mb-4">

        <h1 class="page-title">
            Welcome to ThreadLine Studio!
        </h1>

        <p class="page-subtitle">
            Shop Inventory Management System
        </p>

    </div>


    <!-- ========================================
         WELCOME CARD
    ========================================= -->

    <div class="card">

        <div class="card-body p-4">

            <h4 class="mb-3">

                Hello, <?= $fullName ?>!

            </h4>

            <p class="text-muted">

                Welcome to the ThreadLine Studio dashboard.

                You have successfully logged in to your account.

                You can now access the shop inventory management
                system.

            </p>

            <hr>

            <div class="row">

                <!-- USER ID -->

                <div class="col-md-6 mb-3">

                    <p class="text-muted mb-1">
                        User ID
                    </p>

                    <h6>
                        <?= htmlspecialchars(
                            (string) $userId,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h6>

                </div>


                <!-- USER EMAIL -->

                <div class="col-md-6 mb-3">

                    <p class="text-muted mb-1">
                        Email Address
                    </p>

                    <h6>
                        <?= $email ?>
                    </h6>

                </div>

            </div>

            <div class="alert alert-success mb-0" role="alert">

                <strong>Account Status:</strong>

                Authenticated successfully.

            </div>

        </div>

    </div>


    <!-- ========================================
         DASHBOARD INFORMATION
    ========================================= -->

    <div class="row mt-4">


        <!-- INVENTORY MANAGEMENT CARD -->

        <div class="col-md-6 col-lg-4">

            <div class="card h-100">

                <div class="card-body">

                    <h5 class="card-title">
                        Inventory Management
                    </h5>

                    <p class="card-text text-muted">

                        Manage clothing products, monitor stock
                        quantities and update product information.

                    </p>

                    <span class="badge bg-secondary">
                        Coming Soon
                    </span>

                </div>

            </div>

        </div>


        <!-- PRODUCT MANAGEMENT CARD -->

        <div class="col-md-6 col-lg-4">

            <div class="card h-100">

                <div class="card-body">

                    <h5 class="card-title">
                        Product Information
                    </h5>

                    <p class="card-text text-muted">

                        Keep product names, categories, descriptions
                        and prices organised.

                    </p>

                    <span class="badge bg-secondary">
                        Coming Soon
                    </span>

                </div>

            </div>

        </div>


        <!-- ACCOUNT SECURITY CARD -->

        <div class="col-md-6 col-lg-4">

            <div class="card h-100">

                <div class="card-body">

                    <h5 class="card-title">
                        Account Security
                    </h5>

                    <p class="card-text text-muted">

                        Your account is protected using PHP sessions
                        and password hashing.

                    </p>

                    <span class="badge bg-success">
                        Active
                    </span>

                </div>

            </div>

        </div>


    </div>


    <!-- ========================================
         LOGOUT BUTTON
    ========================================= -->

    <div class="mt-4 mb-4">

        <a
            href="auth/logout.php"
            class="btn btn-outline-danger"
        >
            Logout
        </a>

    </div>


</div>


<?php

// ============================================
// 4. INCLUDE SHARED FOOTER
// ============================================

require_once __DIR__ . '/includes/footer.php';

?>