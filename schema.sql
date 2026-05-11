-- Drop existing tables if they exist to ensure a fresh start
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS mou;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS colleges;
SET FOREIGN_KEY_CHECKS = 1;

-- Table for Colleges
CREATE TABLE colleges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    college_name VARCHAR(150) NOT NULL,
    address TEXT,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100) UNIQUE,
    logo_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for Users (Admin and College Users)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'college') DEFAULT 'college',
    college_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (college_id) REFERENCES colleges(id) ON DELETE CASCADE
);

-- Table for MOU Documents
CREATE TABLE mou (
    id INT AUTO_INCREMENT PRIMARY KEY,
    college_id INT NOT NULL,
    document_path VARCHAR(255) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('Active', 'Expired', 'Pending') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (college_id) REFERENCES colleges(id) ON DELETE CASCADE
);

-- Table for Events
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    college_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Rejected', 'Scheduled', 'Completed', 'Cancelled') DEFAULT 'Pending',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (college_id) REFERENCES colleges(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Initial Admin User (password: admin123)
INSERT INTO users (name, email, password, role) 
VALUES ('System Admin', 'admin@mousystem.com', '$2y$10$uwtLSgFx.DKQNAX/lDFajOLmg5DH1efqmt/ctwqtO5atHvOC4qOTe', 'admin');

-- Dummy Colleges (with specific IDs for consistency)
INSERT INTO colleges (id, college_name, address, contact_person, phone, email, created_at) VALUES
(1, 'ABC Institute of Technology', '123 Tech Park, Bangalore', 'Dr. John Doe', '9876543210', 'contact@abc.edu', NOW()),
(2, 'Marine Academic College', 'Coastal Road, Mumbai', 'Sarah Wilson', '9876543211', 'info@marine.edu', NOW()),
(3, 'Global Tech Institute', 'Knowledge City, Hyderabad', 'Michael Smith', '9876543212', 'admin@globaltech.edu', NOW());

-- Dummy College Users (password: password123)
-- Hash for 'password123': $2y$10$nb4kMI4AblLPgyhqdW.d0.h.bv6XrBZ6j9d33P7JUxh7ipF1K9kX2
INSERT INTO users (name, email, password, role, college_id) VALUES
('ABC College User', 'user@abc.edu', '$2y$10$nb4kMI4AblLPgyhqdW.d0.h.bv6XrBZ6j9d33P7JUxh7ipF1K9kX2', 'college', 1),
('Marine User', 'user@marine.edu', '$2y$10$nb4kMI4AblLPgyhqdW.d0.h.bv6XrBZ6j9d33P7JUxh7ipF1K9kX2', 'college', 2);

-- Dummy MOUs
INSERT INTO mou (college_id, document_path, start_date, end_date, status) VALUES
(1, 'abc_mou_2024.pdf', '2024-01-01', '2025-01-01', 'Active'),
(2, 'marine_agreement_v2.pdf', '2023-06-15', '2024-06-15', 'Active'),
(3, 'global_tech_mou.pdf', '2024-03-01', '2026-03-01', 'Active');

-- Dummy Events
INSERT INTO events (college_id, title, description, event_date, status, created_by) VALUES
(1, 'Annual Partnership Review', 'Review of IT internship placements.', '2024-10-14 10:00:00', 'Pending', 1),
(2, 'New Department Orientation', 'Orientation for Marine Bio department.', '2024-10-21 09:00:00', 'Pending', 1),
(1, 'Quarterly Stakeholder Meeting', 'Quarterly sync-up.', '2024-10-25 11:00:00', 'Pending', 1);

-- Table for Event Listings (admin-created events for colleges to book)
CREATE TABLE event_listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    location VARCHAR(255),
    max_seats INT DEFAULT 0,
    booked_seats INT DEFAULT 0,
    category ENUM('Workshop','Seminar','Conference','Meetup','Training','Other') DEFAULT 'Other',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Table for Event Bookings
CREATE TABLE event_bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_listing_id INT NOT NULL,
    college_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('Booked','Cancelled') DEFAULT 'Booked',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_listing_id) REFERENCES event_listings(id) ON DELETE CASCADE,
    FOREIGN KEY (college_id) REFERENCES colleges(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_booking (event_listing_id, college_id)
);
