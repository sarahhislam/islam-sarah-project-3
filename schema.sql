CREATE DATABASE IF NOT EXISTS project3;
USE project3;

DROP VIEW IF EXISTS slot_availability;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS timeslots;

CREATE TABLE timeslots (
    slot_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slot_label VARCHAR(100) NOT NULL UNIQUE,
    max_seats TINYINT UNSIGNED NOT NULL DEFAULT 6,
    CONSTRAINT chk_max_seats CHECK (max_seats > 0 AND max_seats <= 6)
) ENGINE=InnoDB;

CREATE TABLE students (
    student_id CHAR(8) PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    project_title VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone CHAR(12) NOT NULL,
    slot_id INT UNSIGNED NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_student_slot
        FOREIGN KEY (slot_id) REFERENCES timeslots(slot_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_student_id CHECK (student_id REGEXP '^[0-9]{8}$'),
    CONSTRAINT chk_first_name CHECK (first_name REGEXP '^[A-Za-z]+$'),
    CONSTRAINT chk_last_name CHECK (last_name REGEXP '^[A-Za-z]+$'),
    CONSTRAINT chk_phone CHECK (phone REGEXP '^[0-9]{3}-[0-9]{3}-[0-9]{4}$')
) ENGINE=InnoDB;

CREATE VIEW slot_availability AS
SELECT 
    t.slot_id,
    t.slot_label,
    t.max_seats,
    COUNT(s.student_id) AS booked_seats,
    (t.max_seats - COUNT(s.student_id)) AS remaining_seats
FROM timeslots t
LEFT JOIN students s ON t.slot_id = s.slot_id
GROUP BY t.slot_id, t.slot_label, t.max_seats
ORDER BY t.slot_id ASC;

INSERT INTO timeslots (slot_label, max_seats) VALUES
('4/19/2070, 6:00 PM - 7:00 PM', 6),
('4/19/2070, 7:00 PM - 8:00 PM', 6),
('4/19/2070, 8:00 PM - 9:00 PM', 6),
('4/20/2070, 6:00 PM - 7:00 PM', 6),
('4/20/2070, 7:00 PM - 8:00 PM', 6),
('4/20/2070, 8:00 PM - 9:00 PM', 6);