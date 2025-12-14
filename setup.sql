-- SmartJob Recommender System - Database Setup
-- Run this script in phpMyAdmin

-- Create Database
CREATE DATABASE IF NOT EXISTS smartjob_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartjob_db;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    experience_years INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- User Skills Table
CREATE TABLE IF NOT EXISTS user_skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    skill_name VARCHAR(50) NOT NULL,
    proficiency_level INT DEFAULT 5 CHECK (proficiency_level BETWEEN 1 AND 10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    UNIQUE KEY unique_user_skill (user_id, skill_name)
) ENGINE=InnoDB;

-- Jobs Table
CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    company VARCHAR(100) NOT NULL,
    description TEXT,
    required_skills TEXT NOT NULL,
    experience_required INT DEFAULT 0,
    salary_range VARCHAR(50),
    location VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_title (title),
    INDEX idx_company (company)
) ENGINE=InnoDB;

-- Recommendations Table
CREATE TABLE IF NOT EXISTS recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    job_id INT NOT NULL,
    match_score FLOAT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_match_score (match_score DESC),
    UNIQUE KEY unique_user_job (user_id, job_id)
) ENGINE=InnoDB;

-- Insert Sample Job Data
INSERT INTO jobs (title, company, description, required_skills, experience_required, salary_range, location) VALUES
('Junior PHP Developer', 'Tech Solutions Inc.', 'We are looking for a motivated junior developer with knowledge of PHP and MySQL. You will work on building web applications and maintaining existing systems. Great opportunity for fresh graduates!', 'PHP,MySQL,HTML,CSS', 1, '₱25,000 - ₱35,000', 'Manila'),

('Full Stack Developer', 'Digital Innovations', 'Experienced full stack developer needed for building complex web applications. Must be proficient in both frontend and backend technologies. Work with modern frameworks and cloud infrastructure.', 'PHP,JavaScript,MySQL,React', 3, '₱50,000 - ₱70,000', 'Makati'),

('Frontend Developer', 'Creative Agency', 'Join our creative team to build stunning user interfaces. You will work closely with designers to implement pixel-perfect designs. Experience with modern JavaScript frameworks required.', 'JavaScript,HTML,CSS,React', 2, '₱35,000 - ₱50,000', 'Quezon City'),

('Backend Developer', 'DataTech Corp', 'Build robust and scalable server-side applications. Work with RESTful APIs and microservices architecture. Experience with PHP frameworks and database optimization required.', 'PHP,MySQL,Laravel,API', 3, '₱45,000 - ₱65,000', 'BGC'),

('WordPress Developer', 'Web Studios', 'Customize and develop WordPress websites for various clients. Create custom themes and plugins. Must have strong PHP and WordPress development experience.', 'PHP,WordPress,MySQL,JavaScript', 1, '₱28,000 - ₱40,000', 'Pasig'),

('Python Developer', 'AI Solutions', 'Develop machine learning applications and data analysis tools. Work on AI projects using Python and modern ML frameworks. Great opportunity to work on cutting-edge technology.', 'Python,TensorFlow,MySQL,API', 2, '₱40,000 - ₱60,000', 'Alabang'),

('Mobile App Developer', 'AppCraft', 'Create cross-platform mobile applications using React Native. Build engaging user experiences for iOS and Android. Work with modern mobile development tools and practices.', 'JavaScript,React Native,Firebase', 2, '₱38,000 - ₱55,000', 'Ortigas'),

('DevOps Engineer', 'Cloud Systems', 'Manage cloud infrastructure and automate deployment processes. Work with Docker, Kubernetes, and CI/CD pipelines. Experience with AWS or Azure required.', 'Linux,Docker,AWS,Git', 3, '₱55,000 - ₱80,000', 'Manila'),

('UI/UX Designer', 'Design Hub', 'Design intuitive and beautiful user experiences. Create wireframes, prototypes, and high-fidelity mockups. Knowledge of HTML/CSS is a plus for better collaboration with developers.', 'Figma,HTML,CSS,JavaScript', 2, '₱32,000 - ₱48,000', 'Makati'),

('Database Administrator', 'Enterprise Systems', 'Maintain and optimize database systems for enterprise applications. Ensure data integrity, security, and performance. Experience with multiple database technologies required.', 'MySQL,PostgreSQL,MongoDB,SQL', 3, '₱48,000 - ₱70,000', 'BGC'),

('Node.js Developer', 'Startup Hub', 'Build scalable backend services using Node.js and Express. Work on microservices architecture and real-time applications. Experience with NoSQL databases preferred.', 'JavaScript,Node.js,MongoDB,API', 2, '₱42,000 - ₱58,000', 'Makati'),

('Data Analyst', 'Analytics Corp', 'Analyze business data and create insightful reports. Use SQL and Python for data manipulation and visualization. Help drive data-driven decisions across the organization.', 'Python,SQL,MySQL,Excel', 2, '₱35,000 - ₱50,000', 'Manila'),

('QA Engineer', 'Quality First', 'Ensure software quality through comprehensive testing. Write automated tests and perform manual testing. Work closely with development teams to improve product quality.', 'JavaScript,Selenium,API,MySQL', 2, '₱30,000 - ₱45,000', 'Quezon City'),

('Laravel Developer', 'PHP Experts', 'Develop enterprise applications using Laravel framework. Build RESTful APIs and integrate third-party services. Strong OOP knowledge and Laravel best practices required.', 'PHP,Laravel,MySQL,Vue', 2, '₱38,000 - ₱55,000', 'Pasig'),

('React Developer', 'Frontend Masters', 'Create modern web applications using React and Redux. Build reusable components and optimize application performance. Experience with TypeScript is a bonus.', 'JavaScript,React,Redux,HTML,CSS', 2, '₱40,000 - ₱60,000', 'BGC');

-- Display Success Message
SELECT 'Database setup completed successfully!' AS Message;
SELECT COUNT(*) AS 'Total Jobs Inserted' FROM jobs;

-- Show table structures
SHOW TABLES;

-- Useful Queries for Testing
-- SELECT * FROM users;
-- SELECT * FROM user_skills;
-- SELECT * FROM jobs;
-- SELECT * FROM recommendations;