<?php

/**
 * ============================================
 * ThreadLine Studio
 * User Registration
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
// DATABASE CONNECTION
// ============================================

require_once __DIR__ . '/../config/db.php';


// ============================================
// INITIALISE VARIABLES
// ============================================

$errors = [];
$success = false;

$fullName = '';
$email = '';
$password = '';
$confirmPassword = '';


// ============================================
// CSRF SECURITY TOKEN
// ============================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// ============================================
// PROCESS REGISTRATION FORM
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get form values safely.
    $fullName = isset($_POST['full_name']) && is_string($_POST['full_name'])
        ? trim($_POST['full_name'])
        : '';

    $email = isset($_POST['email']) && is_string($_POST['email'])
        ? trim($_POST['email'])
        : '';

    $password = isset($_POST['password']) && is_string($_POST['password'])
        ? $_POST['password']
        : '';

    $confirmPassword = isset($_POST['confirm_password']) && is_string($_POST['confirm_password'])
        ? $_POST['confirm_password']
        : '';


    // ========================================
    // 1. VERIFY CSRF TOKEN
    // ========================================

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $errors[] = 'Invalid form submission. Please refresh the page and try again.';
    }


    // ========================================
    // 2. CHECK EMPTY FIELDS
    // ========================================

    if (empty($fullName)) {
        $errors[] = 'Full name is required.';
    }

    if (empty($email)) {
        $errors[] = 'Email address is required.';
    }

    if (empty($password)) {
        $errors[] = 'Password is required.';
    }

    if (empty($confirmPassword)) {
        $errors[] = 'Please confirm your password.';
    }


    // ========================================
    // 3. VALIDATE FULL NAME
    // ========================================

    if (!empty($fullName) && strlen($fullName) > 100) {
        $errors[] = 'Full name must not exceed 100 characters.';
    }


    // ========================================
    // 4. VALIDATE EMAIL FORMAT
    // ========================================

    if (!empty($email)) {

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (strlen($email) > 150) {
            $errors[] = 'Email address must not exceed 150 characters.';
        }
    }


    // ========================================
    // 5. VALIDATE PASSWORD LENGTH
    // ========================================

    if (!empty($password)) {

        $passwordLength = function_exists('mb_strlen')
            ? mb_strlen($password, 'UTF-8')
            : strlen($password);

        if ($passwordLength < 8) {
            $errors[] = 'Password must contain at least 8 characters.';
        }
    }


    // ========================================
    // 6. CHECK PASSWORD CONFIRMATION
    // ========================================

    if (
        !empty($password) &&
        !empty($confirmPassword) &&
        $password !== $confirmPassword
    ) {
        $errors[] = 'Password and confirm password do not match.';
    }


    // ========================================
    // 7. CHECK UNIQUE EMAIL AND REGISTER USER
    // ========================================

    if (empty($errors)) {

        try {

            // Get reusable PDO connection.
            $pdo = getPDO();


            // ------------------------------------
            // CHECK WHETHER EMAIL ALREADY EXISTS
            // ------------------------------------

            $checkEmail = $pdo->prepare(
                "SELECT id FROM users WHERE email = :email LIMIT 1"
            );

            $checkEmail->execute([
                ':email' => $email
            ]);


            if ($checkEmail->fetch()) {

                $errors[] = 'This email address is already registered. Please use another email.';

            } else {

                // --------------------------------
                // HASH PASSWORD
                // --------------------------------

                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


                // --------------------------------
                // INSERT NEW USER INTO DATABASE
                // --------------------------------

                $insertUser = $pdo->prepare(
                    "INSERT INTO users
                    (full_name, email, password_hash)
                    VALUES
                    (:full_name, :email, :password_hash)"
                );

                $insertUser->execute([
                    ':full_name' => $fullName,
                    ':email' => $email,
                    ':password_hash' => $passwordHash
                ]);


                // Registration successful.
                $success = true;


                // Remove form token after successful registration.
                unset($_SESSION['csrf_token']);


                // Clear sensitive form values.
                $password = '';
                $confirmPassword = '';

            }

        } catch (PDOException $e) {

            // Log database error for the developer.
            error_log('Registration Database Error: ' . $e->getMessage());

            // Handle duplicate email caused by a simultaneous registration.
            if (
                ($e->errorInfo[1] ?? null) === 1062
            ) {

                $errors[] = 'This email address is already registered. Please use another email.';

            } else {

                $errors[] = 'Registration failed due to a database error. Please try again later.';

            }

        } catch (RuntimeException $e) {

            error_log('Registration Connection Error: ' . $e->getMessage());

            $errors[] = 'Unable to connect to the database. Please try again later.';

        }

    }

}


// ============================================
// INCLUDE SHARED HEADER
// ============================================

require_once __DIR__ . '/../includes/header.php';

?>

<!-- ============================================
     REGISTRATION PAGE
============================================ -->

<div class="row justify-content-center">

    <div class="col-md-8 col-lg-6">

        <div class="auth-card">

            <?php if ($success): ?>

                <!-- ====================================
                     REGISTRATION SUCCESS MESSAGE
                ==================================== -->

                <div class="text-center">

                    <h2 class="text-success">
                        Registration Successful!
                    </h2>

                    <p class="text-muted">
                        Welcome to ThreadLine Studio.
                    </p>

                    <div class="alert alert-success" role="alert">

                        Your account has been created successfully.

                        You can now login using your registered email address.

                    </div>

                    <a
                        href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="btn btn-primary w-100"
                    >
                        Proceed to Login
                    </a>

                </div>


            <?php else: ?>


                <!-- ====================================
                     REGISTRATION FORM
                ==================================== -->

                <h2>Create an Account</h2>

                <p class="text-center text-muted mb-4">
                    Register to access ThreadLine Studio.
                </p>


                <!-- DISPLAY VALIDATION ERRORS -->

                <?php if (!empty($errors)): ?>

                    <div class="alert alert-danger" role="alert">

                        <strong>Please fix the following errors:</strong>

                        <ul class="mb-0 mt-2">

                            <?php foreach ($errors as $error): ?>

                                <li>
                                    <?= htmlspecialchars(
                                        $error,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                <?php endif; ?>


                <!-- REGISTRATION FORM -->

                <form method="POST" action="" autocomplete="on">

                    <!-- CSRF TOKEN -->

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['csrf_token'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >


                    <!-- FULL NAME -->

                    <div class="mb-3">

                        <label for="full_name" class="form-label">
                            Full Name
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="full_name"
                            name="full_name"
                            placeholder="Enter your full name"
                            value="<?= htmlspecialchars(
                                $fullName,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >

                    </div>


                    <!-- EMAIL ADDRESS -->

                    <div class="mb-3">

                        <label for="email" class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            placeholder="example@email.com"
                            value="<?= htmlspecialchars(
                                $email,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            maxlength="150"
                            autocomplete="email"
                            required
                        >

                    </div>


                    <!-- PASSWORD -->

                    <div class="mb-3">

                        <label for="password" class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <small class="text-muted">
                            Password must contain at least 8 characters.
                        </small>

                    </div>


                    <!-- CONFIRM PASSWORD -->

                    <div class="mb-4">

                        <label for="confirm_password" class="form-label">
                            Confirm Password
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Re-enter your password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                    </div>


                    <!-- SUBMIT BUTTON -->

                    <button
                        type="submit"
                        class="btn btn-primary w-100"
                    >
                        Create Account
                    </button>


                    <!-- LOGIN LINK -->

                    <div class="text-center mt-4">

                        <p class="mb-0">

                            Already have an account?

                            <a
                                href="<?= htmlspecialchars(
                                    $loginUrl,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                class="text-decoration-none fw-bold"
                            >
                                Login here
                            </a>

                        </p>

                    </div>

                </form>


            <?php endif; ?>

        </div>

    </div>

</div>


<?php

// ============================================
// INCLUDE SHARED FOOTER
// ============================================

require_once __DIR__ . '/../includes/footer.php';

?>