<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

global $conn;
$user_id = intval($_SESSION['user_id']);
$error = '';

// Check if any job descriptions exist for selector options
$jd_query = "SELECT id, title FROM job_descriptions WHERE user_id = $user_id ORDER BY title ASC";
$jd_res = mysqli_query($conn, $jd_query);
$saved_jds = [];
if ($jd_res) {
    while ($row = mysqli_fetch_assoc($jd_res)) {
        $saved_jds[] = $row;
    }
}

// Fetch preloaded industry standard job roles
$roles_query = "SELECT id, job_title FROM job_roles ORDER BY job_title ASC";
$roles_res = mysqli_query($conn, $roles_query);
$standard_roles = [];
if ($roles_res) {
    while ($row = mysqli_fetch_assoc($roles_res)) {
        $standard_roles[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validate File Upload
    if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        $error = 'File upload failed. Please choose a valid document.';
    } else {
        $file = $_FILES['resume'];
        $file_name = $file['name'];
        $file_type = $file['type'];
        $tmp_name = $file['tmp_name'];
        $file_size = $file['size'];
        
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, ['pdf', 'docx', 'txt'])) {
            $error = 'Wrong file format. Only PDF, DOCX, and TXT files are accepted.';
        } elseif ($file_size > 5 * 1024 * 1024) { // Capped at 5MB
            $error = 'Resume file exceeds the maximum draft size of 5MB.';
        } else {
            // Define unique file storage location to prevent collisions
            $upload_dir = __DIR__ . '/uploads/resumes/';
            
            // Check if upload directory exists (safety fallback)
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $unique_name = $user_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
            $destination = $upload_dir . $unique_name;
            
            if (move_uploaded_file($tmp_name, $destination)) {
                // Adjust file path for database representation (relative)
                $db_file_path = 'uploads/resumes/' . $unique_name;
                
                // 2. Parse Text content
                try {
                    $resume_text = extract_text_from_file($destination, $file_name);
                    
                    if (empty(trim($resume_text))) {
                        // Clean up invalid uploaded file
                        @unlink($destination);
                        $error = 'Wrong file! The uploaded document does not appear to be a valid Resume or CV. Please choose a correct resume file.';
                    } elseif (!is_valid_resume_content($resume_text)) {
                        // Clean up non-resume files
                        @unlink($destination);
                        $error = 'Wrong file! The uploaded document does not appear to be a valid Resume or CV. Please choose a correct resume file.';
                    } else {
                        // 3. Handle Job Description Selection
                        $jd_select = $_POST['jd_select'] ?? 'none';
                        $jd_text = null;
                        $job_description_id = null;
                    
                    if (strpos($jd_select, 'role_') === 0) {
                        // Predefined standard industry role select
                        $role_id = intval(substr($jd_select, 5));
                        $role_read_query = "SELECT job_title, job_description FROM job_roles WHERE id = $role_id";
                        $role_read_res = mysqli_query($conn, $role_read_query);
                        
                        if ($role_read_res && mysqli_num_rows($role_read_res) > 0) {
                            $role_row = mysqli_fetch_assoc($role_read_res);
                            $role_title = $role_row['job_title'];
                            $role_desc = $role_row['job_description'];
                            
                            // Check if already duplicated to user's database registry
                            $role_title_esc = mysqli_real_escape_string($conn, $role_title);
                            $check_user_jd = "SELECT id FROM job_descriptions WHERE user_id = $user_id AND title = '$role_title_esc'";
                            $check_user_jd_res = mysqli_query($conn, $check_user_jd);
                            
                            if ($check_user_jd_res && mysqli_num_rows($check_user_jd_res) > 0) {
                                $check_row = mysqli_fetch_assoc($check_user_jd_res);
                                $job_description_id = $check_row['id'];
                            } else {
                                $role_desc_esc = mysqli_real_escape_string($conn, $role_desc);
                                $ins_user_jd_query = "INSERT INTO job_descriptions (user_id, title, description) VALUES ($user_id, '$role_title_esc', '$role_desc_esc')";
                                if (mysqli_query($conn, $ins_user_jd_query)) {
                                    $job_description_id = mysqli_insert_id($conn);
                                }
                            }
                            $jd_text = $role_desc;
                        }
                    } elseif ($jd_select === 'new') {
                        // Insert new custom Job Description first
                        $new_title = trim(filter_input(INPUT_POST, 'jd_title', FILTER_SANITIZE_SPECIAL_CHARS));
                        $new_text = trim($_POST['jd_text_pasted'] ?? '');
                        
                        if (empty($new_title) || empty($new_text)) {
                            $error = 'Job title and description copy are required when pasting a new position.';
                        } else {
                            $new_title_clean = mysqli_real_escape_string($conn, $new_title);
                            $new_text_clean = mysqli_real_escape_string($conn, $new_text);
                            
                            $jd_insert_query = "INSERT INTO job_descriptions (user_id, title, description) VALUES ($user_id, '$new_title_clean', '$new_text_clean')";
                            
                            if (mysqli_query($conn, $jd_insert_query)) {
                                $job_description_id = mysqli_insert_id($conn);
                                $jd_text = $new_text;
                            } else {
                                $error = 'Failed to record the new position details.';
                            }
                        }
                    } elseif ($jd_select !== 'none') {
                        // User selected an existing saved job description
                        $job_description_id = intval($jd_select);
                        
                        // Query the JD text from the DB to verify ownership and read content
                        $jd_read_query = "SELECT description FROM job_descriptions WHERE id = $job_description_id AND user_id = $user_id";
                        $jd_read_res = mysqli_query($conn, $jd_read_query);
                        
                        if ($jd_read_res && mysqli_num_rows($jd_read_res) > 0) {
                            $row = mysqli_fetch_assoc($jd_read_res);
                            $jd_text = $row['description'];
                        } else {
                            $job_description_id = null; // Reset if invalid/unauthorized
                        }
                    }
                    
                    if (empty($error)) {
                        // 4. Run Analysis & Scoring
                        $analysis = analyze_resume($resume_text, $jd_text);
                        
                        // Begin Database Transaction to ensure consistency using mysqli_begin_transaction
                        mysqli_begin_transaction($conn);
                        
                        try {
                            // Escape text arguments for SQL insertion
                            $file_name_clean = mysqli_real_escape_string($conn, $file_name);
                            $db_file_path_clean = mysqli_real_escape_string($conn, $db_file_path);
                            $resume_text_clean = mysqli_real_escape_string($conn, $resume_text);
                            
                            // Insert into `resumes` table
                            $ins_res_query = "INSERT INTO resumes (user_id, file_name, file_path, extracted_text) VALUES ($user_id, '$file_name_clean', '$db_file_path_clean', '$resume_text_clean')";
                            $res_inserted = mysqli_query($conn, $ins_res_query);
                            
                            if (!$res_inserted) {
                                throw new Exception("Failed to insert resume record.");
                            }
                            
                            $resume_id = mysqli_insert_id($conn);
                            
                            // Insert into `analysis_results` table
                            $jd_val = $job_description_id ? intval($job_description_id) : "NULL";
                            $matched_skills_str = mysqli_real_escape_string($conn, implode(',', $analysis['matched_skills']));
                            $missing_skills_str = mysqli_real_escape_string($conn, implode(',', $analysis['missing_skills']));
                            $suggestions_json = mysqli_real_escape_string($conn, json_encode($analysis['suggestions']));
                            $match_score = floatval($analysis['match_score']);
                            $word_cnt = intval($analysis['word_count']);
                            
                            $ins_analysis_query = "
                                INSERT INTO analysis_results 
                                (resume_id, job_description_id, match_score, matched_skills, missing_skills, word_count, suggestions) 
                                VALUES ($resume_id, $jd_val, $match_score, '$matched_skills_str', '$missing_skills_str', $word_cnt, '$suggestions_json')
                            ";
                            $analysis_inserted = mysqli_query($conn, $ins_analysis_query);
                            
                            if (!$analysis_inserted) {
                                throw new Exception("Failed to insert analysis results.");
                            }
                            
                            $analysis_result_id = mysqli_insert_id($conn);
                            
                            // 5. Populate many-to-many `resume_skills`
                            $master_skills = get_master_skills();
                            foreach ($master_skills as $m_skill) {
                                if (in_array($m_skill['skill_name'], $analysis['all_resume_skills'])) {
                                    $skill_id = intval($m_skill['id']);
                                    $ins_skill_query = "INSERT INTO resume_skills (resume_id, skill_id) VALUES ($resume_id, $skill_id)";
                                    mysqli_query($conn, $ins_skill_query);
                                }
                            }
                            
                            // Commit transaction
                            mysqli_commit($conn);
                            
                            // Log operations
                            log_activity($user_id, "Completed analysis for resume ID: " . $resume_id);
                            
                            // Redirect to Results Details
                            header("Location: result.php?id=" . $analysis_result_id);
                            exit();
                            
                        } catch (Exception $e) {
                            mysqli_rollback($conn);
                            // Clean up physical file
                            if (file_exists($destination)) {
                                unlink($destination);
                            }
                            $error = 'Database indexing failed: ' . $e->getMessage();
                        }
                    }
                }
            } catch (Exception $e) {
                if (file_exists($destination)) {
                    @unlink($destination);
                }
                $error = $e->getMessage();
            }
        } else {
                $error = 'Failed to save the file on the web server.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-header animate-fade-in">
    <div>
        <h1>Analyze <span class="gradient-text font-bold">New Resume</span></h1>
        <p class="text-muted">Upload your CV and select a job profile to compare ATS scoring parameters.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-error animate-fade-in">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<div class="upload-grid animate-fade-in animation-delay-100">
    <!-- Form Segment -->
    <div>
        <form action="upload.php" method="POST" enctype="multipart/form-data">
            <div class="card" style="margin-bottom: 1.5rem;">
                <h3 class="card-title"><i class="fa-solid fa-file-arrow-up text-primary"></i> 1. Choose Resume File</h3>
                
                <div class="dropzone" id="dropzone">
                    <i class="fa-solid fa-cloud-arrow-up dropzone-icon" id="dropzoneIcon"></i>
                    <p style="font-weight: 500; font-size: 1.05rem;">Drag and drop file here, or click to browse</p>
                    <p style="font-size: 0.8rem; color: var(--text-muted);">Accepted formats: PDF, DOCX, TXT (Max size: 5MB)</p>
                    <input type="file" id="resumeFile" name="resume" class="file-input" required accept=".pdf,.docx,.txt">
                    <span class="file-details" id="fileDetails">
                        <i class="fa-solid fa-file"></i> <span id="selectedFileName">filename.pdf</span>
                    </span>
                </div>
            </div>
            
            <div class="card">
                <h3 class="card-title"><i class="fa-solid fa-briefcase text-primary"></i> 2. Compare Against Position</h3>
                
                <div class="form-group">
                    <label for="jd_select" class="form-label">Job Description Target</label>
                    <select id="jd_select" name="jd_select" class="form-control select-control" onchange="toggleJDInput(this.value)">
                        <option value="none">General Profiler Audit (No specific JD parsing)</option>
                        <option value="new">+ Paste New position Details</option>
                        <?php if (count($standard_roles) > 0): ?>
                            <optgroup label="Standard Industry Roles (Preloaded)">
                                <?php foreach ($standard_roles as $role_item): ?>
                                    <option value="role_<?php echo $role_item['id']; ?>"><?php echo htmlspecialchars($role_item['job_title']); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if (count($saved_jds) > 0): ?>
                            <optgroup label="Your Saved Positions">
                                <?php foreach ($saved_jds as $jd_item): ?>
                                    <option value="<?php echo $jd_item['id']; ?>"><?php echo htmlspecialchars($jd_item['title']); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
                
                <!-- Dynamic text fields for new custom JD pasting -->
                <div id="newJDFields" style="display: none; border-top: 1px solid var(--border); padding-top: 1.25rem; margin-top: 1.25rem;" class="animate-fade-in">
                    <div class="form-group">
                        <label for="jd_title" class="form-label">Job Position Title</label>
                        <input type="text" id="jd_title" name="jd_title" class="form-control" placeholder="e.g. Lead React Architect">
                    </div>
                    
                    <div class="form-group">
                        <label for="jd_text_pasted" class="form-label">Job Description Content</label>
                        <textarea id="jd_text_pasted" name="jd_text_pasted" class="form-control" placeholder="Paste the job description copy here..." style="min-height: 180px;"></textarea>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem;" id="submitBtn">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Process Analysis
                </button>
            </div>
        </form>
    </div>
    
    <!-- Sidebar Segment -->
    <div>
        <div class="card" style="height: 100%;">
            <h3 class="card-title text-primary"><i class="fa-solid fa-circle-question"></i> Scanner Audit Tips</h3>
            
            <ul style="color: var(--text-muted); font-size: 0.925rem; display: grid; gap: 1.25rem; list-style: none;">
                <li style="display: flex; gap: 0.75rem; align-items: flex-start;">
                    <i class="fa-solid fa-circle-check text-success" style="margin-top: 0.25rem;"></i>
                    <span><strong>ATS Target Compliance:</strong> Always use clean, standard fonts such as Inter, Arial, or Calibri. Fancy styling icons can disrupt parsers.</span>
                </li>
                <li style="display: flex; gap: 0.75rem; align-items: flex-start;">
                    <i class="fa-solid fa-circle-check text-success" style="margin-top: 0.25rem;"></i>
                    <span><strong>Quantify Achievements:</strong> Use direct metrics (e.g. "scaled API response rates by 40%"). Hard statistics beat vague definitions.</span>
                </li>
                <li style="display: flex; gap: 0.75rem; align-items: flex-start;">
                    <i class="fa-solid fa-circle-check text-success" style="margin-top: 0.25rem;"></i>
                    <span><strong>Word Boundaries:</strong> Keep your document content word count strictly within 400 - 800 boundaries for a clean presentation.</span>
                </li>
                <li style="display: flex; gap: 0.75rem; align-items: flex-start;">
                    <i class="fa-solid fa-circle-check text-success" style="margin-top: 0.25rem;"></i>
                    <span><strong>PDF Text Compliance:</strong> Non-selectable scanned images inside PDFs cannot be parsed. Upload digitally rendered documents only.</span>
                </li>
            </ul>
        </div>
    </div>
</div>

<script>
function toggleJDInput(value) {
    const fields = document.getElementById('newJDFields');
    const titleInput = document.getElementById('jd_title');
    const descText = document.getElementById('jd_text_pasted');
    
    if (value === 'new') {
        fields.style.display = 'block';
        titleInput.required = true;
        descText.required = true;
    } else {
        fields.style.display = 'none';
        titleInput.required = false;
        descText.required = false;
        titleInput.value = '';
        descText.value = '';
    }
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
