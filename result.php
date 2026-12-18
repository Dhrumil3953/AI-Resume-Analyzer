<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

global $conn;
$user_id = intval($_SESSION['user_id']);
$result_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($result_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

// Fetch analysis results details along with resume and job description (with user ownership constraint)
$query = "
    SELECT ar.*, r.file_name, r.uploaded_at, jd.title as jd_title, jd.description as jd_text
    FROM analysis_results ar
    JOIN resumes r ON ar.resume_id = r.id
    LEFT JOIN job_descriptions jd ON ar.job_description_id = jd.id
    WHERE ar.id = $result_id AND r.user_id = $user_id
";
$res_query = mysqli_query($conn, $query);
$result = mysqli_fetch_assoc($res_query);

if (!$result) {
    // Report does not exist or user doesn't own it
    header("Location: dashboard.php");
    exit();
}

// Reconstruct skills lists
$matched_skills = !empty($result['matched_skills']) ? explode(',', $result['matched_skills']) : [];
$missing_skills = !empty($result['missing_skills']) ? explode(',', $result['missing_skills']) : [];

// Fetch recommended courses for missing skills (or general skills if general scan)
$recommended_courses = [];
if (!empty($missing_skills)) {
    $escaped_skills = array_map(function($sk) use ($conn) {
        return "'" . mysqli_real_escape_string($conn, trim($sk)) . "'";
    }, $missing_skills);
    $skills_list = implode(',', $escaped_skills);
    
    $course_query = "SELECT * FROM courses WHERE skill_name IN ($skills_list) AND is_active = 1 LIMIT 6";
    $course_res = mysqli_query($conn, $course_query);
    if ($course_res) {
        while ($row = mysqli_fetch_assoc($course_res)) {
            $recommended_courses[] = $row;
        }
    }
}

// Fallback: If no courses found for missing skills, show general career helper courses
if (count($recommended_courses) === 0) {
    $general_skills = ['Git', 'MySQL', 'JavaScript', 'Communication', 'Problem Solving'];
    $escaped_skills = array_map(function($sk) use ($conn) {
        return "'" . mysqli_real_escape_string($conn, $sk) . "'";
    }, $general_skills);
    $skills_list = implode(',', $escaped_skills);
    
    $course_query = "SELECT * FROM courses WHERE skill_name IN ($skills_list) AND is_active = 1 LIMIT 4";
    $course_res = mysqli_query($conn, $course_query);
    if ($course_res) {
        while ($row = mysqli_fetch_assoc($course_res)) {
            $recommended_courses[] = $row;
        }
    }
}

// Reconstruct suggestions array
$suggestions_data = json_decode($result['suggestions'], true) ?: [];
$improvements = [];
$removals = [];

if (is_array($suggestions_data) && (isset($suggestions_data['improvements']) || isset($suggestions_data['removals']))) {
    $improvements = $suggestions_data['improvements'] ?? [];
    $removals = $suggestions_data['removals'] ?? [];
} else {
    // Backward compatibility fallback for simple flat arrays
    $improvements = is_array($suggestions_data) ? $suggestions_data : [];
}

// Re-run general properties verification for the dashboard audit pills
$resume_id_clean = intval($result['resume_id']);
$text_query = "SELECT extracted_text FROM resumes WHERE id = $resume_id_clean";
$text_res = mysqli_query($conn, $text_query);
$resume_text = '';
if ($text_res && mysqli_num_rows($text_res) > 0) {
    $row_text = mysqli_fetch_assoc($text_res);
    $resume_text = $row_text['extracted_text'];
}

// Perform client parsing checks for dynamic tags display
$has_email = (bool)preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $resume_text);
$has_phone = (bool)preg_match('/(?:\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', $resume_text);
$has_linkedin = (bool)preg_match('/linkedin\.com/i', $resume_text);
$has_github = (bool)preg_match('/github\.com/i', $resume_text);
$has_metrics = (bool)preg_match('/(\d+%\s*|\$\d+|\d+\s*years|\d+\s*(?:percent|\+))/i', $resume_text);

require_once __DIR__ . '/includes/header.php';
?>

<div class="result-header animate-fade-in">
    <div>
        <a href="dashboard.php" class="text-muted" style="font-size: 0.9rem; display: inline-flex; align-items: center; gap: 0.35rem; margin-bottom: 0.5rem;">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
        <h1>Audit Report: <span class="gradient-text font-bold"><?php echo htmlspecialchars($result['file_name']); ?></span></h1>
        <p class="result-meta-info">
            Analyzed: <?php echo date('M d, Y - h:i A', strtotime($result['analyzed_at'])); ?> 
            <?php if (!empty($result['jd_title'])): ?>
                &bull; Job Target: <strong><?php echo htmlspecialchars($result['jd_title']); ?></strong>
            <?php endif; ?>
        </p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="fa-solid fa-print"></i> Print Audit
        </button>
        <a href="upload.php" class="btn btn-primary">
            <i class="fa-solid fa-rotate"></i> Re-analyse
        </a>
    </div>
</div>

<div class="result-grid-top animate-fade-in animation-delay-100">
    <!-- Circle score card -->
    <div class="card score-card">
        <div class="circular-gauge" id="circularGauge" data-score="<?php echo $result['match_score']; ?>">
            <div class="gauge-text">
                <span class="gauge-number"><?php echo $result['match_score']; ?></span>
                <span class="gauge-pct">%</span>
                <span class="gauge-label">ATS Score</span>
            </div>
        </div>
        
        <h4 style="margin-bottom: 0.5rem;">Overall Evaluation</h4>
        <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 1.25rem;">
            <?php 
            if ($result['match_score'] >= 80) {
                echo 'Excellent matches! Your CV is robustly tailored for this position.';
            } elseif ($result['match_score'] >= 65) {
                echo 'Strong match profile. A few tweaks to missing keywords will maximize success rates.';
            } elseif ($result['match_score'] >= 50) {
                echo 'Average compatibility. Recommended to insert more targeted domain skills.';
            } else {
                echo 'Low scan compliance. Add core keyword indicators and missing section details.';
            }
            ?>
        </p>
        
        <!-- Checklist pills -->
        <div class="metrics-pill-list">
            <div class="metric-pill">
                <i class="<?php echo $has_email ? 'fa-solid fa-circle-check text-success' : 'fa-solid fa-circle-xmark text-danger'; ?>"></i>
                <span>Email Address</span>
            </div>
            <div class="metric-pill">
                <i class="<?php echo $has_phone ? 'fa-solid fa-circle-check text-success' : 'fa-solid fa-circle-xmark text-danger'; ?>"></i>
                <span>Phone Number</span>
            </div>
            <div class="metric-pill">
                <i class="<?php echo $has_linkedin ? 'fa-solid fa-circle-check text-success' : 'fa-solid fa-circle-xmark text-danger'; ?>"></i>
                <span>LinkedIn Link</span>
            </div>
            <div class="metric-pill">
                <i class="<?php echo $has_github ? 'fa-solid fa-circle-check text-success' : 'fa-solid fa-circle-xmark text-danger'; ?>"></i>
                <span>GitHub Link</span>
            </div>
        </div>
    </div>
    
    <!-- Skills Breakdown Card -->
    <div class="card">
        <h3 class="card-title" style="margin-bottom: 1rem;"><i class="fa-solid fa-tags text-primary"></i> Keyword & Skill Alignment</h3>
        
        <?php if (!empty($result['jd_title'])): ?>
            <p class="text-muted" style="font-size: 0.9rem; margin-bottom: 1.5rem;">
                Comparing resume content keywords against requirement skills listed for <strong><?php echo htmlspecialchars($result['jd_title']); ?></strong>.
            </p>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <!-- Matched -->
                <div>
                    <h4 style="margin-bottom: 0.75rem;"><span class="text-success"><i class="fa-regular fa-circle-check"></i> Matched Keywords</span> (<?php echo count($matched_skills); ?>)</h4>
                    <?php if (count($matched_skills) > 0): ?>
                        <div class="skill-box-container">
                            <?php foreach ($matched_skills as $skill): ?>
                                <span class="skill-tag matched"><i class="fa-solid fa-check"></i> <?php echo htmlspecialchars($skill); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted" style="font-size: 0.85rem; font-style: italic;">No matching skills detected.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Missing -->
                <div>
                    <h4 style="margin-bottom: 0.75rem;"><span class="text-warning"><i class="fa-regular fa-circle-xmark"></i> Missing Keywords</span> (<?php echo count($missing_skills); ?>)</h4>
                    <?php if (count($missing_skills) > 0): ?>
                        <div class="skill-box-container">
                            <?php foreach ($missing_skills as $skill): ?>
                                <span class="skill-tag missing"><i class="fa-solid fa-plus"></i> <?php echo htmlspecialchars($skill); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-success" style="font-size: 0.85rem; font-style: italic; font-weight: 500;">Matches 100% of skills from JD!</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- General profile view when no JD was matched -->
            <p class="text-muted" style="font-size: 0.95rem; margin-bottom: 1.5rem;">
                Audit executed without a target job profile. Below are all the master technologies/skills scanned inside your CV:
            </p>
            
            <?php
            $stmt_all_skills_query = "
                SELECT sm.skill_name 
                FROM resume_skills rs 
                JOIN skills_master sm ON rs.skill_id = sm.id 
                WHERE rs.resume_id = $resume_id_clean
            ";
            $stmt_all_skills = mysqli_query($conn, $stmt_all_skills_query);
            $all_skills_found = [];
            if ($stmt_all_skills) {
                while ($row_sk = mysqli_fetch_assoc($stmt_all_skills)) {
                    $all_skills_found[] = $row_sk['skill_name'];
                }
            }
            ?>
            
            <?php if (count($all_skills_found) > 0): ?>
                <div class="skill-box-container">
                    <?php foreach ($all_skills_found as $skill): ?>
                        <span class="skill-tag normal"><?php echo htmlspecialchars($skill); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted" style="font-style: italic;">We couldn't detect any predefined framework or programming skills in your document. Try listing standard technologies (e.g. PHP, JavaScript, SQL).</p>
            <?php endif; ?>
        <?php endif; ?>
        
        <div style="border-top: 1px solid var(--border); margin-top: 2rem; padding-top: 1.25rem;">
            <div style="display: flex; gap: 2rem;">
                <div>
                    <span class="text-muted" style="font-size: 0.8rem; text-transform: uppercase;">Total Word Count</span>
                    <div style="font-size: 1.35rem; font-weight: 700; font-family: var(--font-heading);"><?php echo $result['word_count']; ?> <span style="font-size: 0.85rem; font-weight: normal; color: var(--text-muted);">words</span></div>
                </div>
                <div>
                    <span class="text-muted" style="font-size: 0.8rem; text-transform: uppercase;">Measurable Achievements</span>
                    <div style="font-size: 1.35rem; font-weight: 700; font-family: var(--font-heading); color: <?php echo $has_metrics ? 'var(--success)' : 'var(--text-muted)'; ?>">
                        <?php echo $has_metrics ? 'Detected' : 'None Found'; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recommendations section: Improvements vs Removals grid -->
<div class="suggestion-grid-container animate-fade-in animation-delay-200">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1.5rem;" class="checklist-grid">
        
        <!-- Improvements (What to Add/Align) -->
        <div class="card">
            <h3 class="card-title" style="color: var(--success); margin-bottom: 1.25rem;">
                <i class="fa-solid fa-circle-arrow-up text-success"></i> What to Improve / Add
            </h3>
            <?php if (count($improvements) > 0): ?>
                <div class="suggestion-list">
                    <?php foreach ($improvements as $sug): ?>
                        <div class="suggestion-item warning-border">
                            <i class="fa-solid fa-plus text-warning" style="margin-top: 0.25rem; font-size: 0.85rem;"></i>
                            <div class="suggestion-text"><?php echo htmlspecialchars($sug); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem 1rem;">
                    <i class="fa-regular fa-face-smile text-success" style="font-size: 2.5rem; margin-bottom: 0.75rem; display: block;"></i>
                    <p class="text-muted" style="font-size: 0.9rem;">Excellent! No missing key elements detected to improve.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Removals (What is Redundant/Extra to Clean Up) -->
        <div class="card">
            <h3 class="card-title" style="color: var(--danger); margin-bottom: 1.25rem;">
                <i class="fa-solid fa-trash-can text-danger"></i> Redundant Elements to Remove
            </h3>
            <?php if (count($removals) > 0): ?>
                <div class="suggestion-list">
                    <?php foreach ($removals as $sug): ?>
                        <div class="suggestion-item danger-border">
                            <i class="fa-solid fa-xmark text-danger" style="margin-top: 0.25rem; font-size: 0.85rem;"></i>
                            <div class="suggestion-text"><?php echo htmlspecialchars($sug); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem 1rem;">
                    <i class="fa-solid fa-shield-halved text-success" style="font-size: 2.5rem; margin-bottom: 0.75rem; display: block;"></i>
                    <p class="text-muted" style="font-size: 0.9rem;">Clean layout! No obsolete or redundant details found to remove.</p>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<?php if (count($recommended_courses) > 0): ?>
    <!-- Course Recommendations Section -->
    <div class="card animate-fade-in" style="margin-top: 1.5rem;">
        <h3 class="card-title" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-graduation-cap text-primary"></i> Recommended Learning Paths
        </h3>
        <p class="text-muted" style="font-size: 0.9rem; margin-bottom: 1.5rem;">
            Add weight to your application score by mastering these top rated courses mapped to your target career path and missing skills:
        </p>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem;">
            <?php foreach ($recommended_courses as $course): ?>
                <?php
                // Badge color classes
                $diff = $course['difficulty'];
                $diff_class = 'badge-user'; // default
                if ($diff === 'Intermediate') {
                    $diff_class = 'badge-admin';
                } elseif ($diff === 'Advanced') {
                    $diff_class = 'badge-danger';
                }
                ?>
                <div class="course-card">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <span class="badge <?php echo $diff_class; ?>" style="font-size: 0.75rem;"><?php echo htmlspecialchars($diff); ?></span>
                            <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 500; text-transform: uppercase;">
                                <?php echo htmlspecialchars($course['provider']); ?>
                            </span>
                        </div>
                        <h4 style="margin-bottom: 0.5rem; font-family: var(--font-heading); line-height: 1.35;"><?php echo htmlspecialchars($course['course_name']); ?></h4>
                        <p class="text-muted" style="font-size: 0.8rem; margin-bottom: 1.25rem;">
                            Target Competency: <span class="skill-tag matched" style="font-size: 0.75rem; padding: 0.15rem 0.4rem;"><?php echo htmlspecialchars($course['skill_name']); ?></span>
                        </p>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: auto;">
                        <span style="font-size: 0.85rem; font-weight: 600; color: <?php echo $course['is_free'] ? 'var(--success)' : 'var(--text-muted)'; ?>">
                            <?php echo $course['is_free'] ? 'Free Access' : 'Paid Course'; ?>
                        </span>
                        <a href="<?php echo htmlspecialchars($course['course_url']); ?>" target="_blank" class="btn btn-outline btn-sm" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                            Learn <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<style>
/* CSS styles for Courses Card and Custom Badges */
.badge {
    display: inline-block;
    padding: 0.25rem 0.6rem;
    font-weight: 500;
    border-radius: 4px;
    line-height: 1;
}
.badge-user {
    background: rgba(59, 130, 246, 0.15);
    color: #3b82f6;
    border: 1px solid rgba(59, 130, 246, 0.3);
}
.badge-admin {
    background: rgba(168, 85, 247, 0.15);
    color: #a855f7;
    border: 1px solid rgba(168, 85, 247, 0.3);
}
.badge-danger {
    background: rgba(239, 68, 68, 0.15);
    color: #ef4444;
    border: 1px solid rgba(239, 68, 68, 0.3);
}
.course-card {
    border: 1px solid var(--border);
    padding: 1.25rem;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.02);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}
.course-card:hover {
    transform: translateY(-4px);
    border-color: var(--primary) !important;
    background: rgba(255, 255, 255, 0.05) !important;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
}

/* CSS media query for checklist responsive layout */
@media (max-width: 768px) {
    .checklist-grid {
        grid-template-columns: 1fr !important;
    }
}
</style>

<style>
/* CSS Printing Override Stylesheet */
@media print {
    body {
        background: white !important;
        color: black !important;
    }
    .navbar, footer, .btn, .result-header a {
        display: none !important;
    }
    .main-wrapper {
        padding: 0 !important;
    }
    .card {
        background: white !important;
        color: black !important;
        border: 1px solid #ccc !important;
        box-shadow: none !important;
        backdrop-filter: none !important;
        page-break-inside: avoid;
        margin-bottom: 20px !important;
    }
    .circular-gauge::before {
        background: white !important;
    }
    h1, h2, h3, h4, .logo-text, .gradient-text {
        color: black !important;
        background: none !important;
        -webkit-text-fill-color: initial !important;
    }
    .skill-tag {
        border: 1px solid #777 !important;
        color: black !important;
        background: #f0f0f0 !important;
    }
    .suggestion-item {
        background: #fafafa !important;
        color: black !important;
        border-left: 4px solid #444 !important;
    }
}
</style>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
