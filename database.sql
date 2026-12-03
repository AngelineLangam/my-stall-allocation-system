-- database.sql
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS stalls;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('market_office','vendor') NOT NULL DEFAULT 'vendor',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE stalls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section VARCHAR(10) NOT NULL,
    size ENUM('small','medium','large') NOT NULL,
    fee_per_day DECIMAL(10,2) NOT NULL,
    status ENUM('open','taken','maintenance') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    stall_id INT NOT NULL,
    days INT NOT NULL DEFAULT 1,
    total_fee DECIMAL(10,2) NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_app_per_vendor (vendor_id),
    CONSTRAINT fk_app_vendor FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_app_stall  FOREIGN KEY (stall_id)  REFERENCES stalls(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pay_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Passwords for all users below are: password123
INSERT INTO users (name, email, password_hash, role) VALUES
('Market Office Admin', 'admin@tiangelumina.com', '$2y$10$zlNJYsU3FRMHgO4TyJzUr.JvF6enpHGrYhh8X/obaTR2wYWXyFwaC', 'market_office'),
('Vendor Angeline',      'angeline@tiangelumina.com', '$2y$10$zlNJYsU3FRMHgO4TyJzUr.JvF6enpHGrYhh8X/obaTR2wYWXyFwaC', 'vendor'),
('Vendor Harvey',        'harvey@tiangelumina.com', '$2y$10$zlNJYsU3FRMHgO4TyJzUr.JvF6enpHGrYhh8X/obaTR2wYWXyFwaC', 'vendor');

INSERT INTO stalls (section, size, fee_per_day, status) VALUES
('A','small',  150.00,'open'),
('A','small',  150.00,'open'),
('A','medium', 250.00,'open'),
('B','medium', 250.00,'open'),
('B','large',  400.00,'open'),
('B','large',  400.00,'maintenance'),
('C','small',  150.00,'open'),
('C','medium', 250.00,'open'),
('C','large',  400.00,'open'),
('D','small',  150.00,'open'),
('D','medium', 250.00,'open'),
('D','large',  400.00,'open');