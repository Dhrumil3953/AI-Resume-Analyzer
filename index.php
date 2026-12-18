<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="hero animate-fade-in">
    <h1 class="hero-title">Optimize Your Resume For <span class="gradient-text font-bold">ATS Algorithms</span></h1>
    <p class="hero-subtitle">Upload your CV and match it against corporate job posts in seconds. Extract skill gaps and receive high-impact recommendations to secure more interview calls.</p>
    
    <div class="hero-actions">
        <?php if (is_logged_in()): ?>
            <a href="dashboard.php" class="btn btn-primary btn-lg"><i class="fa-solid fa-gauge-high"></i> Go to Dashboard</a>
            <a href="upload.php" class="btn btn-outline btn-lg"><i class="fa-solid fa-file-invoice"></i> Analyze Resume</a>
        <?php else: ?>
            <a href="auth/register.php" class="btn btn-primary btn-lg"><i class="fa-solid fa-rocket"></i> Get Started Free</a>
            <a href="auth/login.php" class="btn btn-secondary btn-lg"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
        <?php endif; ?>
    </div>
</div>

<div class="features-grid">
    <div class="card feature-card animate-fade-in animation-delay-100">
        <div class="feature-icon">
            <i class="fa-solid fa-magnifying-glass-chart"></i>
        </div>
        <h3 class="feature-title">Smart Auditing</h3>
        <p class="feature-desc">Analyzes word count, section headers, bullet structure, and contact information presence to ensure clean scanning by recruiter parsing software.</p>
    </div>
    
    <div class="card feature-card animate-fade-in animation-delay-200">
        <div class="feature-icon">
            <i class="fa-solid fa-tags"></i>
        </div>
        <h3 class="feature-title">Skill Alignment</h3>
        <p class="feature-desc">Compares keywords present in your resume against targeted job descriptions, listing exactly which core skills you are missing from the posting.</p>
    </div>
    
    <div class="card feature-card animate-fade-in animation-delay-300">
        <div class="feature-icon">
            <i class="fa-solid fa-lightbulb"></i>
        </div>
        <h3 class="feature-title">Actionable Tips</h3>
        <p class="feature-desc">Receives rule-based, specific, and actionable resume optimization suggestions (incorporating impact action verbs, quantification metrics, formatting, etc.).</p>
    </div>
</div>

<div class="card" style="margin-top: 5rem; padding: 3rem; text-align: center; background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.15), transparent 60%), rgba(15, 23, 42, 0.45);">
    <h2 style="font-size: 2.25rem; font-family: var(--font-heading); margin-bottom: 1rem;">Why ATS Optimization Matters?</h2>
    <p style="color: var(--text-muted); max-width: 700px; margin: 0 auto 2rem auto; font-size: 1.05rem;">
        Over 95% of Fortune 500 companies use Applicant Tracking Systems (ATS) to filter resumes before a human recruiter ever sees them. Resumes that lack matching keywords or possess invalid layouts are automatically filtered out. CVInsight aligns your profile with target positions so you pass the filter.
    </p>
    <div style="display: flex; justify-content: center; gap: 3rem; flex-wrap: wrap; margin-top: 2rem;">
        <div>
            <div style="font-size: 2.5rem; font-weight: 800; color: var(--primary-light); font-family: var(--font-heading);">75%</div>
            <div style="font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; margin-top: 0.25rem;">Resumes screen-rejected</div>
        </div>
        <div style="border-left: 1px solid var(--border); height: 50px; display: inline-block;"></div>
        <div>
            <div style="font-size: 2.5rem; font-weight: 800; color: var(--success); font-family: var(--font-heading);">3x</div>
            <div style="font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; margin-top: 0.25rem;">Higher interview rate</div>
        </div>
        <div style="border-left: 1px solid var(--border); height: 50px; display: inline-block;"></div>
        <div>
            <div style="font-size: 2.5rem; font-weight: 800; color: var(--accent); font-family: var(--font-heading);">100%</div>
            <div style="font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; margin-top: 0.25rem;">Private and automated</div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
