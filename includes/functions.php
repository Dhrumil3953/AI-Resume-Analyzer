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
function send_otp_email($to_email, $to_name, $otp) {
    // Load SMTP values if mail config exists
    $mail_config_path = __DIR__ . '/../config/mail.php';
    if (file_exists($mail_config_path)) {
        require_once $mail_config_path;
    }
    
    // Set default constants if not defined
    if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
    if (!defined('SMTP_PORT')) define('SMTP_PORT', 587);
    if (!defined('SMTP_SECURE')) define('SMTP_SECURE', 'tls');
    if (!defined('SMTP_USER')) define('SMTP_USER', 'your-email@gmail.com');
    if (!defined('SMTP_PASS')) define('SMTP_PASS', 'your-app-password');
    if (!defined('SMTP_FROM_EMAIL')) define('SMTP_FROM_EMAIL', 'noreply@airesumeanalyzer.com');
    if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'AI Resume Analyzer');

    // If SMTP credentials are placeholders, fallback to simulate email dispatch without sending via SMTP
    if (
        SMTP_USER === 'your-email@gmail.com' || 
        SMTP_PASS === 'your-app-password' || 
        SMTP_USER === 'yourname@gmail.com' || 
        SMTP_PASS === 'your-gmail-app-password'
    ) {
        // Log locally
        error_log("OTP simulated email sent to $to_email with OTP: $otp");
        return [
            'status' => 'simulated',
            'message' => 'Dev Sandbox Mode: Simulated sending (placeholder credentials). OTP displayed on screen.'
        ];
    }

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Registration - OTP Verification';
        
        // Designing a premium HTML email body
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; background-color: #f4f5f6; padding: 30px; font-size: 16px; color: #333;'>
                <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
                    <div style='background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); padding: 25px; text-align: center; color: white;'>
                        <h2 style='margin: 0; font-size: 24px; font-weight: bold;'>AI Resume Analyzer</h2>
                        <p style='margin: 5px 0 0 0; opacity: 0.8;'>Verification Code Required</p>
                    </div>
                    <div style='padding: 30px;'>
                        <p>Hello <strong>" . htmlspecialchars($to_name) . "</strong>,</p>
                        <p>Thank you for registering at AI Resume Analyzer. Please enter the following 6-digit OTP code to complete your signup process:</p>
                        <div style='text-align: center; margin: 30px 0;'>
                            <span style='display: inline-block; font-size: 32px; font-weight: bold; color: #6366f1; background-color: #f0fdf4; border: 2px dashed #10b981; padding: 12px 28px; border-radius: 6px; letter-spacing: 5px;'>" . htmlspecialchars($otp) . "</span>
                        </div>
                        <p style='color: #ef4444; font-size: 0.9em;'><strong>Note:</strong> This verification code is valid for 5 minutes only. Do not share this OTP with anyone.</p>
                        <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 25px 0;' />
                        <p style='font-size: 0.85em; color: #94a3b8;'>If you did not initiate this request, you can safely ignore this email.</p>
                    </div>
                </div>
            </div>
        ";
        
        $mail->AltBody = "Hello " . $to_name . ",\n\n" .
                         "Please use the following OTP verification code to finish registering your account:\n\n" .
                         $otp . "\n\n" .
                         "This code is valid for 5 minutes.\n\n" .
                         "Thank you,\n" .
                         "AI Resume Analyzer Team";

        $mail->send();
        return [
            'status' => 'sent',
            'message' => 'Email containing OTP sent successfully!'
        ];
    } catch (Exception $e) {
        error_log("Mail send failed: {$mail->ErrorInfo}");
        return [
            'status' => 'failed',
            'message' => "SMTP Error: {$mail->ErrorInfo}"
        ];
    }
}
