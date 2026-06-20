-- StyleSeat Salon Management System Database
-- Created for WAMP local development

CREATE DATABASE IF NOT EXISTS styleseat_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE styleseat_db;

-- ============================================================
-- USERS TABLE (Customers)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    gender ENUM('Male','Female','Other') DEFAULT 'Other',
    profile_pic VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB;

-- ============================================================
-- ADMIN TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin','admin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SERVICES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    duration INT NOT NULL COMMENT 'Duration in minutes',
    gst_percent DECIMAL(5,2) DEFAULT 18.00,
    image VARCHAR(255) DEFAULT 'service_default.png',
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- STAFF TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    phone VARCHAR(15),
    specialization VARCHAR(100),
    gender ENUM('Male','Female','Other') DEFAULT 'Other',
    photo VARCHAR(255) DEFAULT 'staff_default.png',
    experience INT DEFAULT 0 COMMENT 'Years of experience',
    salary DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('Active','Inactive','On Leave') DEFAULT 'Active',
    joined_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- STAFF SCHEDULES
-- ============================================================
CREATE TABLE IF NOT EXISTS staff_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available TINYINT(1) DEFAULT 1,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- APPOINTMENTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    staff_id INT,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    end_time TIME,
    status ENUM('Pending','Confirmed','Completed','Cancelled') DEFAULT 'Pending',
    notes TEXT,
    total_price DECIMAL(10,2),
    gst_amount DECIMAL(10,2),
    final_price DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- INVOICES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(20) UNIQUE NOT NULL,
    appointment_id INT,
    user_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    gst_percent DECIMAL(5,2) DEFAULT 18.00,
    gst_amount DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash','Card','UPI','Online') DEFAULT 'Cash',
    payment_status ENUM('Paid','Unpaid','Partial') DEFAULT 'Unpaid',
    notes TEXT,
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- PRODUCTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    cost_price DECIMAL(10,2) DEFAULT 0.00,
    stock INT DEFAULT 0,
    min_stock INT DEFAULT 5,
    unit VARCHAR(20) DEFAULT 'piece',
    image VARCHAR(255) DEFAULT 'product_default.png',
    gst_percent DECIMAL(5,2) DEFAULT 18.00,
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- PRODUCT SALES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS product_sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    gst_amount DECIMAL(10,2) DEFAULT 0.00,
    payment_method ENUM('Cash','Card','UPI','Online') DEFAULT 'Cash',
    sold_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- REVIEWS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    appointment_id INT,
    service_id INT,
    staff_id INT,
    rating INT CHECK(rating BETWEEN 1 AND 5),
    review_text TEXT,
    status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TIME SLOTS TABLE (Available slots per day)
-- ============================================================
CREATE TABLE IF NOT EXISTS time_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slot_time TIME NOT NULL,
    slot_label VARCHAR(20) NOT NULL,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================
-- INSERT DEFAULT ADMIN
-- ============================================================
INSERT INTO admins (name, email, password, role) VALUES 
('Super Admin', 'admin@gmail.com', 'admin', 'superadmin');

-- ============================================================
-- INSERT DEFAULT TIME SLOTS
-- ============================================================
INSERT INTO time_slots (slot_time, slot_label) VALUES
('09:00:00', '09:00 AM'),
('09:30:00', '09:30 AM'),
('10:00:00', '10:00 AM'),
('10:30:00', '10:30 AM'),
('11:00:00', '11:00 AM'),
('11:30:00', '11:30 AM'),
('12:00:00', '12:00 PM'),
('12:30:00', '12:30 PM'),
('13:00:00', '01:00 PM'),
('13:30:00', '01:30 PM'),
('14:00:00', '02:00 PM'),
('14:30:00', '02:30 PM'),
('15:00:00', '03:00 PM'),
('15:30:00', '03:30 PM'),
('16:00:00', '04:00 PM'),
('16:30:00', '04:30 PM'),
('17:00:00', '05:00 PM'),
('17:30:00', '05:30 PM'),
('18:00:00', '06:00 PM'),
('18:30:00', '06:30 PM'),
('19:00:00', '07:00 PM');

-- ============================================================
-- INSERT DEFAULT SERVICES
-- ============================================================
INSERT INTO services (name, category, description, price, duration, gst_percent) VALUES
('Haircut', 'Hair', 'Professional haircut and styling for all hair types. Includes wash, cut, and blow dry.', 250.00, 45, 18.00),
('Beard Styling', 'Grooming', 'Expert beard trimming, shaping, and styling with premium products.', 150.00, 30, 18.00),
('Facial', 'Skin', 'Deep cleansing facial with premium skincare products. Reduces acne and brightens skin.', 500.00, 60, 18.00),
('Hair Coloring', 'Hair', 'Full hair color treatment with global or highlight options. Includes conditioning treatment.', 1200.00, 120, 18.00),
('Spa', 'Wellness', 'Full body relaxation spa with aromatherapy. Includes massage and skin treatment.', 1500.00, 90, 18.00),
('Bridal Makeup', 'Makeup', 'Complete bridal makeover including hair styling, mehendi consultation, and full makeup.', 5000.00, 180, 18.00),
('Skin Care', 'Skin', 'Advanced skin care treatment with chemical peels, hydration, and anti-aging treatment.', 800.00, 75, 18.00);

-- ============================================================
-- INSERT DEFAULT STAFF
-- ============================================================
INSERT INTO staff (full_name, email, phone, specialization, gender, experience, salary, status, joined_date) VALUES
('Priya Sharma', 'priya@styleseat.com', '9876543210', 'Hair Styling, Coloring', 'Female', 5, 25000.00, 'Active', '2020-01-15'),
('Rahul Verma', 'rahul@styleseat.com', '9876543211', 'Haircut, Beard Styling', 'Male', 3, 20000.00, 'Active', '2021-06-01'),
('Ananya Patel', 'ananya@styleseat.com', '9876543212', 'Facial, Skin Care', 'Female', 4, 22000.00, 'Active', '2020-09-10'),
('Kavita Singh', 'kavita@styleseat.com', '9876543213', 'Bridal Makeup, Mehendi', 'Female', 7, 30000.00, 'Active', '2019-03-20'),
('Suresh Kumar', 'suresh@styleseat.com', '9876543214', 'Spa, Massage', 'Male', 6, 28000.00, 'Active', '2019-11-05');

-- ============================================================
-- INSERT STAFF SCHEDULES (Mon-Sat, 9AM - 7PM)
-- ============================================================
INSERT INTO staff_schedules (staff_id, day_of_week, start_time, end_time, is_available) VALUES
(1, 'Monday', '09:00:00', '19:00:00', 1),
(1, 'Tuesday', '09:00:00', '19:00:00', 1),
(1, 'Wednesday', '09:00:00', '19:00:00', 1),
(1, 'Thursday', '09:00:00', '19:00:00', 1),
(1, 'Friday', '09:00:00', '19:00:00', 1),
(1, 'Saturday', '09:00:00', '19:00:00', 1),
(2, 'Monday', '09:00:00', '19:00:00', 1),
(2, 'Tuesday', '09:00:00', '19:00:00', 1),
(2, 'Wednesday', '09:00:00', '19:00:00', 1),
(2, 'Thursday', '09:00:00', '19:00:00', 1),
(2, 'Friday', '09:00:00', '19:00:00', 1),
(2, 'Saturday', '09:00:00', '19:00:00', 1),
(3, 'Monday', '09:00:00', '19:00:00', 1),
(3, 'Tuesday', '09:00:00', '19:00:00', 1),
(3, 'Wednesday', '09:00:00', '19:00:00', 1),
(3, 'Thursday', '09:00:00', '19:00:00', 1),
(3, 'Friday', '09:00:00', '19:00:00', 1),
(3, 'Saturday', '09:00:00', '19:00:00', 1),
(4, 'Monday', '09:00:00', '19:00:00', 1),
(4, 'Tuesday', '09:00:00', '19:00:00', 1),
(4, 'Wednesday', '09:00:00', '19:00:00', 1),
(4, 'Thursday', '09:00:00', '19:00:00', 1),
(4, 'Friday', '09:00:00', '19:00:00', 1),
(4, 'Saturday', '09:00:00', '19:00:00', 1),
(5, 'Monday', '09:00:00', '19:00:00', 1),
(5, 'Tuesday', '09:00:00', '19:00:00', 1),
(5, 'Wednesday', '09:00:00', '19:00:00', 1),
(5, 'Thursday', '09:00:00', '19:00:00', 1),
(5, 'Friday', '09:00:00', '19:00:00', 1),
(5, 'Saturday', '09:00:00', '19:00:00', 1);

-- ============================================================
-- INSERT DEFAULT PRODUCTS
-- ============================================================
INSERT INTO products (name, category, description, price, cost_price, stock, min_stock, unit) VALUES
('Premium Shampoo', 'Shampoo', 'Sulfate-free premium shampoo for all hair types. 200ml bottle.', 350.00, 180.00, 50, 10, 'bottle'),
('Argan Hair Oil', 'Hair Oil', 'Pure argan oil infused hair oil for shine and strength. 100ml.', 450.00, 220.00, 35, 8, 'bottle'),
('Vitamin C Face Cream', 'Face Cream', 'Anti-aging face cream with Vitamin C and hyaluronic acid. 50g.', 600.00, 300.00, 40, 10, 'jar'),
('Matte Hair Gel', 'Hair Gel', 'Strong hold matte finish hair gel. 150g.', 280.00, 120.00, 60, 15, 'tube'),
('Complete Beard Kit', 'Beard Kit', 'Full beard grooming kit with oil, balm, comb, and scissors.', 899.00, 450.00, 25, 5, 'kit'),
('Keratin Conditioner', 'Hair Care', 'Deep conditioning keratin treatment for damaged hair. 300ml.', 520.00, 260.00, 30, 8, 'bottle'),
('Charcoal Face Mask', 'Skin Care', 'Deep pore cleansing activated charcoal mask. 100g.', 380.00, 180.00, 45, 10, 'pack');
