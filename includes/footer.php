<?php
// Determine path prefix for footer script imports
$current_uri = $_SERVER['REQUEST_URI'];
$is_nested = (strpos($current_uri, '/auth/') !== false);
$prefix = $is_nested ? '../' : './';
?>
    </main> <!-- Main Wrapper End -->
    
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-brand">
                <a href="<?php echo $prefix; ?>index.php" class="logo footer-logo">
                    <i class="fa-solid fa-brain-circuit logo-icon text-primary animate-pulse"></i>
                    <span class="logo-text">Resume<span class="gradient-text font-bold">Analyzer</span></span>
                </a>
                <p class="footer-tagline text-muted">Empowering your career strategy with state-of-the-art ATS auditing structures and real-time skill alignment checks.</p>
            </div>
            
            <div class="footer-grid">
                <div class="footer-column">
                    <h4 class="footer-title">Platform</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo $prefix; ?>dashboard.php">User Dashboard</a></li>
                        <li><a href="<?php echo $prefix; ?>upload.php">Resume Analyzer</a></li>
                        <li><a href="<?php echo $prefix; ?>job_description.php">Job Descriptions</a></li>
                        <li><a href="<?php echo $prefix; ?>templates.php">Resume Template</a></li>
                    </ul>
                </div>
                <!-- <div class="footer-column">
                    <h4 class="footer-title">Technology Stack</h4>
                    <ul class="footer-tag-list">
                        <li>PHP & MySQLi</li>
                        <li>MySQL</li>
                        <li>smalot/pdfparser</li>
                        <li>Vanilla CSS 3</li>
                        <li>Chart.js</li>
                    </ul>
                </div> -->
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="footer-copyright">
                &copy; <?php echo date('Y'); ?> ResumeAnalyzer. Advanced Agentic Resume Audits.
            </div>
            <div class="footer-meta">
                <span class="status-indicator online"></span> Active Session
            </div>
        </div>
    </footer>

    <!-- Chart.js CDN for interactive visualizations -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Core JavaScript -->
    <script src="<?php echo $prefix; ?>assets/js/script.js"></script>
</body>
</html>
