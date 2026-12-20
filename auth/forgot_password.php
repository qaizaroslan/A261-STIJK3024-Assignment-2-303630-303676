<?php

/**
 * ============================================
 * ThreadLine Studio
 * Forgot Password
 * ============================================
 */

declare(strict_types=1);


// ============================================
// 1. START SESSION
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ============================================
// 2. DATABASE CONNECTION
// ============================================

require_once __DIR__ . '/../config/db.php';


// ============================================
// 3. INITIALISE VARIABLES
// ============================================

$email = '';
$confirmation = false;


// ============================================
// 4. CREATE CSRF TOKEN
// ============================================

if (
    empty($_SESSION['forgot_password_csrf']) ||
    !is_string($_SESSION['forgot_password_csrf'])
) {
    $_SESSION['forgot_password_csrf'] = bin2hex(
        random_bytes(32)
    );
}


// ============================================
// 5. GET APPLICATION BASE URL
// ============================================

function getThreadLineBaseUrl(): string
{
    // Prefer an explicitly configured application URL.
    // Example: http://localhost/ThreadLineStudio
    // Production: https://yourdomain.com

    $configuredUrl = getenv('APP_URL');

    if (
        is_string($configuredUrl) &&
        filter_var($configuredUrl, FILTER_VALIDATE_URL) &&
        in_array(
            parse_url($configuredUrl, PHP_URL_SCHEME),
            ['http', 'https'],
            true
        )
    ) {
        return rtrim($configuredUrl, '/');
    }

    // Fallback for local development.
    $https = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    $scheme = $https ? 'https' : 'http';

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Reject unexpected characters in the host.
    if (
        !preg_match(
            '/\A[a-zA-Z0-9.-]+(?::[0-9]{1,5})?\z/',
            $host
        )
    ) {
        $host = 'localhost';
    }

    // Determine project folder from /auth/forgot_password.php.
    $scriptPath = str_replace(
        '\\',
        '/',
        $_SERVER['SCRIPT_NAME'] ?? '/'
    );

    $directory = rtrim(dirname($scriptPath), '/');

    if (basename($directory) === 'auth') {
        $directory = dirname($directory);
    }

    $basePath = rtrim($directory, '/');

    if ($basePath === '.' || $basePath === '/') {
        $basePath = '';
    }

    return $scheme . '://' . $host . $basePath;
}


// ============================================
// 6. PROCESS FORGOT PASSWORD FORM
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = isset($_POST['email']) && is_string($_POST['email'])
        ? trim($_POST['email'])
        : '';

    $submittedCsrf = $_POST['csrf_token'] ?? '';

    $validCsrf = (
        is_string($submittedCsrf) &&
        hash_equals(
            $_SESSION['forgot_password_csrf'],
            $submittedCsrf
        )
    );


    // Always show the same confirmation after submission.
    // Do not reveal whether the email exists.

    $confirmation = true;


    if (
        $validCsrf &&
        !empty($email) &&
        strlen($email) <= 150 &&
        filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        try {

            $pdo = getPDO();


            // ====================================
            // 7. FIND USER BY EMAIL
            // ====================================

            $stmt = $pdo->prepare(
                "SELECT id, full_name, email
                 FROM users
                 WHERE email = :email
                 LIMIT 1"
            );

            $stmt->execute([
                ':email' => $email
            ]);

            $user = $stmt->fetch();


            // ====================================
            // 8. GENERATE PASSWORD RESET TOKEN
            // ====================================

            if ($user) {

                // Generate a secure random token.
                $token = bin2hex(random_bytes(32));

                // Store only the SHA-256 hash in database.
                $tokenHash = hash('sha256', $token);


                // =================================
                // 9. STORE RESET TOKEN IN DATABASE
                // =================================

                $pdo->beginTransaction();

                try {

                    // Invalidate previous unused tokens
                    // belonging to this user.

                    $invalidateOld = $pdo->prepare(
                        "UPDATE password_resets
                         SET used_at = NOW()
                         WHERE user_id = :user_id
                         AND used_at IS NULL"
                    );

                    $invalidateOld->execute([
                        ':user_id' => $user['id']
                    ]);


                    // Insert new reset token.
                    // The token expires after 45 minutes.

                    $insertToken = $pdo->prepare(
                        "INSERT INTO password_resets
                        (user_id, token_hash, expires_at)
                        VALUES
                        (
                            :user_id,
                            :token_hash,
                            DATE_ADD(NOW(), INTERVAL 45 MINUTE)
                        )"
                    );

                    $insertToken->execute([
                        ':user_id' => $user['id'],
                        ':token_hash' => $tokenHash
                    ]);


                    $pdo->commit();

                } catch (Throwable $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    throw $e;

                }


                // =================================
                // 10. CREATE PASSWORD RESET LINK
                // =================================

                $baseUrl = getThreadLineBaseUrl();

                $resetUrl = $baseUrl .
                    '/auth/reset_password.php?token=' .
                    urlencode($token);


                // =================================
                // 11. SEND RESET EMAIL
                // =================================

                $to = $user['email'];

                $subject = 'ThreadLine Studio - Password Reset';

                $fromEmail = getenv('MAIL_FROM')
                    ?: 'no-reply@threadline.local';

                // Ensure sender email is valid.
                if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                    $fromEmail = 'no-reply@threadline.local';
                }

                $headers = [];

                $headers[] = 'From: ThreadLine Studio <' . $fromEmail . '>';

                $headers[] = 'MIME-Version: 1.0';

                $headers[] = 'Content-Type: text/plain; charset=UTF-8';


                $message = "Hello " . $user['full_name'] . ",\n\n";

                $message .= "We received a request to reset your ThreadLine Studio account password.\n\n";

                $message .= "Click the link below to reset your password:\n\n";

                $message .= $resetUrl . "\n\n";

                $message .= "This password reset link expires in 45 minutes.\n\n";

                $message .= "If you did not request a password reset, you can safely ignore this email.\n\n";

                $message .= "ThreadLine Studio Team";


                // PHP mail() requires a working mail transfer agent.
                // XAMPP/localhost usually does not send email automatically.
                // Configure PHP sendmail/SMTP or a local mail catcher for testing.
                // Set APP_ENV=development to log the reset link to the PHP
                // error log when mail() fails. Never enable this in production.

                $mailSent = @mail(
                    $to,
                    $subject,
                    $message,
                    implode("\r\n", $headers)
                );


                if (!$mailSent) {

                    error_log(
                        'ThreadLine Studio: Password reset email could not be sent.'
                    );

                    // Development-only fallback for localhost testing.
                    if (getenv('APP_ENV') === 'development') {

                        error_log(
                            'Development password reset link: ' . $resetUrl
                        );

                    }
                }

            }

        } catch (Throwable $e) {

            // Keep account information and reset details private.
            error_log(
                'ThreadLine Studio Forgot Password Error: ' .
                $e->getMessage()
            );

        }

    }

}


// ============================================
// 12. INCLUDE SHARED HEADER
// ============================================

require_once __DIR__ . '/../includes/header.php';

?>


<!-- ============================================
     FORGOT PASSWORD PAGE
============================================ -->

<div class="row justify-content-center">

    <div class="col-md-8 col-lg-6">

        <div class="auth-card">

            <h2>Forgot Password?</h2>

            <p class="text-center text-muted mb-4">

                Enter your registered email address.
                We will send you a password reset link if
                an account exists.

            </p>


            <!-- ====================================
                 GENERIC CONFIRMATION MESSAGE
            ==================================== -->

            <?php if ($confirmation): ?>

                <div class="alert alert-info" role="alert">

                    If an account with that email address exists,
                    a password reset link will be sent shortly.
                    Please check your inbox.

                </div>

            <?php endif; ?>


            <!-- ====================================
                 FORGOT PASSWORD FORM
            ==================================== -->

            <form method="POST" action="">

                <!-- CSRF TOKEN -->

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['forgot_password_csrf'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >


                <!-- EMAIL ADDRESS -->

                <div class="mb-4">

                    <label for="email" class="form-label">
                        Email Address
                    </label>

                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        placeholder="Enter your registered email"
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


                <!-- SUBMIT BUTTON -->

                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >
                    Send Reset Link
                </button>


                <!-- BACK TO LOGIN -->

                <div class="text-center mt-4">

                    <a
                        href="login.php"
                        class="text-decoration-none fw-bold"
                    >
                        Back to Login
                    </a>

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