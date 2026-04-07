-- Drop database if exists (clean slate)
DROP DATABASE IF EXISTS election_system;
CREATE DATABASE election_system;
USE election_system;

-- =====================================================
-- ELECTIONS TABLE (10 columns)
-- =====================================================
CREATE TABLE elections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    election_type VARCHAR(50) NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('upcoming', 'active', 'completed', 'cancelled') DEFAULT 'upcoming',
    max_voters INT DEFAULT NULL,
    location VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- VOTERS TABLE (18 columns)
-- =====================================================
CREATE TABLE voters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id VARCHAR(50) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    date_of_birth DATE NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    address TEXT,
    city VARCHAR(100),
    province VARCHAR(50),
    zip_code VARCHAR(20),
    precinct_number VARCHAR(50),
    registration_date DATE NOT NULL,
    has_voted BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- CANDIDATES TABLE (16 columns)
-- =====================================================
CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    candidate_number INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    party_affiliation VARCHAR(100),
    party_color VARCHAR(20),
    position VARCHAR(100) NOT NULL,
    platform TEXT,
    biography TEXT,
    photo_url VARCHAR(500),
    campaign_slogan VARCHAR(200),
    vote_count INT DEFAULT 0,
    status ENUM('active', 'disqualified', 'withdrawn') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- BALLOTS TABLE (10 columns)
-- =====================================================
CREATE TABLE ballots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ballot_number VARCHAR(50) UNIQUE NOT NULL,
    voter_id INT NOT NULL,
    election_id INT NOT NULL,
    candidate_id INT NOT NULL,
    position_voted VARCHAR(100) NOT NULL,
    voting_method ENUM('in_person', 'online', 'mail', 'early') DEFAULT 'online',
    ip_address VARCHAR(45),
    cast_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- ADD FOREIGN KEY CONSTRAINTS (after tables are created)
-- =====================================================
ALTER TABLE candidates 
ADD CONSTRAINT fk_candidates_election 
FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE;

ALTER TABLE ballots 
ADD CONSTRAINT fk_ballots_voter 
FOREIGN KEY (voter_id) REFERENCES voters(id) ON DELETE CASCADE;

ALTER TABLE ballots 
ADD CONSTRAINT fk_ballots_election 
FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE;

ALTER TABLE ballots 
ADD CONSTRAINT fk_ballots_candidate 
FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE;

-- =====================================================
-- ADD UNIQUE CONSTRAINTS
-- =====================================================
ALTER TABLE ballots 
ADD CONSTRAINT unique_vote 
UNIQUE (voter_id, election_id, position_voted);

ALTER TABLE candidates 
ADD CONSTRAINT unique_candidate_number 
UNIQUE (election_id, candidate_number);

-- =====================================================
-- ADD INDEXES FOR BETTER PERFORMANCE
-- =====================================================
CREATE INDEX idx_elections_status ON elections(status);
CREATE INDEX idx_elections_dates ON elections(start_date, end_date);
CREATE INDEX idx_voters_voter_id ON voters(voter_id);
CREATE INDEX idx_voters_email ON voters(email);
CREATE INDEX idx_voters_last_name ON voters(last_name);
CREATE INDEX idx_candidates_election ON candidates(election_id);
CREATE INDEX idx_candidates_position ON candidates(position);
CREATE INDEX idx_ballots_voter ON ballots(voter_id);
CREATE INDEX idx_ballots_election ON ballots(election_id);
CREATE INDEX idx_ballots_cast_date ON ballots(cast_at);

-- =====================================================
-- INSERT SAMPLE DATA
-- =====================================================

-- Insert Elections
INSERT INTO elections (title, description, election_type, start_date, end_date, status, max_voters, location) VALUES
('Student Council Election 2026', 'Annual election for student council officers', 'School', '2026-04-10 08:00:00', '2026-04-14 23:59:59', 'active', 500, 'University Campus'),
('Class Representative Election', 'Election for class representatives', 'Class', '2026-04-08 09:00:00', '2026-04-14 17:00:00', 'active', 300, 'Room 101'),
('Organization President Election', 'Election for student organization president', 'Organization', '2026-04-05 10:00:00', '2026-04-14 18:00:00', 'upcoming', 200, 'Student Center');

-- Insert VOTERS (13 people)
INSERT INTO voters (voter_id, first_name, last_name, middle_name, email, phone, date_of_birth, gender, address, city, province, zip_code, precinct_number, registration_date, has_voted) VALUES
('VOT2026001', 'Francis', 'Oldenaria', 'M', 'francis.oldenaria@student.edu', '09123456789', '2000-01-15', 'Male', '123 Main St', 'Cebu City', 'Cebu', '6000', 'PREC-001', '2026-04-01', FALSE),
('VOT2026002', 'Jarl', 'Sabillano', 'C', 'jarl.sabillano@student.edu', '09123456790', '2000-02-20', 'Male', '456 Oak Ave', 'Mandaue City', 'Cebu', '6014', 'PREC-002', '2026-04-01', FALSE),
('VOT2026003', 'Raymundo', 'Roquero', 'D', 'raymundo.roquero@student.edu', '09123456791', '2000-03-10', 'Male', '789 Pine Rd', 'Lapu-Lapu City', 'Cebu', '6015', 'PREC-003', '2026-04-01', FALSE),
('VOT2026004', 'Dwight', 'Yana', 'E', 'dwight.yana@student.edu', '09123456792', '2000-04-05', 'Male', '321 Elm St', 'Cebu City', 'Cebu', '6000', 'PREC-004', '2026-04-02', FALSE),
('VOT2026005', 'Rai', 'Patac', 'F', 'rai.patac@student.edu', '09123456793', '2000-05-12', 'Male', '654 Maple Dr', 'Mandaue City', 'Cebu', '6014', 'PREC-005', '2026-04-02', FALSE),
('VOT2026006', 'Ian', 'Mantahinay', 'G', 'ian.mantahinay@student.edu', '09123456794', '2000-06-18', 'Male', '987 Cedar Ln', 'Lapu-Lapu City', 'Cebu', '6015', 'PREC-006', '2026-04-03', FALSE),
('VOT2026007', 'Axl', 'Montuya', 'H', 'axl.montuya@student.edu', '09123456795', '2000-07-22', 'Male', '147 Birch St', 'Cebu City', 'Cebu', '6000', 'PREC-007', '2026-04-03', FALSE),
('VOT2026008', 'Elyn', 'Gumanid', 'I', 'elyn.gumanid@student.edu', '09123456796', '2000-08-30', 'Female', '258 Spruce Ave', 'Mandaue City', 'Cebu', '6014', 'PREC-008', '2026-04-04', FALSE),
('VOT2026009', 'Karen', 'Bancale', 'J', 'karen.bancale@student.edu', '09123456797', '2000-09-14', 'Female', '369 Willow Rd', 'Lapu-Lapu City', 'Cebu', '6015', 'PREC-009', '2026-04-04', FALSE),
('VOT2026010', 'Jessehr', 'Tan', 'K', 'jessehr.tan@student.edu', '09123456798', '2000-10-25', 'Male', '741 Ash St', 'Cebu City', 'Cebu', '6000', 'PREC-010', '2026-04-05', FALSE),
('VOT2026011', 'Patrick', 'Benablo', 'L', 'patrick.benablo@student.edu', '09123456799', '2000-11-03', 'Male', '852 Poplar Ave', 'Mandaue City', 'Cebu', '6014', 'PREC-011', '2026-04-05', FALSE),
('VOT2026012', 'Kyle', 'Elle', 'M', 'kyle.elle@student.edu', '09123456800', '2000-12-17', 'Male', '963 Fir Rd', 'Lapu-Lapu City', 'Cebu', '6015', 'PREC-012', '2026-04-06', FALSE),
('VOT2026013', 'LJ', 'Lumantas', 'N', 'lj.lumantas@student.edu', '09123456801', '2001-01-08', 'Male', '159 Palm St', 'Cebu City', 'Cebu', '6000', 'PREC-013', '2026-04-06', FALSE);

-- Insert CANDIDATES
INSERT INTO candidates (election_id, candidate_number, first_name, last_name, middle_name, party_affiliation, party_color, position, platform, campaign_slogan, biography, vote_count) VALUES
-- President Candidates (Election 1)
(1, 1, 'Francis', 'Oldenaria', 'M', 'Student Empowerment Party', '#3498db', 'President', 'Better facilities and student welfare', 'Boses ng Mag-aaral, Aksyon Agad!', '3rd year student leader with excellent track record', 0),
(1, 2, 'Jarl', 'Sabillano', 'C', 'United Students', '#2ecc71', 'President', 'Academic excellence and innovation', 'Sama-sama nating itaguyod ang kinabukasan!', 'Former class president and academic scholar', 0),

-- Vice President Candidates (Election 1)
(1, 3, 'Raymundo', 'Roquero', 'D', 'Student Empowerment Party', '#3498db', 'Vice President', 'Student services improvement', 'Serbisyong totoo para sa lahat!', 'Active in various student organizations', 0),
(1, 4, 'Dwight', 'Yana', 'E', 'United Students', '#2ecc71', 'Vice President', 'Sports and cultural development', 'Palakasan at kultura, pahusayin natin!', 'Varsity player and cultural committee head', 0),

-- Secretary Candidates (Election 1)
(1, 5, 'Rai', 'Patac', 'F', 'Independent', '#e74c3c', 'Secretary', 'Efficient documentation and communication', 'Maayos na komunikasyon, maunlad na samahan!', 'Organized and detail-oriented student leader', 0),

-- Treasurer Candidates (Election 1)
(1, 6, 'Ian', 'Mantahinay', 'G', 'Transparent Governance', '#f39c12', 'Treasurer', 'Financial transparency and accountability', 'Bawat piso, may resibo!', 'Accountancy student with financial management experience', 0),

-- Auditor Candidates (Election 1)
(1, 7, 'Axl', 'Montuya', 'H', 'Independent', '#9b59b6', 'Auditor', 'Proper fund monitoring and oversight', 'Tunay na tagapagbantay ng pondo!', 'Detail-oriented and committed to transparency', 0),

-- PIO Candidates (Election 1)
(1, 8, 'Elyn', 'Gumanid', 'I', 'Student Voice', '#1abc9c', 'Public Information Officer', 'Effective information dissemination', 'Impormasyon ay karapatan ng bawat isa!', 'Mass communication student and social media manager', 0),

-- Peace Officer Candidates (Election 1)
(1, 9, 'Karen', 'Bancale', 'J', 'Order and Peace', '#e67e22', 'Peace Officer', 'Classroom order and discipline', 'Kaayusan para sa lahat!', 'Criminology student with leadership skills', 0),

-- Business Manager Candidates (Election 1)
(1, 10, 'Jessehr', 'Tan', 'K', 'Progressive Students', '#27ae60', 'Business Manager', 'Project management and fundraising', 'Pera para sa proyekto, proyekto para sa estudyante!', 'Business administration student with event management experience', 0),

-- Class Representative Candidates (Election 2)
(2, 1, 'Patrick', 'Benablo', 'L', 'Class Unity', '#3498db', 'Class Representative', 'Better classroom environment', 'Isa para sa lahat, lahat para sa isa!', 'Dedicated and approachable class leader', 0),
(2, 2, 'Kyle', 'Elle', 'M', 'Academic Excellence', '#2ecc71', 'Class Representative', 'Focus on academic support', 'Edukasyon ang susi sa tagumpay!', 'Top student and peer tutor', 0),

-- Organization President Candidates (Election 3)
(3, 1, 'LJ', 'Lumantas', 'N', 'Youth for Progress', '#e74c3c', 'Organization President', 'Membership growth and activities', 'Muling pagbangon ng organisasyon!', 'Experienced organization officer and motivator', 0);

-- Insert sample ballots (votes cast)
INSERT INTO ballots (ballot_number, voter_id, election_id, candidate_id, position_voted, voting_method, ip_address) VALUES
('BALL2026001', 1, 1, 1, 'President', 'online', '192.168.1.1'),
('BALL2026002', 2, 1, 2, 'President', 'online', '192.168.1.2'),
('BALL2026003', 3, 1, 3, 'Vice President', 'online', '192.168.1.3'),
('BALL2026004', 4, 1, 5, 'Secretary', 'online', '192.168.1.4'),
('BALL2026005', 5, 1, 6, 'Treasurer', 'in_person', '192.168.1.5');

-- Update vote counts for candidates
UPDATE candidates SET vote_count = 1 WHERE id IN (1, 2, 3, 5, 6);

-- Update has_voted status for voters who cast ballots
UPDATE voters SET has_voted = TRUE WHERE id IN (1, 2, 3, 4, 5);

-- =====================================================
-- VERIFY DATA (optional - shows what was inserted)
-- =====================================================
SELECT 'Elections Table:' as '';
SELECT id, title, status FROM elections;

SELECT 'Voters Table:' as '';
SELECT voter_id, first_name, last_name, email FROM voters;

SELECT 'Candidates Table:' as '';
SELECT candidate_number, first_name, last_name, position, party_affiliation FROM candidates;

SELECT 'Ballots Table:' as '';
SELECT ballot_number, position_voted, voting_method FROM ballots;