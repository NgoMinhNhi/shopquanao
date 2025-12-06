-- =====================================================
-- COMPLETE SCHEMA FOR SHOP QUẦN ÁO THỜI TRANG
-- PostgreSQL Database
-- Author: CT275 Project
-- =====================================================

-- Drop existing tables (for clean install)
DROP TABLE IF EXISTS order_items CASCADE;
DROP TABLE IF EXISTS orders CASCADE;
DROP TABLE IF EXISTS cart_items CASCADE;
DROP TABLE IF EXISTS products CASCADE;
DROP TABLE IF EXISTS categories CASCADE;
DROP TABLE IF EXISTS contacts CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role VARCHAR(20) DEFAULT 'user', -- 'user' or 'admin'
    avatar VARCHAR(255),
    google_id VARCHAR(255) UNIQUE,
    facebook_id VARCHAR(255) UNIQUE,
    auth_type VARCHAR(20) DEFAULT 'local', -- 'local', 'google', 'facebook'
    email_verified BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP
);

-- =====================================================
-- CATEGORIES TABLE (for product classification)
-- =====================================================
CREATE TABLE categories (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    parent_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    display_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- PRODUCTS TABLE
-- =====================================================
CREATE TABLE products (
    id SERIAL PRIMARY KEY,
    category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(12, 2) NOT NULL,
    sale_price DECIMAL(12, 2), -- giá khuyến mãi
    cost_price DECIMAL(12, 2), -- giá vốn
    image VARCHAR(255),
    images TEXT, -- JSON array of multiple images
    sku VARCHAR(100) UNIQUE, -- mã sản phẩm
    stock_quantity INTEGER DEFAULT 0,
    sizes VARCHAR(100), -- JSON: ["S","M","L","XL"]
    colors VARCHAR(100), -- JSON: ["Đỏ","Xanh","Trắng"]
    brand VARCHAR(100),
    material VARCHAR(100), -- chất liệu (cotton, polyester, etc.)
    weight DECIMAL(8, 2), -- trọng lượng (gram)
    is_featured BOOLEAN DEFAULT FALSE, -- sản phẩm nổi bật
    is_new BOOLEAN DEFAULT FALSE, -- sản phẩm mới
    is_sale BOOLEAN DEFAULT FALSE, -- đang giảm giá
    view_count INTEGER DEFAULT 0, -- số lượt xem
    sold_count INTEGER DEFAULT 0, -- số lượng đã bán
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- CART ITEMS TABLE (session-based + database)
-- =====================================================
CREATE TABLE cart_items (
    id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    session_id VARCHAR(255), -- for guest users
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    quantity INTEGER NOT NULL DEFAULT 1,
    size VARCHAR(10),
    color VARCHAR(50),
    price DECIMAL(12, 2) NOT NULL, -- snapshot of price at add time
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT cart_unique_item UNIQUE(user_id, product_id, size, color)
);

-- =====================================================
-- ORDERS TABLE
-- =====================================================
CREATE TABLE orders (
    id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    order_code VARCHAR(50) UNIQUE NOT NULL, -- mã đơn hàng (ORD-20250101-0001)

    -- Customer information (snapshot)
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_address TEXT NOT NULL,
    customer_note TEXT, -- ghi chú của khách

    -- Order details
    subtotal DECIMAL(12, 2) NOT NULL, -- tổng tiền hàng
    shipping_fee DECIMAL(12, 2) DEFAULT 0, -- phí vận chuyển
    discount_amount DECIMAL(12, 2) DEFAULT 0, -- giảm giá
    total_amount DECIMAL(12, 2) NOT NULL, -- tổng cộng

    -- Status and payment
    status VARCHAR(20) DEFAULT 'pending', -- pending, confirmed, processing, shipping, completed, cancelled, refunded
    payment_method VARCHAR(50) DEFAULT 'cod', -- cod, bank_transfer, momo, vnpay
    payment_status VARCHAR(20) DEFAULT 'unpaid', -- unpaid, paid, refunded
    paid_at TIMESTAMP,

    -- Shipping info
    shipping_method VARCHAR(50) DEFAULT 'standard', -- standard, express
    tracking_number VARCHAR(100),
    shipped_at TIMESTAMP,
    delivered_at TIMESTAMP,

    -- Admin notes
    admin_note TEXT,
    cancelled_reason TEXT,
    cancelled_at TIMESTAMP,

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    confirmed_at TIMESTAMP
);

-- =====================================================
-- ORDER ITEMS TABLE
-- =====================================================
CREATE TABLE order_items (
    id SERIAL PRIMARY KEY,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,

    -- Product snapshot (giữ thông tin tại thời điểm đặt hàng)
    product_name VARCHAR(255) NOT NULL,
    product_image VARCHAR(255),
    product_sku VARCHAR(100),
    product_price DECIMAL(12, 2) NOT NULL,

    -- Item details
    size VARCHAR(10),
    color VARCHAR(50),
    quantity INTEGER NOT NULL DEFAULT 1,
    subtotal DECIMAL(12, 2) NOT NULL, -- price * quantity

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- CONTACTS TABLE (form liên hệ)
-- =====================================================
CREATE TABLE contacts (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'new', -- new, read, replied, closed
    replied_at TIMESTAMP,
    replied_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- INDEXES FOR PERFORMANCE
-- =====================================================

-- Users indexes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_auth_type ON users(auth_type);

-- Categories indexes
CREATE INDEX idx_categories_slug ON categories(slug);
CREATE INDEX idx_categories_parent ON categories(parent_id);

-- Products indexes
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_slug ON products(slug);
CREATE INDEX idx_products_sku ON products(sku);
CREATE INDEX idx_products_active ON products(is_active);
CREATE INDEX idx_products_featured ON products(is_featured);
CREATE INDEX idx_products_price ON products(price);

-- Cart indexes
CREATE INDEX idx_cart_user ON cart_items(user_id);
CREATE INDEX idx_cart_session ON cart_items(session_id);
CREATE INDEX idx_cart_product ON cart_items(product_id);

-- Orders indexes
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_code ON orders(order_code);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_payment_status ON orders(payment_status);
CREATE INDEX idx_orders_created ON orders(created_at);

-- Order items indexes
CREATE INDEX idx_order_items_order ON order_items(order_id);
CREATE INDEX idx_order_items_product ON order_items(product_id);

-- Contacts indexes
CREATE INDEX idx_contacts_status ON contacts(status);
CREATE INDEX idx_contacts_created ON contacts(created_at);

-- =====================================================
-- TRIGGERS FOR AUTO UPDATE TIMESTAMPS
-- =====================================================

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Apply trigger to all tables with updated_at
CREATE TRIGGER update_users_updated_at BEFORE UPDATE ON users
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_categories_updated_at BEFORE UPDATE ON categories
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_products_updated_at BEFORE UPDATE ON products
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_cart_items_updated_at BEFORE UPDATE ON cart_items
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_orders_updated_at BEFORE UPDATE ON orders
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- =====================================================
-- FUNCTION TO GENERATE ORDER CODE
-- =====================================================
CREATE OR REPLACE FUNCTION generate_order_code()
RETURNS TEXT AS $$
DECLARE
    new_code TEXT;
    date_part TEXT;
    seq_part TEXT;
BEGIN
    date_part := TO_CHAR(CURRENT_DATE, 'YYYYMMDD');

    SELECT LPAD(
        CAST(COALESCE(MAX(
            CAST(SUBSTRING(order_code FROM 13) AS INTEGER)
        ), 0) + 1 AS TEXT),
        4,
        '0'
    )
    INTO seq_part
    FROM orders
    WHERE order_code LIKE 'ORD-' || date_part || '%';

    new_code := 'ORD-' || date_part || '-' || seq_part;
    RETURN new_code;
END;
$$ LANGUAGE plpgsql;

-- =====================================================
-- INSERT DEFAULT ADMIN USER
-- =====================================================
INSERT INTO users (name, email, password, role, is_active)
VALUES (
    'Administrator',
    'admin@shop.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: admin123
    'admin',
    TRUE
);

-- =====================================================
-- INSERT DEFAULT CATEGORIES
-- =====================================================
INSERT INTO categories (name, slug, description, display_order, is_active) VALUES
('Áo Nam', 'ao-nam', 'Các loại áo dành cho nam giới', 1, TRUE),
('Áo Nữ', 'ao-nu', 'Các loại áo dành cho nữ giới', 2, TRUE),
('Quần Nam', 'quan-nam', 'Các loại quần dành cho nam giới', 3, TRUE),
('Quần Nữ', 'quan-nu', 'Các loại quần dành cho nữ giới', 4, TRUE),
('Phụ Kiện', 'phu-kien', 'Phụ kiện thời trang', 5, TRUE);

-- =====================================================
-- INSERT SAMPLE PRODUCTS
-- =====================================================
INSERT INTO products (category_id, name, slug, description, price, image, stock_quantity, sizes, is_active) VALUES
(1, 'Áo Thun Nam Trơn', 'ao-thun-nam-tron', 'Áo thun nam cotton 100%, thoáng mát', 150000, 'ao-thun-nam.jpg', 100, '["S","M","L","XL"]', TRUE),
(1, 'Áo Sơ Mi Nam Trắng', 'ao-so-mi-nam-trang', 'Áo sơ mi nam công sở, chất liệu cao cấp', 250000, 'ao-so-mi-nam.jpg', 50, '["M","L","XL","XXL"]', TRUE),
(2, 'Áo Kiểu Nữ Hoa', 'ao-kieu-nu-hoa', 'Áo kiểu nữ họa tiết hoa nhẹ nhàng', 180000, 'ao-kieu-nu.jpg', 80, '["S","M","L"]', TRUE),
(3, 'Quần Jean Nam Xanh', 'quan-jean-nam-xanh', 'Quần jean nam dáng slim fit', 350000, 'quan-jean-nam.jpg', 60, '["29","30","31","32"]', TRUE),
(4, 'Váy Nữ Xòe', 'vay-nu-xoe', 'Váy nữ xòe dễ thương, trẻ trung', 220000, 'vay-nu.jpg', 40, '["S","M","L"]', TRUE);

-- =====================================================
-- VIEWS FOR REPORTING
-- =====================================================

-- View: Thống kê sản phẩm bán chạy
CREATE OR REPLACE VIEW v_best_selling_products AS
SELECT
    p.id,
    p.name,
    p.price,
    p.image,
    p.sold_count,
    p.stock_quantity,
    c.name as category_name,
    COUNT(DISTINCT oi.order_id) as order_count,
    SUM(oi.quantity) as total_sold,
    SUM(oi.subtotal) as total_revenue
FROM products p
LEFT JOIN categories c ON p.category_id = c.id
LEFT JOIN order_items oi ON p.id = oi.product_id
LEFT JOIN orders o ON oi.order_id = o.id AND o.status = 'completed'
GROUP BY p.id, p.name, p.price, p.image, p.sold_count, p.stock_quantity, c.name
ORDER BY total_sold DESC NULLS LAST;

-- View: Thống kê đơn hàng theo trạng thái
CREATE OR REPLACE VIEW v_order_statistics AS
SELECT
    status,
    COUNT(*) as order_count,
    SUM(total_amount) as total_revenue,
    AVG(total_amount) as avg_order_value
FROM orders
GROUP BY status;

-- View: Doanh thu theo tháng
CREATE OR REPLACE VIEW v_monthly_revenue AS
SELECT
    TO_CHAR(created_at, 'YYYY-MM') as month,
    COUNT(*) as order_count,
    SUM(total_amount) as total_revenue,
    AVG(total_amount) as avg_order_value
FROM orders
WHERE status = 'completed'
GROUP BY TO_CHAR(created_at, 'YYYY-MM')
ORDER BY month DESC;

-- =====================================================
-- COMMENTS FOR DOCUMENTATION
-- =====================================================

COMMENT ON TABLE users IS 'Bảng quản lý người dùng (khách hàng và admin)';
COMMENT ON TABLE categories IS 'Bảng danh mục sản phẩm (hỗ trợ phân cấp)';
COMMENT ON TABLE products IS 'Bảng sản phẩm với đầy đủ thông tin';
COMMENT ON TABLE cart_items IS 'Bảng giỏ hàng (lưu DB cho user đã login)';
COMMENT ON TABLE orders IS 'Bảng đơn hàng với đầy đủ thông tin giao dịch';
COMMENT ON TABLE order_items IS 'Bảng chi tiết đơn hàng (snapshot sản phẩm)';
COMMENT ON TABLE contacts IS 'Bảng lưu thông tin liên hệ từ form';

-- =====================================================
-- COMPLETION MESSAGE
-- =====================================================
DO $$
BEGIN
    RAISE NOTICE '================================================';
    RAISE NOTICE 'DATABASE SCHEMA CREATED SUCCESSFULLY!';
    RAISE NOTICE '================================================';
    RAISE NOTICE 'Default Admin Account:';
    RAISE NOTICE '  Email: admin@shop.com';
    RAISE NOTICE '  Password: admin123';
    RAISE NOTICE '================================================';
    RAISE NOTICE 'Sample Data: 5 categories, 5 products';
    RAISE NOTICE 'Tables: users, categories, products, cart_items, orders, order_items, contacts';
    RAISE NOTICE 'Views: v_best_selling_products, v_order_statistics, v_monthly_revenue';
    RAISE NOTICE '================================================';
END $$;
