-- SQL Injection Educational Laboratory Database Initialization
-- Target Database: sqli_lab

CREATE DATABASE IF NOT EXISTS sqli_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sqli_lab;

-- -----------------------------------------------------------------------------
-- Table 1: students (Numeric SQLi target)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS students;
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    department VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO students (id, name, email, department) VALUES
(1, 'Ahmed Benali', 'ahmed.benali@lab.edu', 'Computer Science'),
(2, 'Sara Mansouri', 'sara.mansouri@lab.edu', 'Cyber Security'),
(3, 'Yacine Bouziane', 'yacine.bouziane@lab.edu', 'Software Engineering'),
(4, 'Fatima Zahra', 'fatima.zahra@lab.edu', 'Data Science & AI'),
(5, 'Karim Benaissa', 'karim.benaissa@lab.edu', 'Network Infrastructure'),
(6, 'Meriem Hadj', 'meriem.hadj@lab.edu', 'Information Systems'),
(7, 'Bilal Meziane', 'bilal.meziane@lab.edu', 'Computer Vision'),
(8, 'Noura Khelifi', 'noura.khelifi@lab.edu', 'Applied Cryptography');

-- -----------------------------------------------------------------------------
-- Table 2: users (Authentication bypass & credential extraction target)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_plain VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Note: password_hash values generated via PHP password_hash(..., PASSWORD_BCRYPT)
INSERT INTO users (id, username, password_plain, password_hash, role) VALUES
(1, 'admin', 'AdminPass2026!', '$2y$12$QDYMefz5thSSdll8/MwAc.6JjA72AMvX7c1qWWkbTScjDNhhWESUK', 'administrator'),
(2, 'sara_sec', 'SaraSecurity2026!', '$2y$12$pYqyn471ixp50hn8oaLt1uOcph3z/Xgu6JMe3GFRY8GQ0oI/zPXCO', 'security_auditor'),
(3, 'ahmed_student', 'StudentPass2026!', '$2y$12$0GR9nbXkO/JdMAY6PQRFc.rhl8MScP58yLLCKmwmsyXPGjZQOsImW', 'student'),
(4, 'guest_user', 'GuestPass2026!', '$2y$12$PDw2T9hhTwYYIcuvWNjoJ.GAlHvSUE/DYH1PIJO.Na4aP9go22ZwW', 'guest');

-- -----------------------------------------------------------------------------
-- Table 3: products (UNION, Error, Blind, and ORDER BY targets)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS products;
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT NOT NULL,
    in_stock TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO products (id, category_id, name, price, description, in_stock) VALUES
(1, 1, 'Web Application Security Handbook', 49.99, 'Comprehensive guide to modern web application vulnerability analysis and defense.', 1),
(2, 1, 'Network Packet Inspection Architecture', 39.50, 'Deep dive into stateful packet analysis, Wireshark filters, and protocol dissection.', 1),
(3, 1, 'Practical Cryptography Protocols', 44.00, 'Implementation details of symmetric ciphers, asymmetric signing, and TLS 1.3 handshakes.', 1),
(4, 1, 'Binary Exploitation Fundamentals', 54.00, 'Memory corruption fundamentals, stack overflows, and ROP chain constructions.', 1),
(5, 2, 'Hardware Security Key YubiAuth Pro', 55.00, 'FIDO2 and U2F compliant hardware authentication token with NFC support.', 1),
(6, 2, 'Portable Wi-Fi Packet Analyzer', 129.99, 'Compact field device for 802.11 frame capture and spectrum inspection.', 1),
(7, 2, 'Dual-Port Gigabit Network Tap', 89.00, 'Passive copper network tap for non-intrusive traffic monitoring.', 1),
(8, 2, 'USB Forensic Data Blocker', 29.99, 'Hardware write-blocker ensuring forensic integrity during drive acquisition.', 1),
(9, 3, 'Enterprise Vulnerability Scanner License', 499.00, 'Automated DAST and network port scanning engine with reporting API.', 1),
(10, 3, 'Cloud Sandbox Virtual Cluster', 199.50, 'Isolated virtualization environment for detonation of untrusted payloads.', 1),
(11, 3, 'Automated DAST Assessment Suite', 299.00, 'Continuous dynamic security testing tool for CI/CD pipelines.', 1),
(12, 3, 'Web Application Firewall Rule Pack', 149.00, 'Production-grade WAF ruleset targeting OWASP Top 10 web injection vectors.', 1);

-- -----------------------------------------------------------------------------
-- Dedicated Application User Least Privileges
-- The application runs under 'sqli_user' with strictly SELECT permission.
-- Administrative, file, and schema-altering privileges are explicitly revoked.
-- -----------------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'sqli_user'@'%' IDENTIFIED BY 'sqli_password_2026';
REVOKE ALL PRIVILEGES ON sqli_lab.* FROM 'sqli_user'@'%';
GRANT SELECT ON sqli_lab.* TO 'sqli_user'@'%';
FLUSH PRIVILEGES;
