USE tesda_alumni_db;

DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS reminders;
DROP TABLE IF EXISTS job_posts;
DROP TABLE IF EXISTS employment_records;
DROP TABLE IF EXISTS certificates;
DROP TABLE IF EXISTS alumni_profiles;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('alumni', 'admin', 'superadmin') NOT NULL DEFAULT 'alumni',
    is_active TINYINT(1) DEFAULT 1,
    email_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE alumni_profiles (
    profile_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    suffix VARCHAR(10),
    date_of_birth DATE,
    gender ENUM('Male', 'Female', 'Other'),
    contact_number VARCHAR(15),
    address TEXT,
    province VARCHAR(50) DEFAULT 'Aurora',
    city_municipality VARCHAR(50),
    barangay VARCHAR(50),
    
    course_completed VARCHAR(100),
    batch_year YEAR,
    graduation_date DATE,
    tesda_certificate_number VARCHAR(50),
    
    employment_status ENUM('Employed', 'Self-Employed', 'Unemployed', 'Student') DEFAULT 'Unemployed',
    profile_picture VARCHAR(255),
    
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_last_name (last_name),
    INDEX idx_course (course_completed),
    INDEX idx_batch_year (batch_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employment_records (
    employment_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    company_name VARCHAR(100),
    job_position VARCHAR(100),
    employment_type ENUM('Full-time', 'Part-time', 'Contract', 'Freelance', 'Self-Employed'),
    industry VARCHAR(50),
    monthly_salary_range VARCHAR(30),
    start_date DATE,
    end_date DATE NULL,
    is_current TINYINT(1) DEFAULT 0,
    job_description TEXT,
    company_address TEXT,
    related_to_training ENUM('Yes', 'No', 'Partially') DEFAULT 'No',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_current (is_current)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE certificates (
    certificate_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    certificate_type VARCHAR(50) NOT NULL,
    certificate_name VARCHAR(100) NOT NULL,
    issuing_authority VARCHAR(100),
    issue_date DATE,
    expiry_date DATE NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size INT,
    status ENUM('Active', 'Expired', 'Pending Renewal') DEFAULT 'Active',
    
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expiry_date (expiry_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reminders (
    reminder_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    certificate_id INT,
    reminder_type ENUM('Certificate Renewal', 'Document Update', 'Employment Status', 'General') DEFAULT 'General',
    subject VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    due_date DATE,
    is_read TINYINT(1) DEFAULT 0,
    sent_by INT,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (certificate_id) REFERENCES certificates(certificate_id) ON DELETE SET NULL,
    FOREIGN KEY (sent_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_due_date (due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE job_posts (
    job_id INT PRIMARY KEY AUTO_INCREMENT,
    posted_by INT NOT NULL,
    job_title VARCHAR(100) NOT NULL,
    company_name VARCHAR(100) NOT NULL,
    job_description TEXT,
    requirements TEXT,
    location VARCHAR(100),
    salary_range VARCHAR(50),
    employment_type ENUM('Full-time', 'Part-time', 'Contract', 'Freelance'),
    application_deadline DATE,
    contact_info VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (posted_by) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_is_active (is_active),
    INDEX idx_deadline (application_deadline)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_affected VARCHAR(50),
    record_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Default Superadmin Account
-- Password: Admin@123 (baguhin nyo na lang)

INSERT INTO users (email, password_hash, role, is_active, email_verified) 
VALUES ('superadmin@tesda.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin', 1, 1);

INSERT INTO users (email, password_hash, role, is_active, email_verified) 
VALUES ('admin@tesda.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 1);

CREATE VIEW employment_stats AS
SELECT 
    ap.employment_status,
    COUNT(*) as count,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM alumni_profiles), 2) as percentage
FROM alumni_profiles ap
GROUP BY ap.employment_status;

CREATE VIEW alumni_by_course AS
SELECT 
    course_completed,
    COUNT(*) as total_alumni,
    SUM(CASE WHEN employment_status = 'Employed' THEN 1 ELSE 0 END) as employed_count
FROM alumni_profiles
GROUP BY course_completed
ORDER BY total_alumni DESC;

SELECT 'Database schema created successfully!' AS Status;