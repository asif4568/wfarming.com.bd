-- ============================================
-- W FARMING - DATABASE SCHEMA
-- Relational Database for Orders Management
-- MySQL / MariaDB Compatible
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS w_farming;
USE w_farming;

-- ============================================
-- USERS TABLE (Admin/Staff for CMS)
-- ============================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'manager', 'staff') DEFAULT 'staff',
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- CUSTOMERS TABLE
-- ============================================
CREATE TABLE customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    city VARCHAR(100),
    postcode VARCHAR(10),
    state VARCHAR(50),
    notes TEXT,
    total_orders INT DEFAULT 0,
    total_spent DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_phone (phone),
    INDEX idx_email (email)
);

-- ============================================
-- PRODUCT CATEGORIES TABLE
-- ============================================
CREATE TABLE product_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(10),
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- PRODUCTS TABLE
-- ============================================
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    short_description VARCHAR(255),
    price DECIMAL(10, 2) NOT NULL,
    unit VARCHAR(20) NOT NULL DEFAULT 'kg',
    min_order_qty DECIMAL(10, 2) DEFAULT 1.00,
    stock_status ENUM('in_stock', 'low_stock', 'out_of_stock', 'seasonal') DEFAULT 'in_stock',
    is_halal BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE RESTRICT,
    INDEX idx_category (category_id),
    INDEX idx_slug (slug)
);

-- ============================================
-- ORDERS TABLE
-- ============================================
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    order_type ENUM('fish', 'chicken', 'meat', 'mixed') NOT NULL,
    status ENUM('pending', 'confirmed', 'processing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    payment_method ENUM('cod', 'bank_transfer', 'online') DEFAULT 'cod',
    subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    delivery_fee DECIMAL(10, 2) DEFAULT 0.00,
    discount DECIMAL(10, 2) DEFAULT 0.00,
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    delivery_date DATE,
    delivery_time_slot VARCHAR(50),
    delivery_address TEXT NOT NULL,
    delivery_city VARCHAR(100),
    delivery_postcode VARCHAR(10),
    special_instructions TEXT,
    internal_notes TEXT,
    confirmed_by INT,
    confirmed_at DATETIME,
    delivered_at DATETIME,
    cancelled_at DATETIME,
    cancellation_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_order_number (order_number),
    INDEX idx_customer (customer_id),
    INDEX idx_status (status),
    INDEX idx_delivery_date (delivery_date),
    INDEX idx_created_at (created_at)
);

-- ============================================
-- ORDER ITEMS TABLE
-- ============================================
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    quantity DECIMAL(10, 2) NOT NULL,
    unit VARCHAR(20) NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    special_requests TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    INDEX idx_order (order_id)
);

-- ============================================
-- FARM VISITS / BOOKINGS TABLE
-- ============================================
CREATE TABLE farm_bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_number VARCHAR(20) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    experience_type ENUM('educational_tour', 'harvest_experience', 'family_day', 'wellness_retreat', 'school_group', 'corporate_group', 'custom') NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled', 'no_show') DEFAULT 'pending',
    visit_date DATE NOT NULL,
    visit_time TIME,
    num_adults INT DEFAULT 1,
    num_children INT DEFAULT 0,
    total_guests INT GENERATED ALWAYS AS (num_adults + num_children) STORED,
    price_per_person DECIMAL(10, 2) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_status ENUM('pending', 'deposit_paid', 'paid', 'refunded') DEFAULT 'pending',
    dietary_requirements TEXT,
    special_requests TEXT,
    internal_notes TEXT,
    confirmed_by INT,
    confirmed_at DATETIME,
    cancelled_at DATETIME,
    cancellation_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_booking_number (booking_number),
    INDEX idx_visit_date (visit_date),
    INDEX idx_status (status)
);

-- ============================================
-- EXPERIENCE TYPES TABLE (for pricing)
-- ============================================
CREATE TABLE experience_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    duration VARCHAR(50),
    price_adult DECIMAL(10, 2) NOT NULL,
    price_child DECIMAL(10, 2),
    min_guests INT DEFAULT 1,
    max_guests INT DEFAULT 30,
    includes TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- ORDER STATUS HISTORY TABLE
-- ============================================
CREATE TABLE order_status_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    old_status VARCHAR(20),
    new_status VARCHAR(20) NOT NULL,
    changed_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_order (order_id)
);

-- ============================================
-- SETTINGS TABLE (for CMS configuration)
-- ============================================
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
    description VARCHAR(255),
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================
-- NOTIFICATIONS TABLE
-- ============================================
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    type ENUM('order', 'booking', 'system', 'alert') NOT NULL,
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_unread (user_id, is_read)
);

-- ============================================
-- INSERT DEFAULT DATA
-- ============================================

-- Default Admin User (password: admin123 - change immediately!)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@wfarming.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Product Categories
INSERT INTO product_categories (name, slug, description, icon, display_order) VALUES
('Fresh Fish', 'fish', 'Sustainably sourced fish from our natural ponds', '🐟', 1),
('Free-Range Chicken', 'chicken', 'Humanely raised, antibiotic-free poultry', '🐔', 2),
('Halal Meat', 'meat', 'Grass-fed beef, goat, and lamb', '🥩', 3);

-- Fish Products
INSERT INTO products (category_id, name, slug, description, price, unit, min_order_qty) VALUES
(1, 'Tilapia', 'tilapia', 'Fresh, whole fish (500g - 800g)', 18.00, 'kg', 2),
(1, 'Catfish (Keli)', 'catfish', 'Farm-raised, cleaned (300g - 500g)', 15.00, 'kg', 2),
(1, 'Red Tilapia', 'red-tilapia', 'Premium quality (600g - 1kg)', 22.00, 'kg', 2),
(1, 'Patin', 'patin', 'River catfish, whole (800g - 1.5kg)', 20.00, 'kg', 2),
(1, 'Carp (Kap)', 'carp', 'Traditional favorite (500g - 1kg)', 16.00, 'kg', 2);

-- Chicken Products
INSERT INTO products (category_id, name, slug, description, price, unit, min_order_qty) VALUES
(2, 'Whole Kampung Chicken', 'kampung-chicken', 'Traditional free-range (1.2kg - 1.5kg)', 28.00, 'bird', 1),
(2, 'Whole Broiler Chicken', 'broiler-chicken', 'Farm-raised, cleaned (1.5kg - 2kg)', 22.00, 'bird', 1),
(2, 'Chicken Breast', 'chicken-breast', 'Boneless, skinless', 32.00, 'kg', 1),
(2, 'Chicken Thigh', 'chicken-thigh', 'Bone-in or boneless', 26.00, 'kg', 1),
(2, 'Chicken Wings', 'chicken-wings', 'Whole wings', 24.00, 'kg', 1),
(2, 'Chicken Drumsticks', 'chicken-drumsticks', 'Family pack', 22.00, 'kg', 1),
(2, 'Fresh Eggs (Kampung)', 'kampung-eggs', 'Free-range eggs (tray of 30)', 18.00, 'tray', 1);

-- Meat Products
INSERT INTO products (category_id, name, slug, description, price, unit, min_order_qty) VALUES
(3, 'Beef Tenderloin', 'beef-tenderloin', 'Premium cut, tender & lean', 85.00, 'kg', 1),
(3, 'Beef Ribeye', 'beef-ribeye', 'Well-marbled, rich flavor', 75.00, 'kg', 1),
(3, 'Beef Chuck', 'beef-chuck', 'Perfect for stews & rendang', 45.00, 'kg', 2),
(3, 'Minced Beef', 'minced-beef', 'Freshly ground, lean', 40.00, 'kg', 1),
(3, 'Beef Ribs', 'beef-ribs', 'Bone-in, great for BBQ', 55.00, 'kg', 2),
(3, 'Whole Goat', 'whole-goat', 'Cleaned, cut to preference (8-12kg)', 38.00, 'kg', 8),
(3, 'Goat Leg', 'goat-leg', 'Bone-in, perfect for roasting', 42.00, 'kg', 2),
(3, 'Goat Shoulder', 'goat-shoulder', 'Ideal for curry & slow cooking', 40.00, 'kg', 2),
(3, 'Lamb Leg', 'lamb-leg', 'Bone-in, tender & flavorful', 65.00, 'kg', 2),
(3, 'Lamb Chops', 'lamb-chops', 'Frenched rack style', 80.00, 'kg', 1),
(3, 'Lamb Shoulder', 'lamb-shoulder', 'Perfect for slow roasting', 55.00, 'kg', 2);

-- Experience Types
INSERT INTO experience_types (name, slug, description, duration, price_adult, price_child, max_guests, includes) VALUES
('Educational Farm Tour', 'educational-tour', 'Explore our entire operation with a guided tour', '2-3 hours', 45.00, 25.00, 30, 'Guided tour, Animal feeding, Fresh produce tasting'),
('Seasonal Harvest Experience', 'harvest-experience', 'Hands-on harvesting activities', 'Half day (4-5 hours)', 85.00, 45.00, 20, 'Harvesting activities, Take home produce, Farm lunch'),
('Family Farm Day', 'family-day', 'Perfect day out for the whole family', 'Full day (6-8 hours)', 120.00, 60.00, 25, 'Petting zoo, Kids activities, Picnic lunch, Pond fishing'),
('Wellness Retreat', 'wellness-retreat', 'Escape the city and reconnect with nature', 'Weekend (2 days)', 350.00, NULL, 15, 'Morning yoga, Meditation, Gardening workshop, Healthy meals'),
('School Group Visit', 'school-group', 'Educational programs for schools', 'Customizable', 35.00, 35.00, 50, 'Custom educational content, Group activities, Refreshments'),
('Corporate Team Building', 'corporate-group', 'Team building activities for companies', 'Customizable', 150.00, NULL, 40, 'Team activities, Farm challenges, Catered meals');

-- Default Settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'W Farming', 'text', 'Website name'),
('contact_email', 'connectwfarming@gmail.com', 'text', 'Contact email address'),
('contact_phone', '+60 12-345 6789', 'text', 'Contact phone number'),
('whatsapp_number', '60123456789', 'text', 'WhatsApp number without + or spaces'),
('delivery_fee', '10.00', 'number', 'Default delivery fee'),
('min_order_amount', '50.00', 'number', 'Minimum order amount'),
('order_lead_days', '2', 'number', 'Minimum days before delivery'),
('booking_lead_days', '3', 'number', 'Minimum days before visit'),
('currency', 'RM', 'text', 'Currency symbol'),
('timezone', 'Asia/Kuala_Lumpur', 'text', 'Timezone for orders');

-- ============================================
-- VIEWS FOR REPORTING
-- ============================================

-- Daily Orders Summary View
CREATE VIEW v_daily_orders_summary AS
SELECT
    DATE(created_at) as order_date,
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
    SUM(total_amount) as total_revenue,
    AVG(total_amount) as avg_order_value
FROM orders
GROUP BY DATE(created_at);

-- Product Sales Summary View
CREATE VIEW v_product_sales AS
SELECT
    p.id as product_id,
    p.name as product_name,
    pc.name as category_name,
    COUNT(oi.id) as times_ordered,
    SUM(oi.quantity) as total_quantity_sold,
    SUM(oi.total_price) as total_revenue
FROM products p
LEFT JOIN product_categories pc ON p.category_id = pc.id
LEFT JOIN order_items oi ON p.id = oi.product_id
LEFT JOIN orders o ON oi.order_id = o.id AND o.status != 'cancelled'
GROUP BY p.id, p.name, pc.name;

-- Customer Summary View
CREATE VIEW v_customer_summary AS
SELECT
    c.id,
    c.full_name,
    c.phone,
    c.email,
    COUNT(DISTINCT o.id) as total_orders,
    SUM(o.total_amount) as total_spent,
    MAX(o.created_at) as last_order_date,
    COUNT(DISTINCT fb.id) as total_bookings
FROM customers c
LEFT JOIN orders o ON c.id = o.customer_id AND o.status != 'cancelled'
LEFT JOIN farm_bookings fb ON c.id = fb.customer_id AND fb.status != 'cancelled'
GROUP BY c.id, c.full_name, c.phone, c.email;

-- ============================================
-- STORED PROCEDURES
-- ============================================

DELIMITER //

-- Generate Order Number
CREATE PROCEDURE sp_generate_order_number(OUT new_order_number VARCHAR(20))
BEGIN
    DECLARE order_count INT;
    DECLARE date_prefix VARCHAR(8);

    SET date_prefix = DATE_FORMAT(NOW(), '%Y%m%d');

    SELECT COUNT(*) + 1 INTO order_count
    FROM orders
    WHERE DATE(created_at) = CURDATE();

    SET new_order_number = CONCAT('ORD', date_prefix, LPAD(order_count, 4, '0'));
END //

-- Generate Booking Number
CREATE PROCEDURE sp_generate_booking_number(OUT new_booking_number VARCHAR(20))
BEGIN
    DECLARE booking_count INT;
    DECLARE date_prefix VARCHAR(8);

    SET date_prefix = DATE_FORMAT(NOW(), '%Y%m%d');

    SELECT COUNT(*) + 1 INTO booking_count
    FROM farm_bookings
    WHERE DATE(created_at) = CURDATE();

    SET new_booking_number = CONCAT('BK', date_prefix, LPAD(booking_count, 4, '0'));
END //

-- Update Customer Stats After Order
CREATE PROCEDURE sp_update_customer_stats(IN p_customer_id INT)
BEGIN
    UPDATE customers c
    SET
        total_orders = (SELECT COUNT(*) FROM orders WHERE customer_id = p_customer_id AND status != 'cancelled'),
        total_spent = (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE customer_id = p_customer_id AND status = 'delivered')
    WHERE c.id = p_customer_id;
END //

DELIMITER ;

-- ============================================
-- TRIGGERS
-- ============================================

DELIMITER //

-- Auto-update customer stats on order status change
CREATE TRIGGER tr_order_status_update
AFTER UPDATE ON orders
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        -- Log status change
        INSERT INTO order_status_history (order_id, old_status, new_status)
        VALUES (NEW.id, OLD.status, NEW.status);

        -- Update customer stats
        CALL sp_update_customer_stats(NEW.customer_id);
    END IF;
END //

-- Auto-calculate order item total
CREATE TRIGGER tr_order_item_total
BEFORE INSERT ON order_items
FOR EACH ROW
BEGIN
    SET NEW.total_price = NEW.quantity * NEW.unit_price;
END //

DELIMITER ;

-- ============================================
-- INDEXES FOR PERFORMANCE
-- ============================================

-- Additional composite indexes for common queries
CREATE INDEX idx_orders_date_status ON orders(created_at, status);
CREATE INDEX idx_orders_customer_status ON orders(customer_id, status);
CREATE INDEX idx_bookings_date_status ON farm_bookings(visit_date, status);
