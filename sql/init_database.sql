-- ============================================================================
-- COMPLETE DATABASE INITIALIZATION SCRIPT
-- Shop Quần Áo Thời Trang
-- ============================================================================
-- Version: 2.0
-- Date: 2025-12-06
-- Description: Complete database schema with size-based inventory management
-- Usage: psql -U postgres -d shopdb -f sql/init_database.sql
-- ============================================================================

-- Drop existing tables (if any) in correct order
DROP TABLE IF EXISTS product_sizes CASCADE;
DROP TABLE IF EXISTS order_items CASCADE;
DROP TABLE IF EXISTS orders CASCADE;
DROP TABLE IF EXISTS cart_items CASCADE;
DROP TABLE IF EXISTS contacts CASCADE;
DROP TABLE IF EXISTS products CASCADE;
DROP TABLE IF EXISTS categories CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- ============================================================================
-- 1. USERS TABLE
-- ============================================================================
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'customer' CHECK (role IN ('customer', 'admin')),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create indexes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);

-- Insert default admin account
INSERT INTO users (name, email, password, role, is_active)
VALUES (
    'Administrator',
    'admin@shop.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: admin123
    'admin',
    TRUE
);

-- ============================================================================
-- 2. CATEGORIES TABLE
-- ============================================================================
CREATE TABLE categories (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create index
CREATE INDEX idx_categories_slug ON categories(slug);

-- Insert sample categories
INSERT INTO categories (name, slug, description) VALUES
('Áo thun', 'ao-thun', 'Áo thun nam nữ thời trang'),
('Áo sơ mi', 'ao-so-mi', 'Áo sơ mi công sở, dạo phố'),
('Quần jean', 'quan-jean', 'Quần jean nam nữ các kiểu dáng'),
('Váy đầm', 'vay-dam', 'Váy đầm nữ dự tiệc, công sở'),
('Phụ kiện', 'phu-kien', 'Phụ kiện thời trang đa dạng');

-- ============================================================================
-- 3. PRODUCTS TABLE
-- ============================================================================
CREATE TABLE products (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    price DECIMAL(12, 2) NOT NULL DEFAULT 0,
    stock_quantity INTEGER DEFAULT 0 CHECK (stock_quantity >= 0),
    image VARCHAR(255),
    category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create indexes
CREATE INDEX idx_products_slug ON products(slug);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_active ON products(is_active);
CREATE INDEX idx_products_price ON products(price);

-- ============================================================================
-- 4. PRODUCT_SIZES TABLE (NEW - Size-based inventory)
-- ============================================================================
CREATE TABLE product_sizes (
    id SERIAL PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    size VARCHAR(10) NOT NULL,
    stock_quantity INTEGER DEFAULT 0 CHECK (stock_quantity >= 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(product_id, size)
);

-- Create indexes
CREATE INDEX idx_product_sizes_product_id ON product_sizes(product_id);
CREATE INDEX idx_product_sizes_size ON product_sizes(size);

-- Create trigger to update updated_at
CREATE OR REPLACE FUNCTION update_product_sizes_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_product_sizes_updated_at
    BEFORE UPDATE ON product_sizes
    FOR EACH ROW
    EXECUTE FUNCTION update_product_sizes_updated_at();

-- ============================================================================
-- 5. CART_ITEMS TABLE
-- ============================================================================
CREATE TABLE cart_items (
    id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    product_id INTEGER REFERENCES products(id) ON DELETE CASCADE,
    quantity INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
    size VARCHAR(10),
    color VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create indexes
CREATE INDEX idx_cart_items_user ON cart_items(user_id);
CREATE INDEX idx_cart_items_product ON cart_items(product_id);

-- ============================================================================
-- 6. ORDERS TABLE
-- ============================================================================
CREATE TABLE orders (
    id SERIAL PRIMARY KEY,
    order_code VARCHAR(50) UNIQUE NOT NULL,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,

    -- Customer info (snapshot at order time)
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_address TEXT NOT NULL,
    customer_note TEXT,

    -- Order amounts
    subtotal DECIMAL(12, 2) NOT NULL DEFAULT 0,
    shipping_fee DECIMAL(12, 2) DEFAULT 0,
    discount_amount DECIMAL(12, 2) DEFAULT 0,
    total_amount DECIMAL(12, 2) NOT NULL,

    -- Payment & status
    payment_method VARCHAR(50) DEFAULT 'cod',
    status VARCHAR(50) DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'processing', 'shipping', 'completed', 'cancelled')),

    -- Admin notes
    admin_note TEXT,
    cancelled_reason TEXT,

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    confirmed_at TIMESTAMP,
    completed_at TIMESTAMP,
    cancelled_at TIMESTAMP
);

-- Create indexes
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_code ON orders(order_code);
CREATE INDEX idx_orders_created ON orders(created_at);

-- ============================================================================
-- 7. ORDER_ITEMS TABLE
-- ============================================================================
CREATE TABLE order_items (
    id SERIAL PRIMARY KEY,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,

    -- Product snapshot (at order time)
    product_name VARCHAR(255) NOT NULL,
    product_image VARCHAR(255),
    product_sku VARCHAR(100),
    product_price DECIMAL(12, 2) NOT NULL,

    -- Item details
    size VARCHAR(10),
    color VARCHAR(50),
    quantity INTEGER NOT NULL DEFAULT 1,
    subtotal DECIMAL(12, 2) NOT NULL
);

-- Create indexes
CREATE INDEX idx_order_items_order ON order_items(order_id);
CREATE INDEX idx_order_items_product ON order_items(product_id);

-- ============================================================================
-- 8. CONTACTS TABLE
-- ============================================================================
CREATE TABLE contacts (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create index
CREATE INDEX idx_contacts_read ON contacts(is_read);
CREATE INDEX idx_contacts_created ON contacts(created_at);

-- ============================================================================
-- TRIGGERS FOR UPDATED_AT
-- ============================================================================

-- Users trigger
CREATE OR REPLACE FUNCTION update_users_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_users_updated_at
    BEFORE UPDATE ON users
    FOR EACH ROW
    EXECUTE FUNCTION update_users_updated_at();

-- Categories trigger
CREATE OR REPLACE FUNCTION update_categories_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_categories_updated_at
    BEFORE UPDATE ON categories
    FOR EACH ROW
    EXECUTE FUNCTION update_categories_updated_at();

-- Products trigger
CREATE OR REPLACE FUNCTION update_products_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_products_updated_at
    BEFORE UPDATE ON products
    FOR EACH ROW
    EXECUTE FUNCTION update_products_updated_at();

-- Cart items trigger
CREATE OR REPLACE FUNCTION update_cart_items_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_cart_items_updated_at
    BEFORE UPDATE ON cart_items
    FOR EACH ROW
    EXECUTE FUNCTION update_cart_items_updated_at();

-- ============================================================================
-- SAMPLE DATA (Optional - Comment out if not needed)
-- ============================================================================

-- Sample products
INSERT INTO products (name, slug, description, price, stock_quantity, category_id, image) VALUES
('Áo thun basic trắng', 'ao-thun-basic-trang', 'Áo thun cotton 100% co giãn thoải mái', 150000, 50, 1, NULL),
('Áo thun basic đen', 'ao-thun-basic-den', 'Áo thun cotton 100% form rộng thoải mái', 150000, 50, 1, NULL),
('Áo sơ mi trắng công sở', 'ao-so-mi-trang-cong-so', 'Áo sơ mi nam công sở chất liệu cao cấp', 250000, 30, 2, NULL),
('Quần jean slim fit', 'quan-jean-slim-fit', 'Quần jean nam form slim hiện đại', 350000, 40, 3, NULL),
('Váy đầm dự tiệc', 'vay-dam-du-tiec', 'Váy đầm nữ sang trọng cho các buổi tiệc', 450000, 20, 4, NULL);

-- Sample product sizes for the first 3 products
INSERT INTO product_sizes (product_id, size, stock_quantity) VALUES
-- Áo thun trắng
(1, 'S', 10),
(1, 'M', 15),
(1, 'L', 15),
(1, 'XL', 8),
(1, 'XXL', 2),
-- Áo thun đen
(2, 'S', 10),
(2, 'M', 15),
(2, 'L', 15),
(2, 'XL', 8),
(2, 'XXL', 2),
-- Áo sơ mi
(3, 'S', 5),
(3, 'M', 10),
(3, 'L', 10),
(3, 'XL', 4),
(3, 'XXL', 1);

-- ============================================================================
-- PERMISSIONS (Optional - Run as superuser)
-- ============================================================================

-- Grant permissions to a specific user (replace 'your_user' with actual username)
-- GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO your_user;
-- GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO your_user;

-- ============================================================================
-- VERIFICATION QUERIES
-- ============================================================================

-- Run these to verify the setup:
-- SELECT * FROM users;
-- SELECT * FROM categories;
-- SELECT * FROM products;
-- SELECT * FROM product_sizes;
-- SELECT p.name, ps.size, ps.stock_quantity FROM products p JOIN product_sizes ps ON p.id = ps.product_id;

-- ============================================================================
-- NOTES
-- ============================================================================
-- 1. Default admin account:
--    Email: admin@shop.com
--    Password: admin123
--    IMPORTANT: Change this password after first login!
--
-- 2. Product stock management:
--    - products.stock_quantity = total of all sizes
--    - product_sizes stores stock per size (S, M, L, XL, XXL)
--
-- 3. Order flow:
--    pending -> confirmed (stock deducted) -> processing -> shipping -> completed
--    Can be cancelled at any stage before completed
--
-- 4. Size-based inventory:
--    - When creating product: Save size stocks to product_sizes
--    - When adding to cart: Validate stock by specific size
--    - When confirming order: Deduct stock from specific size
--    - Product shows "out of stock" when ALL sizes = 0
--
-- ============================================================================

-- Success message
DO $$
BEGIN
    RAISE NOTICE '============================================================';
    RAISE NOTICE 'DATABASE INITIALIZATION COMPLETE!';
    RAISE NOTICE '============================================================';
    RAISE NOTICE 'Tables created: 8 tables';
    RAISE NOTICE 'Default admin: admin@shop.com / admin123';
    RAISE NOTICE 'Sample data: 5 categories, 5 products with sizes';
    RAISE NOTICE '============================================================';
    RAISE NOTICE 'Next steps:';
    RAISE NOTICE '1. Change admin password';
    RAISE NOTICE '2. Add your products with size stocks';
    RAISE NOTICE '3. Test the shopping flow';
    RAISE NOTICE '============================================================';
END $$;
