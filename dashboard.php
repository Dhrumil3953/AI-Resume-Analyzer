<?php
// Prevent browser and proxy caching to ensure viewport updates immediately upon deletion.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once __DIR__ . '/includes/functions.php';
require_login();

global $conn;
$user_id = intval($_SESSION['user_id']);
$success_msg = '';

// Delete record action
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Retrieve resume details to ensure ownership and remove physical file
    $check_query = "
        SELECT r.id as resume_id, r.file_path 
        FROM analysis_results ar 
        JOIN resumes r ON ar.resume_id = r.id 
        WHERE ar.id = $delete_id AND r.user_id = $user_id
    ";
    
    $check_res = mysqli_query($conn, $check_query);
    $record = mysqli_fetch_assoc($check_res);
    
    if ($record) {
        // Remove physical file from uploads folder
        if (!empty($record['file_path']) && file_exists($record['file_path'])) {
            @unlink($record['file_path']);
        }
        
        $resume_id = intval($record['resume_id']);
        
        // 1. Delete dependent skills mapping first (bypasses DB cascade issue)
        $delete_skills = "DELETE FROM resume_skills WHERE resume_id = $resume_id";
        mysqli_query($conn, $delete_skills);
        
        // 2. Delete dependent analysis results mapping
        $delete_analysis = "DELETE FROM analysis_results WHERE resume_id = $resume_id";
        mysqli_query($conn, $delete_analysis);
        
        // 3. Delete base resume record
        $delete_query = "DELETE FROM resumes WHERE id = $resume_id";
        mysqli_query($conn, $delete_query);
        
        log_activity($user_id, "Deleted resume and analysis report ID: " . $delete_id);
        
        header("Location: dashboard.php?deleted=1");
        exit();
    }
}

// Fetch general dashboard statistics for current user
// 1. Total Resumes Uploaded
$resumes_query = "SELECT COUNT(*) as total FROM resumes WHERE user_id = $user_id";
$resumes_res = mysqli_query($conn, $resumes_query);
$total_resumes = 0;
if ($resumes_res) {
    $row = mysqli_fetch_assoc($resumes_res);
    $total_resumes = $row['total'];
}

// 2. Average Match Score
$score_query = "
    SELECT AVG(ar.match_score) as avg_score
    FROM analysis_results ar 
    JOIN resumes r ON ar.resume_id = r.id 
    WHERE r.user_id = $user_id
";
$score_res = mysqli_query($conn, $score_query);
$avg_score = 0;
if ($score_res) {
    $row = mysqli_fetch_assoc($score_res);
    $avg_score = $row['avg_score'] ? round($row['avg_score'], 1) : 0;
}

// 3. User Activity Logs counts
$logs_query = "SELECT COUNT(*) as total FROM activity_logs WHERE user_id = $user_id";
$logs_res = mysqli_query($conn, $logs_query);
$total_activities = 0;
if ($logs_res) {
    $row = mysqli_fetch_assoc($logs_res);
    $total_activities = $row['total'];
}

// Fetch all analysis uploads for detailed grid
$list_query = "
    SELECT ar.id as result_id, r.file_name, jd.title as jd_title, ar.match_score, ar.word_count, ar.analyzed_at 
    FROM analysis_results ar
    JOIN resumes r ON ar.resume_id = r.id
    LEFT JOIN job_descriptions jd ON ar.job_description_id = jd.id
    WHERE r.user_id = $user_id
    ORDER BY ar.analyzed_at DESC
";
$list_res = mysqli_query($conn, $list_query);
$analyses = [];
if ($list_res) {
    while ($row = mysqli_fetch_assoc($list_res)) {
        $analyses[] = $row;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-header animate-fade-in">
    <div>
        <h1>Welcome Back, <span class="gradient-text font-bold"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span></h1>
        <p class="text-muted">Monitor and track your resume optimization dashboard.</p>
    </div>
    <div>
        <a href="upload.php" class="btn btn-primary"><i class="fa-solid fa-square-plus"></i> Run New Analysis</a>
    </div>
</div>

<?php if (!empty($success_msg) || isset($_GET['deleted'])): ?>
    <div class="alert alert-success animate-fade-in">
        <i class="fa-solid fa-circle-check"></i>
        <span><?php echo htmlspecialchars($success_msg ?: 'Report deleted.'); ?></span>
    </div>
<?php endif; ?>

<!-- Statistics grid -->
<div class="dashboard-stats animate-fade-in animation-delay-100">
    <div class="card stat-card">
        <div class="stat-icon blue">
            <i class="fa-solid fa-file-pdf"></i>
        </div>
        <div>
            <div class="stat-number"><?php echo $total_resumes; ?></div>
            <div class="stat-label">Uploaded Resumes</div>
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-icon green">
            <i class="fa-solid fa-chart-line"></i>
        </div>
        <div>
            <div class="stat-number"><?php echo $avg_score; ?>%</div>
            <div class="stat-label">Average ATS Match Score</div>
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-icon purple">
            <i class="fa-solid fa-fingerprint"></i>
        </div>
        <div>
            <div class="stat-number"><?php echo $total_activities; ?></div>
            <div class="stat-label">Activity Sessions</div>
        </div>
    </div>
</div>

<!-- Analyses list -->
<div class="card animate-fade-in animation-delay-200">
    <h3 class="card-title"><i class="fa-solid fa-clock-rotate-left text-primary"></i> Recent Audit Scans</h3>
    
    <?php if (count($analyses) > 0): ?>
        <div class="data-table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Resume Document</th>
                        <th>Target Position</th>
                        <th>Scan Date</th>
                        <th>Word Info</th>
                        <th>Match Score</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($analyses as $row): ?>
                        <?php 
                        $score = $row['match_score'];
                        $score_class = 'text-danger';
                        if ($score >= 75) {
                            $score_class = 'text-success';
                        } elseif ($score >= 50) {
                            $score_class = 'text-warning';
                        }
                        ?>
                        <tr>
                            <td><i class="fa-regular fa-file-lines text-muted" style="margin-right: 0.5rem;"></i> <?php echo htmlspecialchars($row['file_name']); ?></td>
                            <td>
                                <?php if (!empty($row['jd_title'])): ?>
                                    <span class="badge badge-user"><?php echo htmlspecialchars($row['jd_title']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.85rem;">General Optimization</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y - h:i A', strtotime($row['analyzed_at'])); ?></td>
                            <td><?php echo $row['word_count']; ?> words</td>
                            <td><span class="table-score <?php echo $score_class; ?>"><?php echo $score; ?>%</span></td>
                            <td style="text-align: right;">
                                <a href="result.php?id=<?php echo $row['result_id']; ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-chart-simple"></i> View Report</a>
                                <a href="dashboard.php?delete_id=<?php echo $row['result_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this analysis report and associated files?')" style="margin-left: 0.5rem;"><i class="fa-regular fa-trash-can"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 3rem 1.5rem;">
            <i class="fa-solid fa-folder-open text-muted" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
            <p class="text-muted">No resume analysis records found. Upload a CV mapping to get started!</p>
            <a href="upload.php" class="btn btn-primary" style="margin-top: 1rem;"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Resume</a>
        </div>
    <?php endif; ?>
</div>
<?php
require_once __DIR__ . '/includes/footer.php';
?>
