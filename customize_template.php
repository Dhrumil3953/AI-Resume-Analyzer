<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
require_once __DIR__ . '/includes/header.php';

// Get selected template type
$template_type = isset($_GET['template']) ? $_GET['template'] : 'scholar';
?>

<div class="dashboard-header animate-fade-in builder-header-bar">
    <div>
        <h1>Resume <span class="gradient-text font-bold">Builder</span></h1>
        <p class="text-muted">Fill out your qualifications. The preview layout updates automatically.</p>
    </div>
    <div>
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fa-solid fa-download"></i> Save / Export PDF
        </button>
    </div>
</div>

<div class="builder-container animate-fade-in">
    <!-- 1. Left Form Column (Inputs) -->
    <div class="card builder-form-col">
        <h3 class="card-title"><i class="fa-solid fa-pen-to-square text-primary"></i> 1. Enter Resume Details</h3>
        
        <div class="form-section">
            <h4>Personal Details</h4>
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" id="in_name" class="form-control" value="John Doe" oninput="updatePreview('pref-name', this.value)">
            </div>
            <div class="form-group">
                <label class="form-label">Professional Title</label>
                <input type="text" id="in_title" class="form-control" value="Senior Software Engineer" oninput="updatePreview('pref-title', this.value)">
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" id="in_email" class="form-control" value="johndoe@email.com" oninput="updatePreview('pref-email', this.value)">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" id="in_phone" class="form-control" value="+1 (555) 019-2834" oninput="updatePreview('pref-phone', this.value)">
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">LinkedIn</label>
                    <input type="text" id="in_linkedin" class="form-control" value="linkedin.com/in/johndoe" oninput="updatePreview('pref-linkedin', this.value)">
                </div>
                <div class="form-group">
                    <label class="form-label">GitHub</label>
                    <input type="text" id="in_github" class="form-control" value="github.com/johndoe" oninput="updatePreview('pref-github', this.value)">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h4>Professional Summary</h4>
            <div class="form-group">
                <label class="form-label">Summary</label>
                <textarea id="in_summary" class="form-control" rows="4" oninput="updatePreview('pref-summary', this.value)">Experienced Full Stack Developer with a proven record of building secure web applications, structuring high-performance SQL models, and designing modern frontend portals.</textarea>
            </div>
        </div>

        <div class="form-section">
            <h4>Professional Experience</h4>
            <div class="form-group">
                <label class="form-label">Company Name</label>
                <input type="text" id="in_company" class="form-control" value="CloudTech Systems" oninput="updatePreview('pref-company', this.value)">
            </div>
            <div class="form-group">
                <label class="form-label">Job Role / Title</label>
                <input type="text" id="in_role" class="form-control" value="Lead Full Stack Developer" oninput="updatePreview('pref-role', this.value)">
            </div>
            <div class="form-group">
                <label class="form-label">Duration (e.g. 2022 - Present)</label>
                <input type="text" id="in_dur" class="form-control" value="2022 - Present" oninput="updatePreview('pref-dur', this.value)">
            </div>
            <div class="form-group">
                <label class="form-label">Job Description</label>
                <textarea id="in_desc" class="form-control" rows="4" oninput="updatePreview('pref-desc', this.value)">Spearheaded the updates of responsive modular dashboards using PHP 8 and Vanilla CSS. Managed database queries configuration and structured API backend routes to optimize performance indexes.</textarea>
            </div>
        </div>

        <div class="form-section">
            <h4>Academic Background</h4>
            <div class="form-group">
                <label class="form-label">School / University</label>
                <input type="text" id="in_school" class="form-control" value="State Engineering Institute" oninput="updatePreview('pref-school', this.value)">
            </div>
            <div class="form-group">
                <label class="form-label">Degree Obtained</label>
                <input type="text" id="in_degree" class="form-control" value="B.S. in Computer Science" oninput="updatePreview('pref-degree', this.value)">
            </div>
            <div class="form-group">
                <label class="form-label">Year of Graduation (e.g. 2018 - 2022)</label>
                <input type="text" id="in_year" class="form-control" value="2018 - 2022" oninput="updatePreview('pref-year', this.value)">
            </div>
        </div>

        <div class="form-section">
            <h4>Skills Dictionary</h4>
            <div class="form-group">
                <label class="form-label">Skills (Comma-separated)</label>
                <input type="text" id="in_skills" class="form-control" value="PHP, Laravel, JavaScript, React, MySQL, Docker, Git, REST APIs" oninput="updateSkillsPreview(this.value)">
            </div>
        </div>
    </div>

    <!-- 2. Right Preview Column (Result View) -->
    <div class="builder-preview-col">
        <h3 class="preview-header-bar"><i class="fa-solid fa-eye text-primary"></i> 2. Live Document Preview</h3>
        
        <!-- Interactive Paper Sheet Container -->
        <div class="resume-paper <?php echo htmlspecialchars($template_type); ?>" id="resumePaper">
            
            <!-- Scholar & Creative Top Header Structure -->
            <?php if ($template_type !== 'executive'): ?>
                <?php if ($template_type === 'creative'): ?>
                    <div class="creative-top-lead-bar"></div>
                <?php endif; ?>
                <div class="resume-header">
                    <h1 class="pref-name">John Doe</h1>
                    <h3 class="pref-title pref-role-subline">Senior Software Engineer</h3>
                    <div class="contact-inline">
                        <span><i class="fa-solid fa-envelope"></i> <span class="pref-email">johndoe@email.com</span></span>
                        <span><i class="fa-solid fa-phone"></i> <span class="pref-phone">+1 (555) 019-2834</span></span>
                        <span><i class="fa-brands fa-linkedin"></i> <span class="pref-linkedin">linkedin.com/in/johndoe</span></span>
                        <span><i class="fa-brands fa-github"></i> <span class="pref-github">github.com/johndoe</span></span>
                    </div>
                </div>
                
                <div class="resume-body">
                    <div class="resume-section">
                        <h2 class="section-title">Professional Summary</h2>
                        <p class="pref-summary summary-paragraph">Experienced Full Stack Developer with a proven record of building secure web applications, structuring high-performance SQL models, and designing modern frontend portals.</p>
                    </div>
                    
                    <div class="resume-section">
                        <h2 class="section-title">Experience</h2>
                        <div class="experience-block">
                            <div class="exp-header">
                                <strong class="pref-role">Lead Full Stack Developer</strong>
                                <span class="pref-dur">2022 - Present</span>
                            </div>
                            <div class="pref-company exp-company-sub">CloudTech Systems</div>
                            <p class="pref-desc exp-body-text">Spearheaded the updates of responsive modular dashboards using PHP 8 and Vanilla CSS. Managed database queries configuration and structured API backend routes to optimize performance indexes.</p>
                        </div>
                    </div>
                    
                    <div class="resume-section">
                        <h2 class="section-title">Education</h2>
                        <div class="edu-block">
                            <div class="edu-header">
                                <strong class="pref-degree">B.S. in Computer Science</strong>
                                <span class="pref-year">2018 - 2022</span>
                            </div>
                            <div class="pref-school edu-subline">State Engineering Institute</div>
                        </div>
                    </div>
                    
                    <div class="resume-section">
                        <h2 class="section-title">Core Skills</h2>
                        <div class="skills-block" id="preview_skills_list">
                            <!-- Populated dynamically -->
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Executive Layout (Dual Split Column) -->
                <div class="executive-left-pane">
                    <div class="pane-brand">
                        <h1 class="pref-name">John Doe</h1>
                        <h3 class="pref-title">Senior Software Engineer</h3>
                    </div>
                    <div class="pane-section">
                        <h4>Contact Details</h4>
                        <div class="contact-stack">
                            <p><i class="fa-solid fa-envelope"></i> <span class="pref-email">johndoe@email.com</span></p>
                            <p><i class="fa-solid fa-phone"></i> <span class="pref-phone">+1 (555) 019-2834</span></p>
                            <p><i class="fa-brands fa-linkedin"></i> <span class="pref-linkedin">linkedin.com/in/johndoe</span></p>
                            <p><i class="fa-brands fa-github"></i> <span class="pref-github">github.com/johndoe</span></p>
                        </div>
                    </div>
                    <div class="pane-section">
                        <h4>Skills Matrix</h4>
                        <div class="skills-stack" id="preview_skills_list">
                            <!-- Populated dynamically -->
                        </div>
                    </div>
                </div>
                <div class="executive-right-pane">
                    <div class="resume-section">
                        <h2 class="section-title">Profile</h2>
                        <p class="pref-summary summary-paragraph">Experienced Full Stack Developer with a proven record of building secure web applications, structuring high-performance SQL models, and designing modern frontend portals.</p>
                    </div>
                    <div class="resume-section">
                        <h2 class="section-title">Experience record</h2>
                        <div class="experience-block">
                            <div class="exp-header">
                                <strong class="pref-role">Lead Full Stack Developer</strong>
                                <span class="pref-dur">2022 - Present</span>
                            </div>
                            <div class="pref-company exp-company-sub">CloudTech Systems</div>
                            <p class="pref-desc exp-body-text">Spearheaded the updates of responsive modular dashboards using PHP 8 and Vanilla CSS. Managed database queries configuration and structured API backend routes to optimize performance indexes.</p>
                        </div>
                    </div>
                    <div class="resume-section">
                        <h2 class="section-title">Education</h2>
                        <div class="edu-block">
                            <div class="edu-header">
                                <strong class="pref-degree">B.S. in Computer Science</strong>
                                <span class="pref-year">2018 - 2022</span>
                            </div>
                            <div class="pref-school edu-subline">State Engineering Institute</div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Dynamic fields synchronization engine
function updatePreview(className, value) {
    const targets = document.querySelectorAll('.' + className);
    targets.forEach(target => {
        target.textContent = value;
    });
}

function updateSkillsPreview(value) {
    const listContainer = document.getElementById('preview_skills_list');
    if (!listContainer) return;
    
    listContainer.innerHTML = '';
    const skills = value.split(',');
    skills.forEach(skill => {
        const trimmed = skill.trim();
        if(trimmed.length > 0) {
            const span = document.createElement('span');
            span.className = 'pred-skill';
            span.textContent = trimmed;
            listContainer.appendChild(span);
        }
    });
}

// Initial skills render trigger
document.addEventListener('DOMContentLoaded', () => {
    updateSkillsPreview(document.getElementById('in_skills').value);
});
</script>

<style>
/* CSS Stylesheet details for Live Customization layout and Resume Sheet Stylesheet */

.builder-container {
    display: grid;
    grid-template-columns: 420px 1fr;
    gap: 2rem;
    margin-top: 1.5rem;
    align-items: start;
}

.builder-form-col {
    max-height: 85vh;
    overflow-y: auto;
    padding: 1.5rem;
}

.form-section {
    border-top: 1px solid var(--border);
    margin-top: 1.25rem;
    padding-top: 1.25rem;
}
.form-section h4 {
    margin-bottom: 0.75rem;
    color: var(--primary);
    font-size: 0.95rem;
    font-weight: 600;
    text-transform: uppercase;
}

.builder-preview-col {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.preview-header-bar {
    width: 100%;
    max-width: 800px;
    margin-bottom: 1rem;
    align-self: flex-start;
}

/* Base Resume Paper Styling */
.resume-paper {
    background: #ffffff !important;
    color: #1e293b !important;
    width: 100%;
    max-width: 800px;
    min-height: 1030px;
    padding: 3rem;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.4);
    font-family: 'Inter', sans-serif;
    position: relative;
    box-sizing: border-box;
}

.resume-paper h1 { color: #0f172a !important; }
.resume-paper h2 { color: #1e293b !important; }
.resume-paper h3 { color: #1e293b !important; }
.resume-paper h4 { color: #334155 !important; }
.resume-paper p, .resume-paper span, .resume-paper strong { color: #334155 !important; }
.resume-paper .pred-skill { color: #334155 !important; }

/* 1. Scholar (Minimalist ATS Style) */
.resume-paper.scholar {
    font-family: Arial, Helvetica, sans-serif;
}
.resume-paper.scholar h1 {
    font-size: 2.2rem;
    margin-bottom: 0.25rem;
    font-weight: 700;
    color: #111111 !important;
}
.resume-paper.scholar .pref-role-subline {
    font-size: 1.1rem;
    color: #555555 !important;
    margin-bottom: 0.5rem;
}
.resume-paper.scholar .contact-inline span {
    font-size: 0.8rem;
    color: #666666 !important;
}
.resume-paper.scholar .section-title {
    font-size: 1.05rem;
    text-transform: uppercase;
    border-bottom: 1.5px solid #555;
    padding-bottom: 0.15rem;
    margin-top: 1.5rem;
    margin-bottom: 0.75rem;
    font-weight: bold;
    color: #111111 !important;
}

/* 2. Creative (Highlighted Design) */
.resume-paper.creative {
    font-family: 'Outfit', sans-serif;
}
.resume-paper.creative h1 {
    font-size: 2.4rem;
    color: #0f172a !important;
    font-weight: 800;
}
.resume-paper.creative .pref-role-subline {
    color: #6366f1 !important;
    font-weight: 600;
    margin-bottom: 0.5rem;
}
.resume-paper.creative .contact-inline span {
    font-size: 0.8rem;
    color: #64748b !important;
}
.resume-paper.creative .section-title {
    font-size: 1.1rem;
    color: #0f172a !important;
    font-weight: 700;
    margin-top: 1.5rem;
    margin-bottom: 0.75rem;
    display: inline-block;
}

/* 3. Executive (Split Columns) */
.resume-paper.executive {
    display: grid;
    grid-template-columns: 240px 1fr;
    padding: 0;
    min-height: 1030px;
    overflow: hidden;
}
.resume-paper.executive .executive-left-pane {
    background: #f8fafc !important;
    border-right: 1px solid #e2e8f0;
    padding: 2.5rem 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.resume-paper.executive .pane-brand h1 {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
    color: #0f172a !important;
}
.resume-paper.executive .pane-brand h3 {
    font-size: 0.85rem;
    color: #6366f1 !important;
    font-weight: 600;
}
.resume-paper.executive .pane-section h4 {
    font-size: 0.85rem;
    text-transform: uppercase;
    color: #475569 !important;
    border-bottom: 1.5px solid #cbd5e1;
    padding-bottom: 0.25rem;
    margin-bottom: 0.75rem;
    font-weight: 600;
}
.resume-paper.executive .contact-stack p,
.resume-paper.executive .contact-stack span {
    font-size: 0.8rem;
    color: #475569 !important;
}
.resume-paper.executive .executive-right-pane {
    padding: 2.5rem;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.resume-paper.executive .section-title {
    font-size: 1rem;
    text-transform: uppercase;
    font-weight: 700;
    margin-bottom: 0.75rem;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 5px;
    color: #0f172a !important;
}

/* Body / Block Elements styling */
.exp-header, .edu-header {
    display: flex;
    justify-content: space-between;
    font-size: 0.9rem;
    margin-bottom: 2px;
}
.exp-company-sub, .edu-subline {
    font-size: 0.85rem;
    color: #6366f1 !important;
    font-weight: 500;
    margin-bottom: 0.5rem;
}
.summary-paragraph, .exp-body-text {
    font-size: 0.85rem;
    color: #334155;
    line-height: 1.5;
    margin-bottom: 1rem;
}

/* Skills rendering layout styles */
.pred-skill {
    display: inline-block;
    background: #f1f5f9;
    color: #334155;
    padding: 0.25rem 0.5rem;
    margin-right: 0.4rem;
    margin-bottom: 0.4rem;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 500;
    border: 1px solid #cbd5e1;
}
.executive .pred-skill {
    display: block;
    margin-right: 0;
    margin-bottom: 0.5rem;
    border-radius: 4px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
}

/* CSS Print Media Formatting */
@media print {
    body, html {
        background: #ffffff !important;
        color: #000000 !important;
    }
    /* Hide all workspace layouts, headers and side controller panels */
    .navbar, footer, .btn, .builder-form-col, .preview-header-bar, .builder-header-bar {
        display: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .main-wrapper {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        display: block !important;
    }
    /* Set page paper canvas layout margins */
    .builder-container {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .builder-preview-col {
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .resume-paper {
        margin: 0 !important;
        padding: 40px !important;
        box-shadow: none !important;
        border: none !important;
        width: 100% !important;
        max-width: 100% !important;
        min-height: 100vh !important;
        background: #ffffff !important;
        color: #000000 !important;
    }
    .executive-left-pane {
        background: #f1f5f9 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

/* Responsive adjustment settings */
@media (max-width: 992px) {
    .builder-container {
        grid-template-columns: 1fr;
    }
    .builder-form-col {
        max-height: none;
    }
}
</style>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
