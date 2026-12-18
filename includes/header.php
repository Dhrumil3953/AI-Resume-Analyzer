<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';
$user_role = $is_logged_in ? $_SESSION['user_role'] : 'user';

// Determine the base path so that headers can resolve paths correctly from subfolders (e.g. auth/login.php)
$current_uri = $_SERVER['REQUEST_URI'];
$is_nested = (strpos($current_uri, '/auth/') !== false);
$prefix = $is_nested ? '../' : './';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Resume Analyzer - Next-Gen ATS Smart Platform</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Theme CSS -->
    <link rel="stylesheet" href="<?php echo $prefix; ?>assets/css/style.css">
    <!-- Favicon Logo -->
    <link rel="icon" type="image/svg+xml" href="<?php echo $prefix; ?>assets/images/favicon.svg">
</head>
<body>
    <header class="navbar">
        <div class="nav-container">
            <a href="<?php echo $prefix; ?>index.php" class="logo animate-fade-in">
                <i class="fa-solid fa-brain-circuit logo-icon"></i>
                <span class="logo-text">Resume<span class="gradient-text font-bold">Analyzer</span></span>
            </a>
            
            <nav class="nav-links">
                <?php if ($is_logged_in): ?>
                    <a href="<?php echo $prefix; ?>dashboard.php" class="nav-link"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                    <a href="<?php echo $prefix; ?>upload.php" class="nav-link"><i class="fa-solid fa-cloud-arrow-up"></i> Analyze Resume</a>
                    <a href="<?php echo $prefix; ?>job_description.php" class="nav-link"><i class="fa-solid fa-briefcase"></i> Job Descriptions</a>
                    <a href="<?php echo $prefix; ?>templates.php" class="nav-link"><i class="fa-solid fa-file-lines"></i> Resume Templates</a>
                    <div class="user-menu">
                        <span class="username-tag">
                            <i class="fa-solid fa-circle-user text-primary"></i> 
                            <?php echo htmlspecialchars($user_name); ?> 
                            <?php if ($user_role === 'admin'): ?>
                                <span class="badge badge-admin">Admin</span>
                            <?php endif; ?>
                        </span>
                        <a href="<?php echo $prefix; ?>auth/logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                    </div>
                <?php else: ?>
                    <a href="<?php echo $prefix; ?>index.php" class="nav-link">Home</a>
                    <a href="<?php echo $prefix; ?>auth/login.php" class="btn btn-outline btn-sm">Login</a>
                    <a href="<?php echo $prefix; ?>auth/register.php" class="btn btn-primary btn-sm">Register</a>
                <?php endif; ?>
            </nav>
            
            <button class="mobile-menu-toggle" id="mobileMenuBtn">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
        
        <!-- Mobile Dropdown Navigation -->
        <div class="mobile-nav" id="mobileNavMenu">
            <?php if ($is_logged_in): ?>
                <a href="<?php echo $prefix; ?>dashboard.php" class="mobile-link"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="<?php echo $prefix; ?>upload.php" class="mobile-link"><i class="fa-solid fa-cloud-arrow-up"></i> Analyze Resume</a>
                <a href="<?php echo $prefix; ?>job_description.php" class="mobile-link"><i class="fa-solid fa-briefcase"></i> Job Descriptions</a>
                <a href="<?php echo $prefix; ?>templates.php" class="mobile-link"><i class="fa-solid fa-file-lines"></i> Resume Templates</a>
                <div class="mobile-divider"></div>
                <div class="mobile-user-info">
                    <span>Logged in as <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
                </div>
                <a href="<?php echo $prefix; ?>auth/logout.php" class="mobile-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            <?php else: ?>
                <a href="<?php echo $prefix; ?>index.php" class="mobile-link">Home</a>
                <a href="<?php echo $prefix; ?>auth/login.php" class="mobile-link">Login</a>
                <a href="<?php echo $prefix; ?>auth/register.php" class="mobile-link">Register</a>
            <?php endif; ?>
        </div>
    </header>
    <main class="main-wrapper">
