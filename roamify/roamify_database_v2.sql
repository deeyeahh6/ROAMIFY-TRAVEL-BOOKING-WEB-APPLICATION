-- ============================================
-- ROAMIFY DATABASE — FULL SETUP (v2)
-- Includes mytrips support
-- Import this file in phpMyAdmin
-- ============================================

CREATE DATABASE IF NOT EXISTS roamify_db;
USE roamify_db;

-- -----------------------------------------------
-- TABLE 1: bookings
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100) NOT NULL,
    phone        VARCHAR(15)  NOT NULL,
    destination  VARCHAR(100) NOT NULL,
    num_people   INT          NOT NULL,
    booking_date TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    status       ENUM('pending','confirmed','cancelled') DEFAULT 'pending'
);

-- -----------------------------------------------
-- TABLE 2: otp_logs  (shared by booking + mytrips)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS otp_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    phone       VARCHAR(15) NOT NULL,
    otp_code    VARCHAR(6)  NOT NULL,
    created_at  TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    is_verified TINYINT(1)  DEFAULT 0
);

-- -----------------------------------------------
-- TABLE 3: destinations
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS destinations (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    location    VARCHAR(150),
    duration    VARCHAR(50),
    tour_type   VARCHAR(50),
    price_inr   DECIMAL(10,2),
    image_path  VARCHAR(255)
);

-- -----------------------------------------------
-- SAMPLE DATA: destinations
-- -----------------------------------------------
INSERT INTO destinations (name, location, duration, tour_type, price_inr, image_path) VALUES
('AUSTRALIA',   'Sydney, Melbourne',        '7 Nights 8 Days', 'Adventure Tour',  120000.00, 'images/australia.webp'),
('BALI',        'Bali, Indonesia',          '4 Nights 5 Days', 'Leisure Trip',     45000.00, 'images/bali.jpeg'),
('CHINA',       'Beijing, Shanghai',        '6 Nights 7 Days', 'City Tour',        75000.00, 'images/china.jpeg'),
('DUBAI',       'Dubai, Abu Dhabi (UAE)',   '5 Nights 6 Days', 'City Tour',        89999.00, 'images/dubai.webp'),
('GERMANY',     'Berlin, Munich',           '5 Nights 6 Days', 'Euro Tour',        95000.00, 'images/germany.jpeg'),
('ITALY',       'Rome, Venice',             '5 Nights 6 Days', 'Euro Tour',        98000.00, 'images/italy.jpeg'),
('MALDIVES',    'Maldives, Indian Ocean',   '6 Nights 7 Days', 'Leisure Trip',     99999.00, 'images/maldives.jpg'),
('PARIS',       'Paris, France',            '4 Nights 5 Days', 'Romantic Tour',    85000.00, 'images/paris.jpeg'),
('SWITZERLAND', 'Zurich, Lucerne',          '6 Nights 7 Days', 'Euro Tour',       170999.00, 'images/Switzerland.webp'),
('SRI LANKA',   'Colombo, Sigiriya',        '5 Nights 6 Days', 'Heritage Tour',    42000.00, 'images/srilanka.jpeg'),
('THAILAND',    'Bangkok, Chiang Mai',      '5 Nights 6 Days', 'City & Culture',   55000.00, 'images/thailand.jpeg'),
('USA',         'New York, Los Angeles',    '8 Nights 9 Days', 'Adventure Tour',  195000.00, 'images/usa.jpeg');

-- -----------------------------------------------
-- USEFUL ADMIN QUERIES
-- -----------------------------------------------

-- View all bookings with destination details:
-- SELECT b.id, b.name, b.phone, b.destination, b.num_people, b.status, b.booking_date,
--        d.price_inr, (d.price_inr * b.num_people) AS total_cost
-- FROM bookings b
-- LEFT JOIN destinations d ON UPPER(d.name) = UPPER(b.destination)
-- ORDER BY b.booking_date DESC;

-- Confirm a booking:
-- UPDATE bookings SET status = 'confirmed' WHERE id = <booking_id>;

-- Cancel a booking:
-- UPDATE bookings SET status = 'cancelled' WHERE id = <booking_id>;
