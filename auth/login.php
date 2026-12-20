<?php

/**
 * ============================================
 * ThreadLine Studio
 * User Login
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

$error = '';

$email = '';


// ============================================
// REDIRECT IF ALREADY LOGGED IN
// ============================================

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}


// ============================================
// CREATE CSRF TOKEN
// ============================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// ============================================
// PROCESS LOGIN FORM
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get form values safely.
    $email = isset($_POST['email']) && is_string($_POST['email'])
        ? trim($_POST['email'])
        : '';

    $password = isset($_POST['password']) && is_string($_POST['password'])
        ? $_POST['password']
        : '';

    $submittedToken = $_POST['csrf_token'] ?? '';


    // ========================================
    // 1. VALIDATE FORM AND CSRF TOKEN
    // ========================================

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {

        $error = 'Invalid email or password.';

    } elseif (
        empty($email) ||
        empty($password) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error = 'Invalid email or password.';

    } else {

        try {

            // ====================================
            // 2. FETCH USER BY EMAIL
            // ====================================

            $pdo = getPDO();

            $stmt = $pdo->prepare(
                "SELECT id, full_name, email, password_hash
                 FROM users
                 WHERE email = :email
                 LIMIT 1"
            );

            $stmt->execute([
                ':email' => $email
            ]);

            $user = $stmt->fetch();


            // ====================================
            // 3. VERIFY PASSWORD
            // ====================================

            if (
                $user &&
                password_verify($password, $user['password_hash'])
            ) {

                // =================================
                // 4. REGENERATE SESSION ID
                // =================================

                session_regenerate_id(true);


                // =================================
                // 5. STORE USER INFORMATION
                // =================================

                $_SESSION['user_id'] = $user['id'];

                $_SESSION['full_name'] = $user['full_name'];

                $_SESSION['email'] = $user['email'];


                // Remove login CSRF token.
                unset($_SESSION['csrf_token']);


                // =================================
                // 6. SUCCESS FLASH MESSAGE
                // =================================

                $_SESSION['flash_message'] = [
                    'type' => 'success',
                    'message' => 'Welcome back, ' .
                        htmlspecialchars(
                            $user['full_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) . '! You have logged in successfully.'
                ];


                // =================================
                // 7. REDIRECT TO HOMEPAGE
                // =================================

                header('Location: ../index.php');
                exit;


            } else {

                // Generic error to avoid revealing
                // whether an email is registered.

                $error = 'Invalid email or password.';

            }

        } catch (PDOException $e) {

            error_log('Login Database Error: ' . $e->getMessage());

            $error = 'Unable to process your login. Please try again later.';

        } catch (RuntimeException $e) {

            error_log('Login Connection Error: ' . $e->getMessage());

            $error = 'Unable to connect to the database. Please try again later.';

        }

    }

}


// ============================================
// INCLUDE SHARED HEADER
// ============================================

require_once __DIR__ . '/../includes/header.php';

?>


<!-- ============================================
     LOGIN PAGE
============================================ -->

<div class="row justify-content-center">

    <div class="col-md-8 col-lg-6">

        <div class="auth-card">

            <h2>Welcome Back</h2>

            <p class="text-center text-muted mb-4">
                Login to your ThreadLine Studio account.
            </p>


            <!-- ====================================
                 DISPLAY LOGIN ERROR
            ==================================== -->

            <?php if (!empty($error)): ?>

                <div class="alert alert-danger" role="alert">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

            <?php endif; ?>


            <!-- ====================================
                 LOGIN FORM
            ==================================== -->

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
                        placeholder="Enter your email"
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

                <div class="mb-4">

                    <label for="password" class="form-label">
                        Password
                    </label>

                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <div class="text-end mb-3">

                    <a
                        href="forgot_password.php"
                        class="text-decoration-none"
                    >
                        Forgot Password?
                    </a>

                </div>


                <!-- LOGIN BUTTON -->

                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >
                    Login
                </button>


                <!-- REGISTER LINK -->

                <div class="text-center mt-4">

                    <p class="mb-0">

                        Don't have an account?

                        <a
                            href="<?= htmlspecialchars(
                                $registerUrl,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            class="text-decoration-none fw-bold"
                        >
                            Register here
                        </a>

                    </p>

                </div>


            </form>

        </div>

    </div>

</div>


<?php

// ============================================
// INCLUDE SHARED FOOTER
// ============================================

require_once __DIR__ . '/../includes/footer.php';

?>