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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS));
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all details.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $password)) {
        $error = 'Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, one number, and one special character.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        global $conn;
        // Escape inputs
        $email_clean = mysqli_real_escape_string($conn, $email);
        $name_clean = mysqli_real_escape_string($conn, $name);
        
        // Check if email already exists
        $check_query = "SELECT id FROM users WHERE email = '$email_clean'";
        $check_result = mysqli_query($conn, $check_query);
        
        if ($check_result && mysqli_num_rows($check_result) > 0) {
            $error = 'Email is already registered. Try logging in.';
        } else {
            // Generate 6-digit OTP
            $otp = rand(100000, 999999);
            
            // Send email via SMTP PHPMailer
            $mail_result = send_otp_email($email, $name, $otp);
            
            // Store registration info in temp session variable
            $_SESSION['temp_register'] = [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'otp' => $otp,
                'otp_expiry' => time() + 300, // Valid for 5 minutes
                'mail_status' => $mail_result['status'],
                'mail_message' => $mail_result['message']
            ];
            
            $success = 'Verification OTP generated! Redirecting to OTP verification...';
            header("Refresh: 1.5; URL=verify_otp.php");
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container animate-fade-in">
    <div class="card">
        <div class="auth-header">
            <h2>Get Started</h2>
            <p class="text-muted">Create a free auditing account today</p>
        </div>
        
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
        
        <form action="register.php" method="POST" autocomplete="off">
            <div class="form-group">
                <label for="name" class="form-label">Full Name</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="John Doe" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="john@domain.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required
                       pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$"
                       title="Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, one number, and one special character.">
                <small style="display: block; margin-top: 0.25rem; font-size: 0.8rem; color: var(--text-muted);">
                    Must be at least 8 characters with 1 uppercase, 1 lowercase, 1 number, and 1 special character.
                </small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password" class="form-label">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn btn-primary w-full" style="width: 100%; margin-top: 1rem;">
                <i class="fa-solid fa-user-plus"></i> Join Platform
            </button>
        </form>
        
        <div class="auth-footer">
            <p>Already registered? <a href="login.php">Login here</a></p>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
