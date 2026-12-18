<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-header animate-fade-in">
    <div>
        <h1>Resume <span class="gradient-text font-bold">Templates</span></h1>
        <p class="text-muted">Choose a professional, ATS-optimized layout to build your winning CV in minutes.</p>
    </div>
</div>

<div class="templates-grid animate-fade-in" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top: 1.5rem; margin-bottom: 2rem;">
    <!-- Template Card 1 -->
    <div class="card template-card" style="display: flex; flex-direction: column; justify-content: space-between; padding: 1.5rem; border-radius: 16px; min-height: 480px; transition: transform 0.3s ease, border-color 0.3s ease;">
        <div>
            <!-- Template Mockup Preview Box -->
            <div class="template-preview-box" style="height: 220px; border-radius: 8px; background: #0f172a; border: 1px dashed var(--border); overflow: hidden; display: flex; flex-direction: column; padding: 1.5rem; margin-bottom: 1.25rem; position: relative;">
                <div style="border-bottom: 2px solid #3b82f6; padding-bottom: 0.5rem; margin-bottom: 0.75rem;">
                    <div style="height: 12px; width: 45%; background: var(--text-muted); border-radius: 3px; margin-bottom: 5px;"></div>
                    <div style="height: 8px; width: 30%; background: #64748b; border-radius: 2px;"></div>
                </div>
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <div style="height: 6px; width: 90%; background: #334155; border-radius: 2px;"></div>
                    <div style="height: 6px; width: 85%; background: #334155; border-radius: 2px;"></div>
                    <div style="height: 6px; width: 40%; background: #334155; border-radius: 2px;"></div>
                </div>
                <div style="margin-top: 1rem;">
                    <div style="height: 8px; width: 50%; background: var(--text-muted); border-radius: 2px; margin-bottom: 6px;"></div>
                    <div style="height: 6px; width: 80%; background: #334155; border-radius: 2px;"></div>
                </div>
            </div>
            
            <span class="badge badge-user" style="font-size: 0.75rem; text-transform: uppercase; margin-bottom: 0.5rem;">ATS Clean</span>
            <h3 style="margin: 0.25rem 0 0.5rem 0; font-family: var(--font-heading);">The ATS Scholar</h3>
            <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 1.5rem; line-height: 1.5;">Minimalist, single-column design. Highly optimized for automatic reading systems, machine scanning, and simple parsed keywords.</p>
        </div>
        <a href="customize_template.php?template=scholar" class="btn btn-primary" style="width: 100%; text-align: center; justify-content: center;">
            Use Template <i class="fa-solid fa-pencil" style="margin-left: 0.5rem;"></i>
        </a>
    </div>

    <!-- Template Card 2 -->
    <div class="card template-card" style="display: flex; flex-direction: column; justify-content: space-between; padding: 1.5rem; border-radius: 16px; min-height: 480px; transition: transform 0.3s ease, border-color 0.3s ease;">
        <div>
            <!-- Template Mockup Preview Box -->
            <div class="template-preview-box" style="height: 220px; border-radius: 8px; background: #0f172a; border: 1px dashed var(--border); overflow: hidden; display: flex; padding: 1.25rem; gap: 1rem; margin-bottom: 1.25rem; position: relative;">
                <div style="width: 35%; border-right: 1px solid #334155; padding-right: 0.5rem;">
                    <div style="height: 12px; width: 80%; background: var(--text-muted); border-radius: 2px; margin-bottom: 10px;"></div>
                    <div style="height: 6px; width: 90%; background: #334155; border-radius: 2px; margin-bottom: 5px;"></div>
                    <div style="height: 6px; width: 70%; background: #334155; border-radius: 2px; margin-bottom: 15px;"></div>
                    
                    <div style="height: 8px; width: 60%; background: var(--text-muted); border-radius: 2px; margin-bottom: 5px;"></div>
                    <div style="height: 5px; width: 80%; background: #a855f7; border-radius: 2px; margin-bottom: 4px;"></div>
                    <div style="height: 5px; width: 60%; background: #a855f7; border-radius: 2px;"></div>
                </div>
                <div style="width: 65%; display: flex; flex-direction: column; gap: 6px;">
                    <div style="height: 14px; width: 60%; background: #64748b; border-radius: 2px; margin-bottom: 8px;"></div>
                    <div style="height: 6px; width: 100%; background: #334155; border-radius: 2px;"></div>
                    <div style="height: 6px; width: 95%; background: #334155; border-radius: 2px;"></div>
                    <div style="height: 6px; width: 40%; background: #334155; border-radius: 2px; margin-bottom: 12px;"></div>
                    
                    <div style="height: 8px; width: 50%; background: #64748b; border-radius: 2px; margin-bottom: 6px;"></div>
                    <div style="height: 6px; width: 100%; background: #334155; border-radius: 2px;"></div>
                </div>
            </div>
            
            <span class="badge badge-admin" style="font-size: 0.75rem; text-transform: uppercase; margin-bottom: 0.5rem;">Sleek split</span>
            <h3 style="margin: 0.25rem 0 0.5rem 0; font-family: var(--font-heading);">Modern Executive</h3>
            <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 1.5rem; line-height: 1.5;">Elegant double-column layout. Perfect for mid-to-senior profiles having detailed skill charts and contact links placed alongside.</p>
        </div>
        <a href="customize_template.php?template=executive" class="btn btn-primary" style="width: 100%; text-align: center; justify-content: center;">
            Use Template <i class="fa-solid fa-pencil" style="margin-left: 0.5rem;"></i>
        </a>
    </div>

    <!-- Template Card 3 -->
    <div class="card template-card" style="display: flex; flex-direction: column; justify-content: space-between; padding: 1.5rem; border-radius: 16px; min-height: 480px; transition: transform 0.3s ease, border-color 0.3s ease;">
        <div>
            <!-- Template Mockup Preview Box -->
            <div class="template-preview-box" style="height: 220px; border-radius: 8px; background: #0f172a; border: 1px dashed var(--border); overflow: hidden; display: flex; flex-direction: column; padding: 1.25rem; margin-bottom: 1.25rem; position: relative;">
                <!-- Modern design color band at top -->
                <div style="position: absolute; top:0; left:0; right:0; height: 10px; background: linear-gradient(135deg, #6366f1, #a855f7);"></div>
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #1e293b; padding: 8px 0; margin-bottom: 10px;">
                    <div style="height: 12px; width: 35%; background: var(--text-muted); border-radius: 2px;"></div>
                    <div style="display: flex; gap: 4px;">
                        <div style="height: 6px; width: 10px; background: #6366f1; border-radius: 1px;"></div>
                        <div style="height: 6px; width: 10px; background: #3b82f6; border-radius: 1px;"></div>
                    </div>
                </div>
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <div style="height: 7px; width: 45%; background: #64748b; border-radius: 2px; margin-bottom: 4px;"></div>
                    <div style="height: 5px; width: 100%; background: #334155; border-radius: 1px;"></div>
                    <div style="height: 5px; width: 85%; background: #334155; border-radius: 1px;"></div>
                </div>
            </div>
            
            <span class="badge badge-danger" style="font-size: 0.75rem; text-transform: uppercase; margin-bottom: 0.5rem;">Creative highlight</span>
            <h3 style="margin: 0.25rem 0 0.5rem 0; font-family: var(--font-heading);">Creative Designer</h3>
            <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 1.5rem; line-height: 1.5;">Vibrant header band styling. Ideal for UI/UX designers, developers and writers seeking high-impact typography elements.</p>
        </div>
        <a href="customize_template.php?template=creative" class="btn btn-primary" style="width: 100%; text-align: center; justify-content: center;">
            Use Template <i class="fa-solid fa-pencil" style="margin-left: 0.5rem;"></i>
        </a>
    </div>
</div>

<style>
.template-card:hover {
    transform: translateY(-5px);
    border-color: var(--primary) !important;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.4);
}
.template-preview-box::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 60px;
    height: 65px;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 384 512' fill='%236366f1'%3E%3Cpath d='M0 64C0 28.7 28.7 0 64 0H224V128c0 17.7 14.3 32 32 32H384V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V64zm384 64H256V0L384 128z'/%3E%3C/svg%3E") no-repeat center;
    background-size: contain;
    opacity: 0.08;
}
</style>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
