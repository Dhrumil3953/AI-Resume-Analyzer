<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (getenv('RENDER')) {
    require_once __DIR__ . '/../config/db.render.php';
} else {
    require_once __DIR__ . '/../config/db.php';
}
require_once __DIR__ . '/../vendor/autoload.php';

use Smalot\PdfParser\Parser as PdfParser;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Check if the user is logged in
 */
function is_logged_in() {
    global $conn;
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Verify user still exists in database (defends against ghost/deleted sessions)
    $usr_id = intval($_SESSION['user_id']);
    $check = mysqli_query($conn, "SELECT id FROM users WHERE id = $usr_id");
    if (!$check || mysqli_num_rows($check) === 0) {
        // Clear session variables and destroy session
        $_SESSION = array();
        if (session_id() !== '') {
            session_destroy();
        }
        return false;
    }
    
    return true;
}

/**
 * Require login to access a page
 */
function require_login() {
    if (!is_logged_in()) {
        // Determine site location to route login.php accurately
        $login_url = 'auth/login.php';
        if (!file_exists($login_url)) {
            $login_url = '../auth/login.php';
        }
        header("Location: " . $login_url);
        exit();
    }
}

/**
 * Check if current user is an admin
 */
function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Log user actions for security and analytics
 */
function log_activity($user_id, $action) {
    global $conn;
    $user_id = intval($user_id);
    $action_esc = mysqli_real_escape_string($conn, $action);
    $query = "INSERT INTO activity_logs (user_id, action) VALUES ($user_id, '$action_esc')";
    mysqli_query($conn, $query);
}

/**
 * Utility to extract text from PDF, DOCX, or TXT
 */
function extract_text_from_file($file_path, $file_name) {
    $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    switch ($extension) {
        case 'txt':
            return file_get_contents($file_path);
            
        case 'pdf':
            try {
                $parser = new PdfParser();
                $pdf = $parser->parseFile($file_path);
                return $pdf->getText();
            } catch (Exception $e) {
                // Fallback to basic pdf parsing if library fails
                return extract_text_pdf_fallback($file_path);
            }
            
        case 'docx':
            return extract_text_docx($file_path);
            
        default:
            return '';
    }
}

/**
 * Fallback to read basic text from PDF
 */
function extract_text_pdf_fallback($file_path) {
    $content = '';
    if (!file_exists($file_path)) return $content;
    
    $f = fopen($file_path, 'rb');
    if (!$f) return $content;
    
    while (!feof($f)) {
        $line = fgets($f);
        // Stripping binary content
        $line = preg_replace('/[^a-zA-Z0-9\s\.\,\-\_\@\:\/\(\)\[\]\{\}\&\*\+\=\%\#\!]/', '', $line);
        $content .= $line . "\n";
    }
    fclose($f);
    return $content;
}

/**
 * Extract text from DOCX
 */
function extract_text_docx($file_path) {
    if (!file_exists($file_path)) return '';
    
    if (!class_exists('ZipArchive')) {
        throw new Exception("Word (.docx) parsing requires the PHP 'zip' extension to be enabled. Please enable 'extension=zip' in your XAMPP's php.ini file and restart Apache, or upload a PDF or TXT instead.");
    }
    
    $zip = new ZipArchive();
    $content = '';
    
    if ($zip->open($file_path) === TRUE) {
        if (($xml_index = $zip->locateName('word/document.xml')) !== false) {
            $xml_data = $zip->getFromIndex($xml_index);
            $zip->close();
            
            // DOCX formatting clean-up
            $dom = new DOMDocument();
            $dom->loadXML($xml_data, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
            
            // Extract paragraphs (<w:p>)
            $paragraphs = $dom->getElementsByTagName('p');
            foreach ($paragraphs as $paragraph) {
                $text = '';
                $runs = $paragraph->getElementsByTagName('r');
                foreach ($runs as $run) {
                    $texts = $run->getElementsByTagName('t');
                    foreach ($texts as $tNode) {
                        $text .= $tNode->nodeValue;
                    }
                }
                if ($text !== '') {
                    $content .= $text . "\n";
                }
            }
            return $content;
        }
        $zip->close();
    }
    
    return '';
}

/**
 * Retrieve master skills database
 */
function get_master_skills() {
    global $conn;
    $skills = [];
    $query = "SELECT id, skill_name, category FROM skills_master";
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $skills[] = $row;
        }
    }
    return $skills;
}

/**
 * Match a target word boundary or special string character (e.g. C++, C#) in text
 */
function match_skill_in_text($text, $skill_name) {
    $text = strtolower($text);
    $skill_name_lower = strtolower($skill_name);
    
    // Check if skill has special characters like +, #, .
    if (preg_match('/[^a-z0-9\s]/', $skill_name_lower)) {
        $escaped = preg_quote($skill_name_lower, '/');
        // Match skill with non-alphanumeric boundaries
        $pattern = '/(?:^|[^a-z0-9])' . $escaped . '(?:$|[^a-z0-9])/i';
    } else {
        $pattern = '/\b' . preg_quote($skill_name_lower, '/') . '\b/i';
    }
    
    return (bool)preg_match($pattern, $text);
}

/**
 * Filter text and return matched skills from master list
 */
function extract_skills_from_text($text, $master_skills) {
    $detected = [];
    foreach ($master_skills as $skill) {
        if (match_skill_in_text($text, $skill['skill_name'])) {
            $detected[] = $skill;
        }
    }
    return $detected;
}

/**
 * AI/Rule-based analyzer for Resumes
 */
function analyze_resume($resume_text, $jd_text = null) {
    $master_skills = get_master_skills();
    $resume_skills = extract_skills_from_text($resume_text, $master_skills);
    
    $resume_skills_names = array_map(function($s) { return $s['skill_name']; }, $resume_skills);
    
    // 1. General Metrics
    $word_count = str_word_count($resume_text);
    
    // 2. Sections Checks
    $sections = [
        'experience' => ['experience', 'work history', 'professional background', 'employment history'],
        'education' => ['education', 'academic', 'qualification', 'degree', 'university', 'college'],
        'skills' => ['skills', 'technical skills', 'core competencies', 'expertise'],
        'projects' => ['projects', 'academic projects', 'personal projects', 'portfolio'],
        'contact' => ['contact', 'email', 'phone', 'linkedin', 'github', 'address']
    ];
    
    $found_sections = [];
    $absent_sections = [];
    $text_lower = strtolower($resume_text);
    
    foreach ($sections as $sec_name => $keywords) {
        $found = false;
        foreach ($keywords as $kw) {
            if (strpos($text_lower, $kw) !== false) {
                $found = true;
                break;
            }
        }
        if ($found) {
            $found_sections[] = $sec_name;
        } else {
            $absent_sections[] = $sec_name;
        }
    }
    
    // 3. Contact Info Validation
    $has_email = (bool)preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $resume_text);
    $has_phone = (bool)preg_match('/(?:\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', $resume_text);
    $has_linkedin = (bool)preg_match('/linkedin\.com/i', $resume_text);
    $has_github = (bool)preg_match('/github\.com/i', $resume_text);
    
    // 4. Action Verbs Checks
    $action_verbs = ['managed', 'designed', 'led', 'developed', 'implemented', 'optimized', 'created', 'increased', 'reduced', 'coordinated', 'architected', 'executed', 'built', 'improved', 'spearheaded', 'resolved'];
    $found_verbs = [];
    foreach ($action_verbs as $verb) {
        if (preg_match('/\b' . $verb . '\b/i', $resume_text)) {
            $found_verbs[] = $verb;
        }
    }
    
    // 5. Quantifiable Achievements Check
    // Checks for percents (e.g. 50%), dollar amounts, or numbers followed by performance indicators
    $has_metrics = (bool)preg_match('/(\d+%\s*|\$\d+|\d+\s*years|\d+\s*(?:percent|\+))/i', $resume_text);
    
    // 6. Suggestions Engine (Improvements & Removals)
    $improvements = [];
    $removals = [];
    
    // --- IMPROVEMENTS (What to Add/Align) ---
    if ($word_count < 250) {
        $improvements[] = "Your resume is extremely short ($word_count words). Consider adding more details about your project outcomes, tools used, and professional experiences.";
    }
    
    foreach ($absent_sections as $sec) {
        $improvements[] = "Missing standard section header: '" . ucfirst($sec) . "'. Ensure it is clearly visible for Applicant Tracking Systems (ATS).";
    }
    
    if (!$has_email) {
        $improvements[] = "We couldn't detect an email address. Make sure to display your contact email prominently at the top.";
    }
    if (!$has_phone) {
        $improvements[] = "Consider adding a phone number for direct outreach from recruiters.";
    }
    if (!$has_linkedin) {
        $improvements[] = "Adding a link to your LinkedIn profile increases recruiter response rates by 40%.";
    }
    if (!$has_github && (strpos($text_lower, 'developer') !== false || strpos($text_lower, 'engineer') !== false || strpos($text_lower, 'coder') !== false)) {
        $improvements[] = "Add your GitHub profile link to showcase live project setups.";
    }
    
    if (count($found_verbs) < 4) {
        $improvements[] = "Use more powerful resume action verbs (e.g., 'coordinated', 'spearheaded', 'architected') to convey lead roles rather than passive roles.";
    }

    
    // --- REMOVALS (What is Extra/Redundant) ---
    // 1. Redundant references indicator
    if (preg_match('/references\s+available\s+upon\s+request/i', $resume_text)) {
        $removals[] = "Remove the phrase 'References available upon request'. It is outdated and modern recruiters assume references are available.";
    }
    
    // 2. Unprofessional social networks
    if (preg_match('/(facebook\.com|instagram\.com|snapchat\.com|tiktok\.com|twitter\.com)/i', $resume_text)) {
        $removals[] = "Remove personal social media links (Instagram, Facebook, X/Twitter). Keep only professional ones (LinkedIn, GitHub/Portfolio).";
    }
    
    // 3. Outdated objective statement
    if (preg_match('/\bcareer\s+objective\b/i', $resume_text) || preg_match('/\bobjective\b/i', $resume_text)) {
        $removals[] = "Objective statement detected. Modern resumes use a 'Professional Summary' to list quick value additions instead of a self-serving Objective.";
    }
    
    // 4. Personal demographic metrics (bias risk)
    if (preg_match('/\b(hobby|hobbies|interests|marital\s+status|date\s+of\s+birth|dob|gender|nationality|religion)\b/i', $resume_text)) {
        $removals[] = "Remove personal details (Hobbies, Hobbies list, Date of Birth, Marital Status, Nationality). These clutter the document and can trigger hiring bias.";
    }
    
    // 5. Weak buzzwords checks
    $buzzwords = ['team player', 'results-oriented', 'hard worker', 'results-driven', 'detail-oriented', 'self-starter', 'think outside the box'];
    $found_buzz = [];
    foreach ($buzzwords as $buzz) {
        if (preg_match('/\b' . preg_quote($buzz, '/') . '\b/i', $resume_text)) {
            $found_buzz[] = $buzz;
        }
    }
    if (count($found_buzz) > 0) {
        $removals[] = "Replace generic buzzwords: \"" . implode('", "', $found_buzz) . "\". Instead, demonstrate these traits through specific project statistics.";
    }
    
    // 6. Excessive skills count
    $skills_count = count($resume_skills);
    if ($skills_count > 25) {
        $removals[] = "Trimming recommended: You have listed an excessive number of skills ($skills_count). Focus on the top 15 most relevant skills for targeted roles.";
    }
    
    if ($word_count > 1000) {
        $removals[] = "Your resume is too long ($word_count words). Remove older experience list items (more than 10 years old) or repetitive task statements.";
    }
    
    // 7. Calculate Scoring
    $matched_skills_names = [];
    $missing_skills_names = [];
    $match_score = 0.0;
    
    if (!empty($jd_text)) {
        // Extract skills required from JD
        $jd_skills = extract_skills_from_text($jd_text, $master_skills);
        $jd_skills_names = array_map(function($s) { return $s['skill_name']; }, $jd_skills);
        
        if (count($jd_skills_names) > 0) {
            foreach ($jd_skills_names as $sk) {
                if (in_array($sk, $resume_skills_names)) {
                    $matched_skills_names[] = $sk;
                } else {
                    $missing_skills_names[] = $sk;
                }
            }
            
            // Score based on matching JD skills
            $skill_weight = 70; // 70% of score comes from exact skill overlap
            $quality_weight = 30; // 30% from resume format quality
            
            $skill_score = (count($matched_skills_names) / count($jd_skills_names)) * $skill_weight;
            
            // Resume qualities
            $quality_points = 0;
            if ($has_email && $has_phone) $quality_points += 6;
            if (count($absent_sections) === 0) $quality_points += 8;
            if (count($found_verbs) >= 4) $quality_points += 6;
            if ($has_metrics) $quality_points += 6;
            if ($word_count >= 300 && $word_count <= 900) $quality_points += 4;
            
            // Total score capped at 100
            $match_score = round($skill_score + $quality_points, 1);
            
            if (count($missing_skills_names) > 0) {
                $improvements[] = "Tailor your resume by incorporating some of these missing core skills requested by the job description: " . implode(', ', array_slice($missing_skills_names, 0, 5)) . ".";
            }
        } else {
            // JD has no standard skills matched
            $match_score = calculate_general_score($has_email, $has_phone, $absent_sections, $found_verbs, $has_metrics, $word_count, $resume_skills);
        }
    } else {
        // General ATS score
        $match_score = calculate_general_score($has_email, $has_phone, $absent_sections, $found_verbs, $has_metrics, $word_count, $resume_skills);
    }
    
    // Cap score between 0 and 100
    $match_score = max(0, min(100, $match_score));
    
    return [
        'match_score' => $match_score,
        'matched_skills' => $matched_skills_names,
        'missing_skills' => $missing_skills_names,
        'all_resume_skills' => $resume_skills_names,
        'word_count' => $word_count,
        'suggestions' => [
            'improvements' => $improvements,
            'removals' => $removals
        ],
        'metrics' => [
            'email' => $has_email,
            'phone' => $has_phone,
            'linkedin' => $has_linkedin,
            'github' => $has_github,
            'quantifiable' => $has_metrics,
            'action_verbs_count' => count($found_verbs)
        ]
    ];
}

/**
 * General scoring metric when no JD target skills exist
 */
function calculate_general_score($has_email, $has_phone, $absent_sections, $found_verbs, $has_metrics, $word_count, $resume_skills) {
    $score = 0;
    
    // Contact details (20 pts)
    if ($has_email) $score += 10;
    if ($has_phone) $score += 10;
    
    // Sections Completeness (30 pts)
    $section_count = 5 - count($absent_sections);
    $score += ($section_count * 6);
    
    // Verbs and metrics (20 pts)
    if (count($found_verbs) >= 4) {
        $score += 10;
    } else {
        $score += count($found_verbs) * 2.5;
    }
    if ($has_metrics) $score += 10;
    
    // Word counts (10 pts)
    if ($word_count >= 300 && $word_count <= 850) {
        $score += 10;
    } elseif ($word_count > 0) {
        $score += 5;
    }
    
    // Skill richness (20 pts)
    $skills_count = count($resume_skills);
    if ($skills_count >= 10) {
        $score += 20;
    } else {
        $score += $skills_count * 2;
    }
    
    return $score;
}

/**
 * Validate if the uploaded document contains typical resume properties (heuristic check)
 */
function is_valid_resume_content($text) {
    if (empty(trim($text))) {
        return false;
    }
    
    $text_lower = strtolower($text);
    
    // Core anchors found in resumes
    $resume_anchors = [
        'education', 'experience', 'work history', 'skills', 
        'projects', 'summary', 'certifications', 'curriculum vitae', 'resume'
    ];
    
    $anchor_count = 0;
    foreach ($resume_anchors as $anchor) {
        if (preg_match('/\b' . preg_quote($anchor, '/') . '\b/i', $text_lower)) {
            $anchor_count++;
        }
    }
    
    // Check contact data (email or phone)
    $has_contact = (bool)preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $text_lower) || 
                    (bool)preg_match('/(?:\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', $text_lower);
                    
    // Verification criteria
    if (($has_contact && $anchor_count >= 1) || $anchor_count >= 2) {
        return true;
    }
    
    return false;
}

/**
 * Send OTP via Email using PHPMailer
 */

/**
 * Send OTP via Brevo SMTP using PHPMailer
 */
function send_otp_email($to_email, $to_name, $otp) {

    // Read SMTP settings from Render Environment Variables
    $smtp_host = getenv('SMTP_HOST') ?: 'smtp-relay.brevo.com';
    $smtp_port = (int)(getenv('SMTP_PORT') ?: 587);
    $smtp_user = getenv('SMTP_USER');
    $smtp_pass = getenv('SMTP_PASS');
    $smtp_from_email = getenv('SMTP_FROM_EMAIL');
    $smtp_from_name = getenv('SMTP_FROM_NAME') ?: 'AI Resume Analyzer';

    // Stop if required settings are missing
    if (!$smtp_user || !$smtp_pass || !$smtp_from_email) {
        error_log("Brevo SMTP configuration is incomplete.");

        return [
            'status' => 'failed',
            'message' => 'Email service is not configured. Please contact support.'
        ];
    }

    $mail = new PHPMailer(true);

    try {
        // Brevo SMTP configuration
        $mail->isSMTP();
        $mail->Host = $smtp_host;
        $mail->SMTPAuth = true;
        $mail->Username = $smtp_user;
        $mail->Password = $smtp_pass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $smtp_port;

        // Sender and recipient
        $mail->setFrom($smtp_from_email, $smtp_from_name);
        $mail->addAddress($to_email, $to_name);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Registration - AI Resume Analyzer';

        $safe_name = htmlspecialchars($to_name, ENT_QUOTES, 'UTF-8');
        $safe_otp = htmlspecialchars((string)$otp, ENT_QUOTES, 'UTF-8');

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;padding:25px;color:#333;'>
                <h2>AI Resume Analyzer</h2>
                <p>Hello <strong>{$safe_name}</strong>,</p>
                <p>Your registration verification OTP is:</p>
                <h1 style='color:#6366f1;letter-spacing:6px;'>
                    {$safe_otp}
                </h1>
                <p>This OTP is valid for 5 minutes.</p>
                <p>Please do not share this code with anyone.</p>
            </div>
        ";

        $mail->AltBody =
            "Hello {$to_name}, Your OTP is {$otp}. It is valid for 5 minutes.";

        // Send email
        $mail->send();

        return [
            'status' => 'sent',
            'message' => 'OTP email sent successfully!'
        ];

    } catch (\Throwable $e) {

        error_log("Brevo SMTP error: " . $mail->ErrorInfo);

        return [
            'status' => 'failed',
            'message' => 'Unable to send OTP email. Please try again later.'
        ];
    }
}