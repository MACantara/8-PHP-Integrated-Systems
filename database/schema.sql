-- Integrated Systems Database Schema
-- Created for 8 PHP Integrated Systems

CREATE DATABASE IF NOT EXISTS integrated_systems_db;
USE integrated_systems_db;

-- System Health Monitoring
CREATE TABLE system_health (
    id INT AUTO_INCREMENT PRIMARY KEY,
    system_key VARCHAR(50) NOT NULL,
    status ENUM('up', 'down', 'maintenance') DEFAULT 'down',
    response_time DECIMAL(10,2) DEFAULT 0,
    last_checked TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- CRM System Tables
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    company VARCHAR(255),
    address TEXT,
    status ENUM('active', 'inactive', 'prospect') DEFAULT 'prospect',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Employee Management System Tables
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    department VARCHAR(100),
    position VARCHAR(100),
    salary DECIMAL(10,2),
    hire_date DATE,
    status ENUM('active', 'inactive', 'terminated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Event Management System Tables
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    start_time TIME,
    end_time TIME,
    venue VARCHAR(255),
    max_attendees INT DEFAULT 0,
    current_attendees INT DEFAULT 0,
    coordinator_id INT NULL,
    event_cost DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('planned', 'active', 'completed', 'cancelled') DEFAULT 'planned',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (coordinator_id) REFERENCES employees(id) ON DELETE SET NULL
);

-- Financial Management System Tables
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_type ENUM('income', 'expense') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    transaction_date DATE NOT NULL,
    reference_number VARCHAR(50),
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Hotel Reservation System Tables
CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(10) UNIQUE NOT NULL,
    room_type ENUM('single', 'double', 'suite', 'deluxe') NOT NULL,
    price_per_night DECIMAL(8,2) NOT NULL,
    capacity INT DEFAULT 1,
    amenities TEXT,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    guest_name VARCHAR(255) NOT NULL,
    guest_email VARCHAR(255),
    guest_phone VARCHAR(20),
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    guests_count INT DEFAULT 1,
    total_amount DECIMAL(10,2),
    status ENUM('confirmed', 'checked_in', 'checked_out', 'cancelled') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Inventory Management System Tables
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    unit_price DECIMAL(10,2),
    stock_quantity INT DEFAULT 0,
    min_stock_level INT DEFAULT 10,
    supplier VARCHAR(255),
    status ENUM('active', 'discontinued') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Maintenance Management System Tables
CREATE TABLE maintenance_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    location VARCHAR(255),
    category VARCHAR(100),
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    requested_by VARCHAR(255),
    assigned_to VARCHAR(255),
    status ENUM('open', 'in_progress', 'completed', 'cancelled') DEFAULT 'open',
    requested_date DATE NOT NULL,
    completed_date DATE NULL,
    cost DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Restaurant Management System Tables
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category ENUM('appetizer', 'main_course', 'dessert', 'beverage') NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    ingredients TEXT,
    preparation_time INT DEFAULT 15,
    available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_number INT,
    customer_name VARCHAR(255),
    order_items TEXT,
    total_amount DECIMAL(10,2),
    status ENUM('pending', 'preparing', 'ready', 'served', 'cancelled') DEFAULT 'pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert sample data for demonstration
INSERT INTO customers (first_name, last_name, email, phone, company, status) VALUES
('John', 'Doe', 'john.doe@email.com', '555-0101', 'Acme Corp', 'active'),
('Jane', 'Smith', 'jane.smith@email.com', '555-0102', 'Tech Solutions', 'active'),
('Bob', 'Johnson', 'bob.johnson@email.com', '555-0103', 'Global Industries', 'prospect');

INSERT INTO employees (employee_id, first_name, last_name, email, department, position, salary, hire_date) VALUES
('EMP001', 'Alice', 'Wilson', 'alice.wilson@company.com', 'IT', 'Software Developer', 75000, '2024-01-15'),
('EMP002', 'David', 'Brown', 'david.brown@company.com', 'HR', 'HR Manager', 65000, '2024-02-01'),
('EMP003', 'Sarah', 'Davis', 'sarah.davis@company.com', 'Sales', 'Sales Representative', 55000, '2024-03-10');

INSERT INTO products (product_code, name, category, unit_price, stock_quantity, min_stock_level) VALUES
('PRD001', 'Laptop Computer', 'Electronics', 999.99, 25, 5),
('PRD002', 'Office Chair', 'Furniture', 299.99, 15, 3),
('PRD003', 'Desk Lamp', 'Lighting', 49.99, 50, 10);

INSERT INTO rooms (room_number, room_type, price_per_night, capacity) VALUES
('101', 'single', 100.00, 1),
('102', 'double', 150.00, 2),
('201', 'suite', 300.00, 4),
('202', 'deluxe', 250.00, 3);

INSERT INTO menu_items (name, description, category, price, preparation_time) VALUES
('Caesar Salad', 'Fresh romaine lettuce with caesar dressing', 'appetizer', 12.99, 10),
('Grilled Salmon', 'Atlantic salmon with lemon butter sauce', 'main_course', 24.99, 25),
('Chocolate Cake', 'Rich chocolate cake with vanilla ice cream', 'dessert', 8.99, 5),
('Coffee', 'Freshly brewed coffee', 'beverage', 3.99, 3);

-- System Health Monitoring Sample Data
INSERT INTO system_health (system_key, status, response_time) VALUES
('crm_system', 'up', 0.25),
('employee_system', 'up', 0.18),
('event_system', 'up', 0.32),
('financial_system', 'up', 0.15),
('hotel_system', 'up', 0.28),
('inventory_system', 'up', 0.22),
('maintenance_system', 'up', 0.19),
('restaurant_system', 'up', 0.31);

-- Additional Customer Data
INSERT INTO customers (first_name, last_name, email, phone, company, status) VALUES
('Michael', 'Chen', 'michael.chen@techcorp.com', '555-0104', 'Tech Corp', 'active'),
('Emily', 'Rodriguez', 'emily.rodriguez@startup.io', '555-0105', 'Startup Inc', 'prospect'),
('James', 'Taylor', 'james.taylor@consulting.com', '555-0106', 'Consulting Plus', 'active'),
('Lisa', 'Anderson', 'lisa.anderson@retail.com', '555-0107', 'Retail Solutions', 'inactive'),
('Robert', 'Martinez', 'robert.martinez@logistics.com', '555-0108', 'Logistics Pro', 'active');

-- Additional Employee Data
INSERT INTO employees (employee_id, first_name, last_name, email, department, position, salary, hire_date) VALUES
('EMP004', 'Michael', 'Johnson', 'michael.johnson@company.com', 'Finance', 'Accountant', 60000, '2024-04-01'),
('EMP005', 'Jennifer', 'Garcia', 'jennifer.garcia@company.com', 'Marketing', 'Marketing Manager', 70000, '2024-05-15'),
('EMP006', 'Christopher', 'Miller', 'christopher.miller@company.com', 'Operations', 'Operations Manager', 80000, '2024-06-01'),
('EMP007', 'Amanda', 'Lee', 'amanda.lee@company.com', 'IT', 'System Administrator', 65000, '2024-07-10'),
('EMP008', 'Daniel', 'White', 'daniel.white@company.com', 'Customer Service', 'Support Specialist', 45000, '2024-08-20');

-- Event Management Sample Data
INSERT INTO events (title, description, event_date, start_time, end_time, venue, max_attendees, current_attendees, status) VALUES
('Annual Company Conference', 'Yearly company-wide conference featuring keynote speakers and workshops', '2024-11-15', '09:00:00', '17:00:00', 'Grand Ballroom, Downtown Hotel', 200, 185, 'planned'),
('Product Launch Event', 'Launch of our new software product line', '2024-10-20', '14:00:00', '18:00:00', 'Innovation Center', 150, 120, 'planned'),
('Team Building Workshop', 'Interactive workshop focused on team collaboration and communication', '2024-09-25', '10:00:00', '16:00:00', 'Corporate Training Center', 50, 45, 'active'),
('Customer Appreciation Dinner', 'Exclusive dinner event for our top customers', '2024-12-01', '19:00:00', '22:00:00', 'Riverside Restaurant', 80, 65, 'planned'),
('Industry Networking Mixer', 'Networking event with industry professionals', '2024-10-05', '17:30:00', '20:30:00', 'City Convention Center', 100, 78, 'planned');

-- Financial Transactions Sample Data
INSERT INTO transactions (transaction_type, amount, description, category, transaction_date, reference_number, status) VALUES
('income', 50000.00, 'Software License Sales - Q3', 'Revenue', '2024-09-01', 'INV-2024-0901', 'completed'),
('expense', 2500.00, 'Office Supplies and Equipment', 'Operations', '2024-09-05', 'EXP-2024-0905', 'completed'),
('income', 15000.00, 'Consulting Services', 'Services', '2024-09-10', 'INV-2024-0910', 'completed'),
('expense', 8500.00, 'Marketing Campaign', 'Marketing', '2024-09-12', 'EXP-2024-0912', 'completed'),
('income', 7500.00, 'Training Workshop Fees', 'Education', '2024-09-15', 'INV-2024-0915', 'completed'),
('expense', 3200.00, 'Software Subscription', 'Technology', '2024-09-18', 'EXP-2024-0918', 'pending'),
('income', 25000.00, 'Product Sales', 'Revenue', '2024-09-20', 'INV-2024-0920', 'completed'),
('expense', 1500.00, 'Travel and Accommodation', 'Travel', '2024-09-22', 'EXP-2024-0922', 'completed');

-- Hotel Reservations Sample Data
INSERT INTO reservations (room_id, guest_name, guest_email, guest_phone, check_in_date, check_out_date, guests_count, total_amount, status) VALUES
(1, 'John Smith', 'john.smith@email.com', '555-1001', '2024-10-15', '2024-10-17', 1, 200.00, 'confirmed'),
(2, 'Maria Garcia', 'maria.garcia@email.com', '555-1002', '2024-10-20', '2024-10-23', 2, 450.00, 'confirmed'),
(3, 'David Wilson', 'david.wilson@email.com', '555-1003', '2024-11-01', '2024-11-05', 4, 1200.00, 'confirmed'),
(4, 'Sarah Johnson', 'sarah.johnson@email.com', '555-1004', '2024-09-25', '2024-09-27', 2, 500.00, 'checked_in'),
(1, 'Robert Brown', 'robert.brown@email.com', '555-1005', '2024-10-10', '2024-10-12', 1, 200.00, 'checked_out'),
(2, 'Lisa Davis', 'lisa.davis@email.com', '555-1006', '2024-12-15', '2024-12-18', 2, 450.00, 'confirmed');

-- Additional Product Data
INSERT INTO products (product_code, name, category, unit_price, stock_quantity, min_stock_level, supplier) VALUES
('PRD004', 'Wireless Mouse', 'Electronics', 29.99, 75, 15, 'Tech Supplies Inc'),
('PRD005', 'Monitor Stand', 'Furniture', 79.99, 30, 8, 'Office Furniture Co'),
('PRD006', 'USB Cable Pack', 'Electronics', 19.99, 100, 20, 'Cable Solutions'),
('PRD007', 'Ergonomic Keyboard', 'Electronics', 149.99, 20, 5, 'Tech Supplies Inc'),
('PRD008', 'Conference Table', 'Furniture', 899.99, 5, 2, 'Office Furniture Co'),
('PRD009', 'LED Desk Light', 'Lighting', 39.99, 40, 10, 'Lighting Solutions'),
('PRD010', 'Printer Paper (500 sheets)', 'Office Supplies', 12.99, 200, 50, 'Paper Products Ltd');

-- Maintenance Requests Sample Data
INSERT INTO maintenance_requests (title, description, location, category, priority, requested_by, assigned_to, status, requested_date, completed_date, cost) VALUES
('Fix Leaking Faucet', 'Water leaking from kitchen faucet in break room', 'Kitchen Break Room', 'Plumbing', 'medium', 'Alice Wilson', 'John Maintenance', 'completed', '2024-09-01', '2024-09-02', 150.00),
('Replace Broken Light Bulb', 'Light bulb in conference room needs replacement', 'Conference Room A', 'Electrical', 'low', 'David Brown', 'Sarah Facilities', 'completed', '2024-09-05', '2024-09-05', 25.00),
('Repair Elevator Door', 'Elevator door not closing properly on floor 3', 'Elevator - Floor 3', 'Mechanical', 'high', 'Christopher Miller', 'Mike Engineering', 'in_progress', '2024-09-10', NULL, 0.00),
('Clean Air Conditioning Vents', 'Regular maintenance cleaning of HVAC vents', 'Building Wide', 'HVAC', 'medium', 'Amanda Lee', 'Clean Air Services', 'open', '2024-09-15', NULL, 0.00),
('Fix Network Cable', 'Network connectivity issues in IT department', 'IT Department', 'IT', 'urgent', 'Alice Wilson', 'Network Team', 'completed', '2024-09-12', '2024-09-12', 75.00),
('Paint Office Walls', 'Touch up paint on walls in reception area', 'Reception Area', 'Painting', 'low', 'Jennifer Garcia', 'Painting Services', 'open', '2024-09-20', NULL, 0.00);

-- Additional Menu Items
INSERT INTO menu_items (name, description, category, price, preparation_time, available) VALUES
('Tomato Soup', 'Creamy tomato soup with fresh basil', 'appetizer', 8.99, 8, true),
('Chicken Parmesan', 'Breaded chicken breast with marinara sauce and mozzarella', 'main_course', 22.99, 30, true),
('Beef Burger', 'Angus beef burger with lettuce, tomato, and fries', 'main_course', 16.99, 20, true),
('Tiramisu', 'Classic Italian dessert with coffee and mascarpone', 'dessert', 7.99, 5, true),
('Iced Tea', 'Fresh brewed iced tea with lemon', 'beverage', 2.99, 2, true),
('Vegetable Stir Fry', 'Mixed vegetables with tofu in ginger sauce', 'main_course', 18.99, 15, true),
('French Fries', 'Crispy golden french fries', 'appetizer', 5.99, 8, true),
('Apple Pie', 'Warm apple pie with cinnamon ice cream', 'dessert', 9.99, 5, true);

-- Restaurant Orders Sample Data
INSERT INTO orders (table_number, customer_name, order_items, total_amount, status, order_date, completed_at) VALUES
(5, 'Alice Johnson', 'Caesar Salad, Grilled Salmon, Coffee', 41.97, 'served', '2024-09-20 12:30:00', '2024-09-20 13:15:00'),
(12, 'Bob Wilson', 'Beef Burger, French Fries, Iced Tea', 25.97, 'ready', '2024-09-20 13:00:00', NULL),
(8, 'Carol Davis', 'Tomato Soup, Chicken Parmesan, Chocolate Cake', 39.97, 'preparing', '2024-09-20 13:15:00', NULL),
(3, 'David Miller', 'Vegetable Stir Fry, Tiramisu, Coffee', 29.97, 'pending', '2024-09-20 13:30:00', NULL),
(15, 'Emma Taylor', 'Caesar Salad, Apple Pie, Iced Tea', 24.97, 'served', '2024-09-20 12:00:00', '2024-09-20 12:45:00'),
(7, 'Frank Garcia', 'Grilled Salmon, French Fries', 30.98, 'completed', '2024-09-19 19:30:00', '2024-09-19 20:15:00');

-- Employee Assignment Tables
CREATE TABLE employee_customer_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    customer_id INT NOT NULL,
    assignment_type ENUM('account_manager', 'support_contact', 'sales_representative', 'project_coordinator') NOT NULL,
    notes TEXT,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (employee_id, customer_id, assignment_type)
);

CREATE TABLE employee_maintenance_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    maintenance_id INT NOT NULL,
    role ENUM('assigned_technician', 'supervisor', 'coordinator', 'inspector') NOT NULL,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (maintenance_id) REFERENCES maintenance_requests(id) ON DELETE CASCADE,
    UNIQUE KEY unique_maintenance_assignment (employee_id, maintenance_id, role)
);

-- Event Attendees Table
CREATE TABLE event_attendees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    customer_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendee (event_id, customer_id)
);
