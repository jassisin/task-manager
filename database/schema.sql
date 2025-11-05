-- Task Manager Hub Database Schema
-- MySQL Database Setup for PHP + MySQL Version
-- Run this script in phpMyAdmin or MySQL command line

-- Create database
CREATE DATABASE IF NOT EXISTS task_manager_hub 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE task_manager_hub;

-- ====================================
-- 1. Users Table
-- ====================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    failed_login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_is_active (is_active),
    INDEX idx_last_login (last_login)
) ENGINE=InnoDB;

-- ====================================
-- 2. Personal Todos Table
-- ====================================
CREATE TABLE personal_todos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    text TEXT NOT NULL,
    completed BOOLEAN DEFAULT FALSE,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    due_date DATE NULL,
    reminder_datetime DATETIME NULL,
    reminder_shown BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_completed (completed),
    INDEX idx_due_date (due_date),
    INDEX idx_priority (priority),
    INDEX idx_reminder_datetime (reminder_datetime)
) ENGINE=InnoDB;

-- ====================================
-- 3. Team Tasks Table
-- ====================================
CREATE TABLE team_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    text TEXT NOT NULL,
    completed BOOLEAN DEFAULT FALSE,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    assignee ENUM('Goutam', 'Keerthana', 'Harmeet', 'Kunal', 'Vamsi', 'Other') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_assignee (assignee),
    INDEX idx_completed (completed),
    INDEX idx_priority (priority),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- ====================================
-- 4. Time Tracker Activities Table
-- ====================================
CREATE TABLE time_tracker_activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    activity_date DATE NOT NULL,
    category ENUM('meeting', 'coding', 'review', 'documentation', 'planning', 'learning', 'break', 'other') DEFAULT 'other',
    description TEXT,
    duration_minutes INT GENERATED ALWAYS AS (TIME_TO_SEC(TIMEDIFF(end_time, start_time)) / 60) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_activity_date (activity_date),
    INDEX idx_category (category),
    INDEX idx_duration (duration_minutes),
    INDEX idx_date_user (activity_date, user_id)
) ENGINE=InnoDB;

-- ====================================
-- 5. Notes Table
-- ====================================
CREATE TABLE notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_title (title),
    INDEX idx_created_at (created_at),
    FULLTEXT idx_content (title, content)
) ENGINE=InnoDB;

-- ====================================
-- 6. Quick Access Links Table
-- ====================================
CREATE TABLE quick_access_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50) NOT NULL,
    icon VARCHAR(100) NOT NULL,
    urls JSON NOT NULL,
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_category (category),
    INDEX idx_display_order (display_order),
    INDEX idx_is_active (is_active),
    INDEX idx_user_order (user_id, display_order)
) ENGINE=InnoDB;

-- ====================================
-- 7. User Sessions Table (Optional)
-- ====================================
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB;

-- ====================================
-- Insert Default Quick Access Links
-- ====================================
INSERT INTO quick_access_links (title, description, category, icon, urls, display_order) VALUES
('Task Manager', 'Manage your personal tasks with priorities and reminders', 'productivity', 'fas fa-tasks', '[{"name": "Personal Tasks", "url": "todos.php"}]', 1),
('Team Tasks', 'Collaborate on team tasks and track assignments', 'productivity', 'fas fa-users', '[{"name": "Team Dashboard", "url": "team-tasks.php"}]', 2),
('Dev Environment', 'Development environment for Newfiwholesale applications', 'development', 'fas fa-code', '[{"name": "Main App", "url": "https://dev.newfiwholesale.com"}, {"name": "Admin Portal", "url": "https://dev.admin.newfiwholesale.com"}, {"name": "API Docs", "url": "https://dev.api.newfiwholesale.com/swagger"}]', 3),
('QA Environment', 'Quality assurance testing environment', 'development', 'fas fa-bug', '[{"name": "QA App", "url": "https://qa.newfiwholesale.com"}, {"name": "QA Admin", "url": "https://qa.admin.newfiwholesale.com"}, {"name": "Test Reports", "url": "https://qa.reports.newfiwholesale.com"}]', 4),
('UAT Environment', 'User acceptance testing environment', 'development', 'fas fa-user-check', '[{"name": "UAT App", "url": "https://uat.newfiwholesale.com"}, {"name": "UAT Admin", "url": "https://uat.admin.newfiwholesale.com"}, {"name": "UAT Database", "url": "https://uat.db.newfiwholesale.com"}]', 5),
('Prod Environment', 'Production environment monitoring and access', 'cloud', 'fas fa-server', '[{"name": "Production App", "url": "https://newfiwholesale.com"}, {"name": "Admin Portal", "url": "https://admin.newfiwholesale.com"}, {"name": "Monitoring", "url": "https://monitoring.newfiwholesale.com"}]', 6),
('UI/UX', 'Design system and UI/UX resources', 'development', 'fas fa-paint-brush', '[{"name": "Design System", "url": "https://design.newfiwholesale.com"}, {"name": "Figma Workspace", "url": "https://figma.com/newfiwholesale"}, {"name": "Component Library", "url": "https://storybook.newfiwholesale.com"}]', 7),
('Localhost', 'Local development servers and services', 'development', 'fas fa-home', '[{"name": "Local App", "url": "http://localhost:9000"}, {"name": "Eureka Server", "url": "http://localhost:8761"}]', 8),
('Other Tasks', 'External task management and communication tools', 'productivity', 'fas fa-clipboard-list', '[{"name": "Jira Board", "url": "https://company.atlassian.net"}, {"name": "ServiceNow", "url": "https://company.service-now.com"}, {"name": "Tavant Mail", "url": "https://mail.tavant.com"}]', 9),
('AI Tools', 'Artificial intelligence and productivity assistants', 'productivity', 'fas fa-robot', '[{"name": "ChatGPT", "url": "https://chat.openai.com"}, {"name": "Claude", "url": "https://claude.ai"}, {"name": "Gemini", "url": "https://gemini.google.com"}, {"name": "GitHub Copilot", "url": "https://github.com/features/copilot"}, {"name": "Perplexity", "url": "https://perplexity.ai"}]', 10),
('Meetings', 'Video conferencing and meeting platforms', 'communication', 'fas fa-video', '[{"name": "Webex", "url": "https://webex.com"}, {"name": "Teams", "url": "https://teams.microsoft.com"}, {"name": "Google Meet", "url": "https://meet.google.com"}]', 11),
('Git Repositories', 'Source code repositories and version control', 'development', 'fab fa-git-alt', '[{"name": "GitLab", "url": "https://gitlab.com"}, {"name": "GitHub", "url": "https://github.com"}]', 12),
('Self Learning', 'Online learning platforms and educational resources', 'education', 'fas fa-graduation-cap', '[{"name": "Udemy", "url": "https://udemy.com"}, {"name": "Medium", "url": "https://medium.com"}]', 13),
('PDF Reader', 'Advanced PDF reader with highlighting and text-to-speech', 'productivity', 'fas fa-file-pdf', '[{"name": "Open PDF Reader", "url": "pdf-reader.html"}]', 14),
('Time Tracker', 'Track daily activities and generate time reports', 'productivity', 'fas fa-clock', '[{"name": "Time Tracker", "url": "time-tracker.php"}]', 15),
('Notes', 'Create and manage personal notes with CRUD operations', 'productivity', 'fas fa-sticky-note', '[{"name": "Notes Manager", "url": "notes.php"}]', 16),
('MLM', 'Meridian Link Mortgage application environments', 'development', 'fas fa-building', '[{"name": "Secure Environment", "url": "https://secure.meridianlink.com"}, {"name": "Beta Environment", "url": "https://beta.meridianlink.com"}]', 17);

-- ====================================
-- Create Test User (Optional)
-- ====================================
-- Password: 'TestUser123!' (hashed with PHP password_hash)
INSERT INTO users (username, email, password_hash, full_name) VALUES
('testuser', 'test@taskmanager.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Test User');

-- ====================================
-- Database Info Query
-- ====================================
SELECT 
    'Database created successfully!' as message,
    DATABASE() as current_database,
    VERSION() as mysql_version,
    NOW() as created_at;

-- Show all tables
SHOW TABLES;

-- Show table structures
DESCRIBE users;
DESCRIBE personal_todos;
DESCRIBE team_tasks;
DESCRIBE time_tracker_activities;
DESCRIBE notes;
DESCRIBE quick_access_links;