<?php
if (getenv('RENDER')) {
    require_once __DIR__ . '/../config/db.render.php';
} else {
    require_once __DIR__ . '/../config/db.php';
}
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    header("Location: ../dashboard.php");
    exit();
}

// Redirect back to registration if session is missing
if (!isset($_SESSION['temp_register'])) {
    header("Location: register.php");
    exit();
}

$temp_data = $_SESSION['temp_register'];
$error = '';
$success = '';

// Resend OTP logic
if (isset($_GET['action']) && $_GET['action'] === 'resend') {
    $new_otp = rand(100000, 999999);
    
    // Resend email via SMTP PHPMailer
    $mail_result = send_otp_email($temp_data['email'], $temp_data['name'], $new_otp);
    
    $_SESSION['temp_register']['otp'] = $new_otp;
    $_SESSION['temp_register']['otp_expiry'] = time() + 300; // Reset expiry for 5 minutes
    $_SESSION['temp_register']['mail_status'] = $mail_result['status'];
    $_SESSION['temp_register']['mail_message'] = $mail_result['message'];
    
    $temp_data = $_SESSION['temp_register']; // refresh current view data
    $success = 'A new 6-digit OTP has been sent!';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = trim($_POST['otp'] ?? '');
    
    if (empty($entered_otp)) {
        $error = 'Please enter the verification OTP code.';
    } elseif ($entered_otp != $temp_data['otp']) {
        $error = 'Invalid OTP code. Please try again.';
    } elseif (time() > $temp_data['otp_expiry']) {
        $error = 'This OTP has expired. Please request a new one.';
    } else {
        global $conn;
        
        try {
            // Escape parameters
            $email_clean = mysqli_real_escape_string($conn, $temp_data['email']);
            $name_clean = mysqli_real_escape_string($conn, $temp_data['name']);
            
            // Double check if email was registered in the meantime
            $check_query = "SELECT id FROM users WHERE email = '$email_clean'";
            $check_result = mysqli_query($conn, $check_query);
            
            if ($check_result && mysqli_num_rows($check_result) > 0) {
                $error = 'This email is already registered. Try logging in.';
                unset($_SESSION['temp_register']);
            } else {
                // Hash password and register user
                $hashed_password = password_hash($temp_data['password'], PASSWORD_DEFAULT);
                $hashed_password_clean = mysqli_real_escape_string($conn, $hashed_password);
                
                $insert_query = "INSERT INTO users (name, email, password, role) VALUES ('$name_clean', '$email_clean', '$hashed_password_clean', 'user')";
                
                if (mysqli_query($conn, $insert_query)) {
                    $new_id = mysqli_insert_id($conn);
                    
                    // Track creation logs
                    log_activity($new_id, 'User account registered (OTP Verified)');
                    
                    // Clear state
                    unset($_SESSION['temp_register']);
                    
                    $success = 'Account verified and created successfully! Redirecting to login page...';
                    header("Refresh: 2; URL=login.php");
                } else {
                    $error = 'Registration failed due to a database exception.';
                }
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) { // Duplicate entry error code
                $error = 'This email is already registered. Please login instead.';
                unset($_SESSION['temp_register']);
            } else {
                $error = 'Database error: ' . htmlspecialchars($e->getMessage());
            }
        } catch (Exception $e) {
            $error = 'System error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container animate-fade-in">
    <div class="card">
        <div class="auth-header">
            <h2>OTP Verification</h2>
            <p class="text-muted">Enter the 6-digit OTP code sent to your email</p>
        </div>
        
        <!-- OTP Status Notification Alert Box -->
        <?php if (isset($temp_data['mail_status']) && $temp_data['mail_status'] === 'sent'): ?>
            <div class="alert alert-success" style="margin-bottom: 1.5rem; display: flex; flex-direction: column; align-items: flex-start; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>OTP Sent Successfully</span>
                </div>
                <p style="margin: 0; font-size: 0.85rem; opacity: 0.9;">
                    A verification security code has been sent to <strong><?php echo htmlspecialchars($temp_data['email']); ?></strong>.
                </p>
            </div>
        <?php elseif (isset($temp_data['mail_status']) && $temp_data['mail_status'] === 'failed'): ?>
            <div class="alert alert-error" style="margin-bottom: 1.5rem; display: flex; flex-direction: column; align-items: flex-start; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Mail Dispatch Failed</span>
                </div>
                <p style="margin: 0; font-size: 0.85rem; opacity: 0.9;">
                    SMTP error: <?php echo htmlspecialchars($temp_data['mail_message']); ?>.
                </p>
                <div style="margin-top: 0.25rem;">
                    <span style="font-size: 0.8rem; color: var(--text-muted);">Fallback Dev Code:</span>
                    <strong style="font-size: 1.1rem; font-family: var(--font-heading); color: var(--accent); background: rgba(0,0,0,0.2); padding: 0.2rem 0.5rem; border-radius: 4px; letter-spacing: 1px; margin-left: 0.5rem;">
                        <?php echo htmlspecialchars($temp_data['otp']); ?>
                    </strong>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning" style="margin-bottom: 1.5rem; display: flex; flex-direction: column; align-items: flex-start; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                    <i class="fa-solid fa-bell"></i>
                    <span>Local Sandbox Environment</span>
                </div>
                <p style="margin: 0; font-size: 0.85rem; opacity: 0.9;">
                    Using default SMTP configuration. The simulated code generated for <strong><?php echo htmlspecialchars($temp_data['email']); ?></strong> is:
                </p>
                <strong style="font-size: 1.2rem; font-family: var(--font-heading); color: var(--accent); background: rgba(0,0,0,0.2); padding: 0.25rem 0.75rem; border-radius: 6px; letter-spacing: 2px; margin-top: 0.25rem;">
                    <?php echo htmlspecialchars($temp_data['otp']); ?>
                </strong>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>
        
        <form action="verify_otp.php" method="POST" autocomplete="off">
            <div class="form-group">
                <label for="otp" class="form-label">Verification OTP</label>
                <input type="text" id="otp" name="otp" class="form-control" placeholder="123456" required 
                       pattern="^[0-9]{6}$" maxlength="6" inputmode="numeric" autocomplete="one-time-code"
                       style="text-align: center; letter-spacing: 0.5rem; font-size: 1.5rem; font-weight: 700; font-family: var(--font-heading);">
                <small style="display: block; margin-top: 0.25rem; font-size: 0.8rem; color: var(--text-muted); text-align: center;">
                    Enter the 6 digit code. Code expires in 5 minutes.
                </small>
            </div>
            
            <button type="submit" class="btn btn-primary w-full" style="width: 100%; margin-top: 1rem;">
                <i class="fa-solid fa-key"></i> Verify & Register
            </button>
        </form>
        
        <div class="auth-footer" style="display: flex; justify-content: space-between; margin-top: 1.5rem;">
            <a href="verify_otp.php?action=resend"><i class="fa-solid fa-rotate-right"></i> Resend OTP</a>
            <a href="register.php"><i class="fa-solid fa-arrow-left"></i> Back to Register</a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
