-- Database setup for AI Resume Analyzer

CREATE DATABASE IF NOT EXISTS `ai_resume_analyzer` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ai_resume_analyzer`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(15) NOT NULL,
  `email` VARCHAR(40) NOT NULL UNIQUE,
  `password` VARCHAR(60) NOT NULL,
  `role` ENUM('user', 'admin') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Resumes Table
CREATE TABLE IF NOT EXISTS `resumes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `extracted_text` LONGTEXT NOT NULL,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Job Descriptions Table
CREATE TABLE IF NOT EXISTS `job_descriptions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` LONGTEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Skills Master Table
CREATE TABLE IF NOT EXISTS `skills_master` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `skill_name` VARCHAR(100) NOT NULL UNIQUE,
  `category` VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 5. Analysis Results Table
CREATE TABLE IF NOT EXISTS `analysis_results` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `resume_id` INT NOT NULL,
  `job_description_id` INT DEFAULT NULL,
  `match_score` DECIMAL(5,2) NOT NULL,
  `matched_skills` TEXT DEFAULT NULL,
  `missing_skills` TEXT DEFAULT NULL,
  `word_count` INT NOT NULL,
  `suggestions` TEXT DEFAULT NULL,
  `analyzed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`resume_id`) REFERENCES `resumes` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`job_description_id`) REFERENCES `job_descriptions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. Resume Skills Table (Many-to-Many)
CREATE TABLE IF NOT EXISTS `resume_skills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `resume_id` INT NOT NULL,
  `skill_id` INT NOT NULL,
  FOREIGN KEY (`resume_id`) REFERENCES `resumes` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`skill_id`) REFERENCES `skills_master` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Activity Logs Table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `action` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed Skills Master Table
INSERT INTO `skills_master` (`skill_name`, `category`) VALUES
-- Programming Languages
('PHP', 'Programming'),
('JavaScript', 'Programming'),
('TypeScript', 'Programming'),
('Python', 'Programming'),
('Java', 'Programming'),
('C++', 'Programming'),
('C#', 'Programming'),
('Ruby', 'Programming'),
('Go', 'Programming'),
('Rust', 'Programming'),
('Swift', 'Programming'),
('Kotlin', 'Programming'),
('SQL', 'Programming'),
('HTML', 'Programming'),
('CSS', 'Programming'),
('Bash', 'Programming'),

-- Frameworks & Libraries
('Laravel', 'Frameworks'),
('Symfony', 'Frameworks'),
('React', 'Frameworks'),
('Vue', 'Frameworks'),
('Angular', 'Frameworks'),
('Next.js', 'Frameworks'),
('Express', 'Frameworks'),
('Django', 'Frameworks'),
('Flask', 'Frameworks'),
('Spring Boot', 'Frameworks'),
('jQuery', 'Frameworks'),
('Bootstrap', 'Frameworks'),
('Tailwind CSS', 'Frameworks'),

-- Databases & Caching
('MySQL', 'Databases'),
('PostgreSQL', 'Databases'),
('MongoDB', 'Databases'),
('SQLite', 'Databases'),
('Redis', 'Databases'),
('Oracle', 'Databases'),
('DynamoDB', 'Databases'),
('Elasticsearch', 'Databases'),

-- Tools, Platforms & DevOps
('Git', 'Tools'),
('GitHub', 'Tools'),
('Docker', 'Tools'),
('Kubernetes', 'Tools'),
('AWS', 'Tools'),
('Azure', 'Tools'),
('Google Cloud', 'Tools'),
('CI/CD', 'Tools'),
('Nginx', 'Tools'),
('Apache', 'Tools'),
('Linux', 'Tools'),
('Jira', 'Tools'),

-- Soft Skills
('Communication', 'Soft Skill'),
('Leadership', 'Soft Skill'),
('Teamwork', 'Soft Skill'),
('Problem Solving', 'Soft Skill'),
('Agile', 'Soft Skill'),
('Scrum', 'Soft Skill'),
('Project Management', 'Soft Skill'),
('Critical Thinking', 'Soft Skill'),
('Adaptability', 'Soft Skill')
ON DUPLICATE KEY UPDATE `category` = VALUES(`category`);

-- 8. Create Job Roles Table
CREATE TABLE IF NOT EXISTS `job_roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_title` VARCHAR(100) NOT NULL UNIQUE,
  `job_description` TEXT,
  `experience_level` ENUM('Fresher', 'Junior', 'Mid', 'Senior') DEFAULT 'Fresher',
  `min_ats_score` DECIMAL(5,2) DEFAULT 70.00
) ENGINE=InnoDB;

-- 9. Create Job Required Skills Table
CREATE TABLE IF NOT EXISTS `job_required_skills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_role_id` INT NOT NULL,
  `skill_id` INT NOT NULL,
  FOREIGN KEY (`job_role_id`) REFERENCES `job_roles` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`skill_id`) REFERENCES `skills_master` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Create Courses Table (Linked by skill name for high reliability)
CREATE TABLE IF NOT EXISTS `courses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `skill_name` VARCHAR(100) NOT NULL,
  `course_name` VARCHAR(150) NOT NULL,
  `provider` VARCHAR(100) DEFAULT 'Coursera',
  `course_url` VARCHAR(500) NOT NULL,
  `difficulty` ENUM('Beginner', 'Intermediate', 'Advanced') DEFAULT 'Beginner',
  `is_free` TINYINT(1) DEFAULT 1,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- Seed Job Roles
INSERT IGNORE INTO `job_roles` (`id`, `job_title`, `job_description`, `experience_level`, `min_ats_score`) VALUES
(1, 'Full Stack Web Developer', 'Design and implement end-to-end web applications. Require strong understanding of server-side languages (PHP/Laravel), client-side javascript scripting (React/Vue/TypeScript) and database setup.', 'Junior', 75.00),
(2, 'Python Data Scientist', 'Build machine learning pipelines and perform core data engineering. Must write proficient Python, configure PostgreSQL and SQL queries, and manage cloud deployment environments.', 'Mid', 80.00),
(3, 'DevOps Cloud Engineer', 'Maintain server infrastructure, execute builds, automate code updates, and manage containers. Proficient with Docker, Kubernetes, AWS resources, Git workflows and Linux terminal CLI scripts.', 'Senior', 82.00);

-- Seed Job Required Skills (mapping job roles to skills_master table)
INSERT IGNORE INTO `job_required_skills` (`job_role_id`, `skill_id`)
SELECT 1, id FROM skills_master WHERE skill_name IN ('PHP', 'JavaScript', 'Laravel', 'React', 'MySQL', 'HTML', 'CSS', 'Git');

INSERT IGNORE INTO `job_required_skills` (`job_role_id`, `skill_id`)
SELECT 2, id FROM skills_master WHERE skill_name IN ('Python', 'SQL', 'PostgreSQL', 'AWS', 'Linux', 'Problem Solving');

INSERT IGNORE INTO `job_required_skills` (`job_role_id`, `skill_id`)
SELECT 3, id FROM skills_master WHERE skill_name IN ('Docker', 'Kubernetes', 'AWS', 'Git', 'CI/CD', 'Linux', 'Bash');

-- Seed Recommended Courses
INSERT IGNORE INTO `courses` (`skill_name`, `course_name`, `provider`, `course_url`, `difficulty`, `is_free`) VALUES
('PHP', 'PHP for Beginners: Build a CMS from Scratch', 'Udemy', 'https://www.udemy.com/course/php-for-beginners-build-a-cms-project/', 'Beginner', 0),
('PHP', 'Building Web Applications in PHP', 'Coursera', 'https://www.coursera.org/learn/web-applications-php', 'Beginner', 1),
('Laravel', 'Laravel 10 PHP Framework Tutorial', 'YouTube (FreeCodeCamp)', 'https://www.youtube.com/watch?v=MYyJ4PuL4pY', 'Intermediate', 1),
('React', 'Front-End Development with React', 'Coursera (Meta)', 'https://www.coursera.org/learn/html-css-javascript-react', 'Intermediate', 1),
('JavaScript', 'Modern JavaScript From The Beginning', 'Udemy', 'https://www.udemy.com/course/modern-javascript-from-the-beginning/', 'Beginner', 0),
('Python', 'Python for Everybody Specialization', 'Coursera (U-Michigan)', 'https://www.coursera.org/specializations/python', 'Beginner', 1),
('Docker', 'Docker and Kubernetes: The Complete Guide', 'Udemy', 'https://www.udemy.com/course/docker-and-kubernetes-the-complete-guide/', 'Intermediate', 0),
('Kubernetes', 'Introduction to Kubernetes', 'edX (Linux Foundation)', 'https://www.edx.org/learn/kubernetes/the-linux-foundation-introduction-to-kubernetes', 'Intermediate', 1),
('MySQL', 'SQL and Databases for Beginners', 'YouTube (FreeCodeCamp)', 'https://www.youtube.com/watch?v=HXV3zeQKqGY', 'Beginner', 1),
('AWS', 'AWS Certified Cloud Practitioner Training', 'Coursera', 'https://www.coursera.org/learn/aws-cloud-practitioner-essentials', 'Beginner', 1),
('Git', 'Version Control with Git', 'Coursera (Atlassian)', 'https://www.coursera.org/learn/version-control-with-git', 'Beginner', 1),
('TypeScript', 'Understanding TypeScript', 'Udemy', 'https://www.udemy.com/course/understanding-typescript/', 'Intermediate', 0),
('PostgreSQL', 'PostgreSQL BootCamp: Go From Beginner to Advanced', 'Udemy', 'https://www.udemy.com/course/postgresql-bootcamp/', 'Intermediate', 0);

