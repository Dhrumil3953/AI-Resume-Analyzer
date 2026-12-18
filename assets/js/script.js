/**
 * CVInsight - Client Side Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Menu Toggling
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileNavMenu = document.getElementById('mobileNavMenu');
    
    if (mobileMenuBtn && mobileNavMenu) {
        mobileMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = mobileNavMenu.style.display === 'block';
            mobileNavMenu.style.display = isOpen ? 'none' : 'block';
            mobileMenuBtn.innerHTML = isOpen ? '<i class="fa-solid fa-bars"></i>' : '<i class="fa-solid fa-xmark"></i>';
        });
        
        // Close menu clicked outside
        document.addEventListener('click', (e) => {
            if (!mobileNavMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                mobileNavMenu.style.display = 'none';
                mobileMenuBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
            }
        });
    }

    // 2. Drag & Drop File Upload Handler
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('resumeFile');
    const fileDetails = document.getElementById('fileDetails');
    const selectedFileName = document.getElementById('selectedFileName');
    
    if (dropzone && fileInput) {
        // Highlight drop zone
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            }, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            }, false);
        });
        
        // Handle dropped files
        dropzone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length > 0) {
                fileInput.files = files;
                updateFileDetails(files[0]);
            }
        });
        
        // Standard file input selection
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                updateFileDetails(fileInput.files[0]);
            }
        });
        
        // Trigger file input click on dropzone click
        dropzone.addEventListener('click', () => {
            fileInput.click();
        });
    }
    
    function updateFileDetails(file) {
        if (!fileDetails || !selectedFileName) return;
        
        const name = file.name;
        const extension = name.substring(name.lastIndexOf('.')).toLowerCase();
        
        if (extension === '.pdf' || extension === '.txt' || extension === '.docx') {
            selectedFileName.textContent = `${name} (${(file.size / 1024).toFixed(1)} KB)`;
            fileDetails.style.display = 'inline-block';
        } else {
            alert('Wrong file format. Only PDF, DOCX, and TXT files are accepted.');
            fileInput.value = '';
            fileDetails.style.display = 'none';
        }
    }

    // 3. Conic Score Animation
    const gauge = document.getElementById('circularGauge');
    if (gauge) {
        const targetScore = parseFloat(gauge.getAttribute('data-score')) || 0;
        let currentScore = 0;
        
        // Set colors based on score value
        let scoreColor = '#ef4444'; // Red
        if (targetScore >= 50 && targetScore < 75) {
            scoreColor = '#f59e0b'; // Orange/Yellow
        } else if (targetScore >= 75) {
            scoreColor = '#10b981'; // Green
        }
        
        gauge.style.setProperty('--score-color', scoreColor);
        
        const animateGauge = () => {
            if (currentScore < targetScore) {
                currentScore += Math.min(1.5, targetScore - currentScore);
                gauge.style.setProperty('--score-val', currentScore);
                requestAnimationFrame(animateGauge);
            } else {
                gauge.style.setProperty('--score-val', targetScore);
            }
        };
        
        // Trigger animation after brief delay
        setTimeout(animateGauge, 300);
    }
});
