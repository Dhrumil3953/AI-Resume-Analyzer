<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

global $conn;
$user_id = intval($_SESSION['user_id']);
$error = '';
$success = '';

// Handle job description deletion
if (isset($_GET['delete_jd'])) {
    $delete_id = intval($_GET['delete_jd']);
    
    // Verify ownership
    $check_query = "SELECT id FROM job_descriptions WHERE id = $delete_id AND user_id = $user_id";
    $check_res = mysqli_query($conn, $check_query);
    
    if ($check_res && mysqli_num_rows($check_res) > 0) {
        $del_query = "DELETE FROM job_descriptions WHERE id = $delete_id";
        mysqli_query($conn, $del_query);
        log_activity($user_id, "Deleted job description ID: " . $delete_id);
        $success = 'Job description deleted successfully.';
    }
}

// Handle job description submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim(filter_input(INPUT_POST, 'title', FILTER_SANITIZE_SPECIAL_CHARS));
    $description = trim($_POST['description'] ?? '');
    
    if (empty($title) || empty($description)) {
        $error = 'Both job title and description text are required.';
    } else {
        try {
            // Escape inputs
            $title_clean = mysqli_real_escape_string($conn, $title);
            $description_clean = mysqli_real_escape_string($conn, $description);
            
            $insert_query = "INSERT INTO job_descriptions (user_id, title, description) VALUES ($user_id, '$title_clean', '$description_clean')";
            
            if (mysqli_query($conn, $insert_query)) {
                log_activity($user_id, "Created job description: " . $title);
                $success = 'Job description saved successfully!';
                $_POST = []; // Clear inputs
            } else {
                $error = 'Failed to save job description to database.';
            }
        } catch (Exception $e) {
            $error = 'Failed to save job description due to a system exception.';
        }
    }
}

// Fetch all saved job descriptions
$get_query = "SELECT id, title, description, created_at FROM job_descriptions WHERE user_id = $user_id ORDER BY created_at DESC";
$get_res = mysqli_query($conn, $get_query);
$jds = [];
if ($get_res) {
    while ($row = mysqli_fetch_assoc($get_res)) {
        $jds[] = $row;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-header animate-fade-in">
    <div>
        <h1>Manage <span class="gradient-text font-bold">Job Descriptions</span></h1>
        <p class="text-muted">Save and organize target positions to measure resume compatibility.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-error animate-fade-in">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success animate-fade-in">
        <i class="fa-solid fa-circle-check"></i>
        <span><?php echo htmlspecialchars($success); ?></span>
    </div>
<?php endif; ?>

<div class="upload-grid animate-fade-in animation-delay-100">
    <!-- Form Card -->
    <div>
        <div class="card">
            <h3 class="card-title"><i class="fa-solid fa-folder-plus text-primary"></i> Save New Position</h3>
            
            <form action="job_description.php" method="POST">
                <div class="form-group">
                    <label for="title" class="form-label">Position Title</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Senior PHP Developer" required value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label">Description / Core Requirements</label>
                    <textarea id="description" name="description" class="form-control" placeholder="Paste the complete job post content here (including required skills)..." required style="min-height: 250px;"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="margin-top: 0.5rem; width: 100%;">
                    <i class="fa-solid fa-floppy-disk"></i> Save Position
                </button>
            </form>
        </div>
    </div>
    
    <!-- List Card -->
    <div>
        <div class="card" style="height: 100%; display: flex; flex-direction: column;">
            <h3 class="card-title"><i class="fa-solid fa-list-ul text-primary"></i> Saved Job Posts (<?php echo count($jds); ?>)</h3>
            
            <?php if (count($jds) > 0): ?>
                <div style="overflow-y: auto; flex: 1; max-height: 480px; padding-right: 0.25rem;">
                    <?php foreach ($jds as $jd): ?>
                        <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border); border-radius: 8px; padding: 1rem; margin-bottom: 1rem; position: relative;" class="animate-fade-in">
                            <h4 style="margin-bottom: 0.25rem; font-size: 1.1rem; padding-right: 2rem;"><?php echo htmlspecialchars($jd['title']); ?></h4>
                            <p class="text-muted" style="font-size: 0.8rem; margin-bottom: 0.75rem;">
                                Added: <?php echo date('M d, Y', strtotime($jd['created_at'])); ?> 
                                &bull; <?php echo str_word_count($jd['description']); ?> words
                            </p>
                            
                            <!-- Short snippet description -->
                            <div style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.4; max-height: 60px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical;">
                                <?php echo htmlspecialchars(strip_tags($jd['description'])); ?>
                            </div>
                            
                            <a href="job_description.php?delete_jd=<?php echo $jd['id']; ?>" class="text-danger" style="position: absolute; top: 1rem; right: 1rem;" onclick="return confirm('Are you sure you want to delete this job description?')" title="Delete Position">
                                <i class="fa-regular fa-trash-can"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; margin: auto; padding: 2rem 0;">
                    <i class="fa-solid fa-briefcase text-muted" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                    <p class="text-muted">No saved job descriptions yet. Create one on the left to start matching resumes.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
