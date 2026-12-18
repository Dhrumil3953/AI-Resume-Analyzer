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
    // Sanitize input
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all details.';
    } else {
        global $conn;
        // Escape inputs to prevent SQL Injection
        $email_clean = mysqli_real_escape_string($conn, $email);
        
        $query = "SELECT id, name, email, password, role FROM users WHERE email = '$email_clean'";
        $result = mysqli_query($conn, $query);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            
            // Verify password using native verify function
            if (password_verify($password, $user['password'])) {
                // Initialize session parameters
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                
                // Track logging details
                log_activity($user['id'], 'User logged in');
                
                header("Location: ../dashboard.php");
                exit();
            } else {
                $error = 'Invalid email or password combination.';
            }
        } else {
            $error = 'Invalid email or password combination.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container animate-fade-in">
    <div class="card">
        <div class="auth-header">
            <h2>Welcome Back</h2>
            <p class="text-muted">Sign in to resume analysis engine</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>
        
        <form action="login.php" method="POST" autocomplete="off">
            <div class="form-group">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="name@domain.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn btn-primary w-full" style="width: 100%; margin-top: 1rem;">
                <i class="fa-solid fa-right-to-bracket"></i> Authenticate
            </button>
        </form>
        
        <div class="auth-footer">
            <p>New to CVInsight? <a href="register.php">Create Account</a></p>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
