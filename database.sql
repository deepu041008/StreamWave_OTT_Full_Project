CREATE DATABASE IF NOT EXISTS streamwave_ott CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE streamwave_ott;

CREATE TABLE IF NOT EXISTS users (
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS subscription_plans (
 plan_id INT AUTO_INCREMENT PRIMARY KEY,
 plan_name VARCHAR(30) NOT NULL UNIQUE,
 price DECIMAL(10,2) NOT NULL,
 duration_days INT NOT NULL DEFAULT 30,
 max_devices INT NOT NULL,
 video_quality VARCHAR(30) NOT NULL,
 description VARCHAR(255) NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS subscriptions (
 subscription_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 plan_id INT NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NOT NULL,
 status ENUM('Active','Cancelled','Expired','Pending') NOT NULL DEFAULT 'Active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_subscription_user FOREIGN KEY(user_id) REFERENCES users(user_id),
 CONSTRAINT fk_subscription_plan FOREIGN KEY(plan_id) REFERENCES subscription_plans(plan_id),
 INDEX idx_user_status(user_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
 payment_id INT AUTO_INCREMENT PRIMARY KEY,
 subscription_id INT NOT NULL,
 user_id INT NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 payment_method VARCHAR(40) NOT NULL DEFAULT 'Demo',
 transaction_ref VARCHAR(80) NOT NULL UNIQUE,
 payment_status ENUM('Successful','Failed','Pending','Refunded') NOT NULL DEFAULT 'Successful',
 payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_payment_subscription FOREIGN KEY(subscription_id) REFERENCES subscriptions(subscription_id),
 CONSTRAINT fk_payment_user FOREIGN KEY(user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices (
 invoice_id INT AUTO_INCREMENT PRIMARY KEY,
 payment_id INT NOT NULL UNIQUE,
 invoice_number VARCHAR(40) NOT NULL UNIQUE,
 issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_invoice_payment FOREIGN KEY(payment_id) REFERENCES payments(payment_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO subscription_plans(plan_name,price,duration_days,max_devices,video_quality,description) VALUES
('Mobile',99,30,1,'HD','Watch on one mobile device'),
('Standard',199,30,2,'Full HD','Watch on two supported devices'),
('Premium',399,30,4,'4K + HDR','Watch on four devices with downloads');
