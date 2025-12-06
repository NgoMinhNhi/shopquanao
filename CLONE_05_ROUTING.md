# HƯỚNG DẪN CLONE PROJECT - PHẦN 5: ROUTING & ENTRY POINT

## MỤC LỤC
1. [Giới thiệu về Routing](#1-giới-thiệu-về-routing)
2. [File public/index.php](#2-file-publicindexphp)
3. [Clean URLs với .htaccess](#3-clean-urls-với-htaccess)
4. [Route Mapping](#4-route-mapping)
5. [Hoàn thiện và kiểm tra](#5-hoàn-thiện-và-kiểm-tra)

---

## 1. GIỚI THIỆU VỀ ROUTING

### Routing là gì?

**Routing** là quá trình ánh xạ **URL** đến **Controller và Method** tương ứng.

**Ví dụ**:
```
URL: /products/ao-thun-trang
     ↓
Routing: Phân tích URL
     ↓
Controller: ProductController::detail('ao-thun-trang')
     ↓
View: Hiển thị trang chi tiết sản phẩm
```

### Các loại routing

#### 1. **File-based routing**
```
/about.php → about.php
/products/list.php → products/list.php
```
**Nhược điểm**:
- URL xấu (có `.php`)
- Khó bảo trì khi project lớn
- Không RESTful

#### 2. **Framework routing** (Laravel, Symfony)
```php
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'detail']);
```
**Ưu điểm**:
- Clean URLs
- Middleware support
- Named routes

#### 3. **Simple routing** (project này)
```php
// public/index.php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($uri === '/products' && $method === 'GET') {
    $controller = new ProductController();
    $controller->index();
}
```

**Đặc điểm**:
- Không dùng framework
- Single entry point (`index.php`)
- Manual routing logic

---

## 2. FILE public/index.php

### Cấu trúc thư mục

```
project-root/
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── views/
│   └── helpers.php
├── config/
│   └── database.php
├── public/              ← Document root (trỏ vào đây)
│   ├── index.php       ← ENTRY POINT (file duy nhất user có thể access)
│   ├── uploads/
│   └── .htaccess
└── sql/
```

**Document root**: `/public`
- Chỉ file trong `/public` có thể truy cập trực tiếp qua browser
- File ngoài `/public` (models, controllers) không thể truy cập trực tiếp → **Bảo mật**

### File: `public/index.php`

```php
<?php
/**
 * ENTRY POINT - Single entry point for all requests
 *
 * Flow:
 * 1. Load dependencies (database, helpers, models, controllers)
 * 2. Start session
 * 3. Parse request URI and method
 * 4. Match route to controller action
 * 5. Execute action and render view
 */

// ============================================================================
// STEP 1: ERROR REPORTING (Development)
// ============================================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================================================
// STEP 2: LOAD DEPENDENCIES
// ============================================================================

// Load config
require_once __DIR__ . '/../config/database.php';

// Load helpers
require_once __DIR__ . '/../app/helpers.php';

// Load models
require_once __DIR__ . '/../app/Models/Category.php';
require_once __DIR__ . '/../app/Models/Product.php';
require_once __DIR__ . '/../app/Models/ProductSize.php';

// Load controllers
require_once __DIR__ . '/../app/Controllers/HomeController.php';
require_once __DIR__ . '/../app/Controllers/ProductController.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';
require_once __DIR__ . '/../app/Controllers/CartController.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';
require_once __DIR__ . '/../app/Controllers/OrderController.php';

// ============================================================================
// STEP 3: START SESSION
// ============================================================================
start_session();

// ============================================================================
// STEP 4: PARSE REQUEST
// ============================================================================

// Get URI without query string
// Example: /products?page=2 → /products
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove trailing slash (except root)
// /products/ → /products
if ($uri !== '/' && substr($uri, -1) === '/') {
    $uri = rtrim($uri, '/');
}

// Get HTTP method
$method = $_SERVER['REQUEST_METHOD']; // GET, POST, PUT, DELETE

// ============================================================================
// STEP 5: ROUTING
// ============================================================================

// ----------------------------------------------------------------------------
// HOME ROUTES
// ----------------------------------------------------------------------------
if ($uri === '/' && $method === 'GET') {
    $controller = new HomeController();
    $controller->index();
    exit;
}

if ($uri === '/contact' && $method === 'GET') {
    $controller = new HomeController();
    $controller->contact();
    exit;
}

if ($uri === '/contact' && $method === 'POST') {
    $controller = new HomeController();
    $controller->contact();
    exit;
}

// ----------------------------------------------------------------------------
// AUTH ROUTES
// ----------------------------------------------------------------------------
if ($uri === '/login' && $method === 'GET') {
    $controller = new AuthController();
    $controller->login();
    exit;
}

if ($uri === '/login' && $method === 'POST') {
    $controller = new AuthController();
    $controller->login();
    exit;
}

if ($uri === '/register' && $method === 'GET') {
    $controller = new AuthController();
    $controller->register();
    exit;
}

if ($uri === '/register' && $method === 'POST') {
    $controller = new AuthController();
    $controller->register();
    exit;
}

if ($uri === '/logout' && $method === 'GET') {
    $controller = new AuthController();
    $controller->logout();
    exit;
}

// ----------------------------------------------------------------------------
// PRODUCT ROUTES (User)
// ----------------------------------------------------------------------------
if ($uri === '/products' && $method === 'GET') {
    $controller = new ProductController();
    $controller->index();
    exit;
}

// Product detail: /products/{slug}
if (preg_match('#^/products/([a-z0-9-]+)$#', $uri, $matches)) {
    $slug = $matches[1];
    $controller = new ProductController();
    $controller->detail($slug);
    exit;
}

// ----------------------------------------------------------------------------
// CART ROUTES
// ----------------------------------------------------------------------------
if ($uri === '/cart' && $method === 'GET') {
    $controller = new CartController();
    $controller->index();
    exit;
}

if ($uri === '/cart/add' && $method === 'GET') {
    $controller = new CartController();
    $controller->add();
    exit;
}

if ($uri === '/cart/remove' && $method === 'GET') {
    $controller = new CartController();
    $controller->remove();
    exit;
}

if ($uri === '/cart/update-quantity' && $method === 'GET') {
    $controller = new CartController();
    $controller->updateQuantity();
    exit;
}

if ($uri === '/cart/checkout' && $method === 'GET') {
    $controller = new CartController();
    $controller->checkout();
    exit;
}

if ($uri === '/cart/checkout' && $method === 'POST') {
    $controller = new CartController();
    $controller->checkout();
    exit;
}

if ($uri === '/cart/checkout-success' && $method === 'GET') {
    $controller = new CartController();
    $controller->checkoutSuccess();
    exit;
}

// ----------------------------------------------------------------------------
// ORDER ROUTES (User)
// ----------------------------------------------------------------------------
if ($uri === '/orders' && $method === 'GET') {
    $controller = new OrderController();
    $controller->myOrders();
    exit;
}

// Order detail: /orders/{id}
if (preg_match('#^/orders/(\d+)$#', $uri, $matches)) {
    $orderId = (int)$matches[1];
    $controller = new OrderController();
    $controller->detail($orderId);
    exit;
}

// ----------------------------------------------------------------------------
// ADMIN ROUTES
// ----------------------------------------------------------------------------

// Admin: Product list
if ($uri === '/admin/products' && $method === 'GET') {
    require_admin();
    $controller = new ProductController();
    $controller->adminList();
    exit;
}

// Admin: Create product (form)
if ($uri === '/admin/products/create' && $method === 'GET') {
    require_admin();
    $controller = new ProductController();
    $controller->create();
    exit;
}

// Admin: Create product (submit)
if ($uri === '/admin/products/create' && $method === 'POST') {
    require_admin();
    $controller = new ProductController();
    $controller->create();
    exit;
}

// Admin: Edit product (form) - /admin/products/edit/{id}
if (preg_match('#^/admin/products/edit/(\d+)$#', $uri, $matches)) {
    require_admin();
    $productId = (int)$matches[1];
    $controller = new ProductController();
    $controller->edit($productId);
    exit;
}

// Admin: Delete product - /admin/products/delete/{id}
if (preg_match('#^/admin/products/delete/(\d+)$#', $uri, $matches)) {
    require_admin();
    $productId = (int)$matches[1];
    $controller = new ProductController();
    $controller->delete($productId);
    exit;
}

// Admin: Order list
if ($uri === '/admin/orders' && $method === 'GET') {
    require_admin();
    $controller = new AdminController();
    $controller->orders();
    exit;
}

// Admin: Order detail - /admin/orders/{id}
if (preg_match('#^/admin/orders/(\d+)$#', $uri, $matches)) {
    require_admin();
    $orderId = (int)$matches[1];
    $controller = new AdminController();
    $controller->orderDetail($orderId);
    exit;
}

// Admin: Update order status - /admin/orders/update-status/{id}
if (preg_match('#^/admin/orders/update-status/(\d+)$#', $uri, $matches) && $method === 'POST') {
    require_admin();
    $orderId = (int)$matches[1];
    $controller = new AdminController();
    $controller->updateOrderStatus($orderId);
    exit;
}

// ============================================================================
// 404 NOT FOUND
// ============================================================================
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Không tìm thấy trang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <h1 class="display-1">404</h1>
                <h2>Không tìm thấy trang</h2>
                <p class="lead">URL bạn truy cập không tồn tại</p>
                <p class="text-muted">
                    <strong>URI:</strong> <?= htmlspecialchars($uri) ?><br>
                    <strong>Method:</strong> <?= htmlspecialchars($method) ?>
                </p>
                <a href="/" class="btn btn-primary">Về trang chủ</a>
            </div>
        </div>
    </div>
</body>
</html>
```

---

## GIẢI THÍCH public/index.php

### 1. **Single Entry Point Pattern**

```php
// public/index.php
// ↓ Tất cả requests đều đi qua file này

User request: /products
    ↓
Apache/Nginx: Rewrite → /index.php
    ↓
index.php: Parse URI → Route → Controller → View
```

**Lợi ích**:
- Tập trung logic routing
- Dễ thêm middleware (auth, logging)
- Bảo mật (app code nằm ngoài document root)

### 2. **__DIR__ vs getcwd()**

```php
require_once __DIR__ . '/../config/database.php';
```

**`__DIR__`**: Thư mục chứa file PHP hiện tại
- File: `/var/www/public/index.php`
- `__DIR__`: `/var/www/public`
- `__DIR__ . '/../config'`: `/var/www/config`

**`getcwd()`**: Thư mục hiện tại khi chạy script (có thể thay đổi với `chdir()`)

**Luôn dùng `__DIR__`** để tránh lỗi khi chạy từ thư mục khác.

### 3. **parse_url() - Lấy URI không có query string**

```php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
```

**Ví dụ**:
```php
$_SERVER['REQUEST_URI'] = '/products?page=2&sort=price';

parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// → '/products'

parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
// → 'page=2&sort=price'
```

**Tại sao cần?**
- Routing chỉ quan tâm đến **path**, không quan tâm **query params**
- Query params được xử lý qua `$_GET`

### 4. **Remove trailing slash**

```php
if ($uri !== '/' && substr($uri, -1) === '/') {
    $uri = rtrim($uri, '/');
}
```

**Mục đích**: Chuẩn hóa URL

```php
/products/  → /products
/cart/      → /cart
/           → / (giữ nguyên root)
```

**Tại sao cần?**
- Tránh duplicate routes: `/products` và `/products/` là 2 routes khác nhau
- SEO: Google coi 2 URL này là 2 trang khác nhau

### 5. **Regex routing với named parameters**

```php
// Product detail: /products/{slug}
if (preg_match('#^/products/([a-z0-9-]+)$#', $uri, $matches)) {
    $slug = $matches[1];
    $controller = new ProductController();
    $controller->detail($slug);
    exit;
}
```

**Giải thích regex**:
```regex
^               Bắt đầu string
/products/      Match literal "/products/"
([a-z0-9-]+)    Capture group: 1 hoặc nhiều ký tự (chữ thường, số, gạch ngang)
$               Kết thúc string
```

**Ví dụ**:
```php
URI: /products/ao-thun-trang
     ↓
preg_match() → $matches = [
    0 => '/products/ao-thun-trang',  // Full match
    1 => 'ao-thun-trang'             // Capture group 1
]
     ↓
$slug = $matches[1]; // 'ao-thun-trang'
```

**Pattern khác**:
```php
// Admin edit: /admin/products/edit/{id}
preg_match('#^/admin/products/edit/(\d+)$#', $uri, $matches)
// (\d+): Capture 1 hoặc nhiều chữ số

// Order detail: /orders/{id}
preg_match('#^/orders/(\d+)$#', $uri, $matches)
```

### 6. **Method checking**

```php
if ($uri === '/login' && $method === 'GET') {
    // Show login form
}

if ($uri === '/login' && $method === 'POST') {
    // Process login
}
```

**RESTful convention**:
- `GET /products`: List products
- `GET /products/{id}`: Show product detail
- `POST /products`: Create product
- `PUT /products/{id}`: Update product
- `DELETE /products/{id}`: Delete product

**Project này (đơn giản hóa)**:
- `GET /admin/products/create`: Show form
- `POST /admin/products/create`: Submit form
- `GET /admin/products/delete/{id}`: Delete (không RESTful, nhưng đơn giản)

### 7. **require_admin() middleware**

```php
if ($uri === '/admin/products') {
    require_admin(); // Check if user is admin
    $controller = new ProductController();
    $controller->adminList();
}
```

**Function `require_admin()` trong helpers.php**:
```php
function require_admin()
{
    start_session();
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        $_SESSION['flash_error'] = 'Bạn không có quyền truy cập';
        header('Location: /login');
        exit;
    }
}
```

**Flow**:
1. User truy cập `/admin/products`
2. `require_admin()` kiểm tra session
3. Nếu không phải admin → Redirect về `/login`
4. Nếu là admin → Tiếp tục execute controller

### 8. **404 Handler**

```php
// Nếu không match route nào → 404
http_response_code(404);
?>
<!DOCTYPE html>
<html>
...
<h1>404 - Không tìm thấy trang</h1>
```

**http_response_code(404)**:
- Gửi HTTP status code 404 cho browser
- SEO: Google sẽ biết trang không tồn tại
- Không dùng: Browser vẫn nhận 200 OK → Google index trang lỗi

---

## 3. CLEAN URLs VỚI .htaccess

### File: `public/.htaccess`

```apache
# Enable rewrite engine
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Set base directory
    # Adjust this if your app is in a subdirectory
    # Example: /myapp/ → RewriteBase /myapp/
    RewriteBase /

    # Redirect all requests to index.php (except existing files)
    # -f: File exists
    # -d: Directory exists
    # If NOT file AND NOT directory → Rewrite to index.php
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php [QSA,L]

    # QSA: Query String Append (keep query params)
    # L: Last rule (stop processing)
</IfModule>

# Prevent directory listing
Options -Indexes

# Disable .htaccess file access
<Files .htaccess>
    Order allow,deny
    Deny from all
</Files>

# Cache static assets
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/webp "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
</IfModule>

# Security headers
<IfModule mod_headers.c>
    # Prevent clickjacking
    Header always set X-Frame-Options "SAMEORIGIN"

    # XSS Protection
    Header always set X-XSS-Protection "1; mode=block"

    # MIME sniffing protection
    Header always set X-Content-Type-Options "nosniff"

    # Referrer policy
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>
```

### GIẢI THÍCH .htaccess

#### 1. **RewriteEngine**

```apache
RewriteEngine On
```

**Chức năng**: Bật module `mod_rewrite` của Apache
- Cho phép viết lại (rewrite) URLs
- Điều kiện: Server phải bật module `mod_rewrite`

**Kiểm tra module**:
```bash
# Apache
apache2ctl -M | grep rewrite
# Output: rewrite_module (shared)
```

#### 2. **RewriteBase**

```apache
RewriteBase /
```

**Khi nào cần thay đổi?**

**Case 1: App ở root domain**
```
URL: https://example.com/products
RewriteBase /
```

**Case 2: App ở subdirectory**
```
URL: https://example.com/myshop/products
RewriteBase /myshop/
```

**Case 3: Local development**
```
URL: http://localhost/fashion-shop/products
RewriteBase /fashion-shop/
```

#### 3. **Rewrite conditions**

```apache
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

**Giải thích từng dòng**:

**RewriteCond %{REQUEST_FILENAME} !-f**
- `%{REQUEST_FILENAME}`: File path tương ứng với URL
- `!-f`: NOT a file (file không tồn tại)
- Ví dụ: `/products` → file không tồn tại → condition TRUE

**RewriteCond %{REQUEST_FILENAME} !-d**
- `!-d`: NOT a directory
- Ví dụ: `/uploads` → directory tồn tại → condition FALSE → KHÔNG rewrite

**RewriteRule ^(.*)$ index.php [QSA,L]**
- `^(.*)$`: Match tất cả URI
- `index.php`: Rewrite đến index.php
- `[QSA,L]`: Flags

**Flags**:
- `QSA` (Query String Append): Giữ query params
  ```
  /products?page=2 → /index.php?page=2
  ```
- `L` (Last): Dừng processing rules sau đó

**Ví dụ hoạt động**:

```
Request: /products
  ↓
Check: /public/products (file) → Không tồn tại → !-f = TRUE
  ↓
Check: /public/products (dir) → Không tồn tại → !-d = TRUE
  ↓
Rewrite: /products → /index.php
  ↓
Apache executes: /public/index.php
```

```
Request: /uploads/image.jpg
  ↓
Check: /public/uploads/image.jpg (file) → Tồn tại → !-f = FALSE
  ↓
KHÔNG rewrite, trả file trực tiếp
```

#### 4. **Options -Indexes**

```apache
Options -Indexes
```

**Chức năng**: Tắt directory listing

**Khi bật**:
```
Request: /uploads/
  ↓
Browser hiển thị:
  Index of /uploads
  - image1.jpg
  - image2.png
  - secret.pdf  ← Lộ file!
```

**Khi tắt**:
```
Request: /uploads/
  ↓
403 Forbidden
```

#### 5. **Security Headers**

```apache
Header always set X-Frame-Options "SAMEORIGIN"
```

**X-Frame-Options**: Chống clickjacking
- `DENY`: Không cho phép embed trong `<iframe>`
- `SAMEORIGIN`: Chỉ cho phép embed từ cùng domain

**X-XSS-Protection**: Bật XSS filter của browser
```apache
Header always set X-XSS-Protection "1; mode=block"
```

**X-Content-Type-Options**: Chống MIME sniffing
```apache
Header always set X-Content-Type-Options "nosniff"
```
- Ví dụ: File `image.jpg` thực chất là script → Browser sẽ không execute

---

## 4. ROUTE MAPPING

### Bảng tổng hợp routes

| Method | URI | Controller | Action | Auth |
|--------|-----|------------|--------|------|
| GET | `/` | HomeController | index() | - |
| GET | `/contact` | HomeController | contact() | - |
| POST | `/contact` | HomeController | contact() | - |
| GET | `/login` | AuthController | login() | Guest |
| POST | `/login` | AuthController | login() | Guest |
| GET | `/register` | AuthController | register() | Guest |
| POST | `/register` | AuthController | register() | Guest |
| GET | `/logout` | AuthController | logout() | User |
| GET | `/products` | ProductController | index() | - |
| GET | `/products/{slug}` | ProductController | detail($slug) | - |
| GET | `/cart` | CartController | index() | - |
| GET | `/cart/add` | CartController | add() | - |
| GET | `/cart/remove` | CartController | remove() | - |
| GET | `/cart/update-quantity` | CartController | updateQuantity() | - |
| GET | `/cart/checkout` | CartController | checkout() | User |
| POST | `/cart/checkout` | CartController | checkout() | User |
| GET | `/cart/checkout-success` | CartController | checkoutSuccess() | User |
| GET | `/orders` | OrderController | myOrders() | User |
| GET | `/orders/{id}` | OrderController | detail($id) | User |
| GET | `/admin/products` | ProductController | adminList() | Admin |
| GET | `/admin/products/create` | ProductController | create() | Admin |
| POST | `/admin/products/create` | ProductController | create() | Admin |
| GET | `/admin/products/edit/{id}` | ProductController | edit($id) | Admin |
| POST | `/admin/products/edit/{id}` | ProductController | edit($id) | Admin |
| GET | `/admin/products/delete/{id}` | ProductController | delete($id) | Admin |
| GET | `/admin/orders` | AdminController | orders() | Admin |
| GET | `/admin/orders/{id}` | AdminController | orderDetail($id) | Admin |
| POST | `/admin/orders/update-status/{id}` | AdminController | updateOrderStatus($id) | Admin |

**Tổng**: 28 routes

### Route groups (tổ chức logic)

```php
// ============================================================================
// PUBLIC ROUTES (Không cần auth)
// ============================================================================
// /, /contact, /products, /products/{slug}

// ============================================================================
// AUTH ROUTES (Guest only)
// ============================================================================
// /login, /register

// ============================================================================
// USER ROUTES (Cần login)
// ============================================================================
// /logout, /cart/checkout, /orders

// ============================================================================
// ADMIN ROUTES (Cần role admin)
// ============================================================================
// /admin/*
```

---

## 5. HOÀN THIỆN VÀ KIỂM TRA

### Checklist hoàn thiện project

#### 1. **Cấu trúc thư mục**
```
✓ app/
  ✓ Controllers/ (5 files)
  ✓ Models/ (3 files)
  ✓ views/ (13 files)
  ✓ helpers.php
✓ config/
  ✓ database.php
✓ public/
  ✓ index.php
  ✓ .htaccess
  ✓ uploads/ (folder)
✓ sql/
  ✓ init_database.sql
```

#### 2. **Database setup**
```bash
# Tạo database
createdb fashion_shop

# Import schema
psql -U postgres -d fashion_shop -f sql/init_database.sql

# Kiểm tra tables
psql -U postgres -d fashion_shop -c "\dt"
```

#### 3. **Permissions**
```bash
# Upload folder cần writable
chmod 755 public/uploads

# Session folder (nếu dùng file session)
chmod 755 /tmp
```

#### 4. **Apache/Nginx config**

**Apache (VirtualHost)**:
```apache
<VirtualHost *:80>
    ServerName fashionshop.local
    DocumentRoot /var/www/fashion-shop/public

    <Directory /var/www/fashion-shop/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/fashion-shop-error.log
    CustomLog ${APACHE_LOG_DIR}/fashion-shop-access.log combined
</VirtualHost>
```

**Nginx**:
```nginx
server {
    listen 80;
    server_name fashionshop.local;
    root /var/www/fashion-shop/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

**Quan trọng**: `DocumentRoot` / `root` phải trỏ đến `/public`, không phải project root!

### Kiểm tra từng chức năng

#### 1. **Homepage**
```
✓ Truy cập: http://localhost/
✓ Hiển thị: Hero section + featured products + categories
✓ Navbar: Logo, menu, cart badge
✓ Footer: Thông tin shop
```

#### 2. **Authentication**
```
✓ /register → Tạo tài khoản
✓ /login → Đăng nhập
✓ Password hash với bcrypt
✓ Session lưu user_id, user_role
✓ /logout → Xóa session
```

#### 3. **Products**
```
✓ /products → Danh sách sản phẩm
✓ Search, filter (category, price range)
✓ Pagination
✓ /products/{slug} → Chi tiết sản phẩm
✓ Chọn size, số lượng
✓ Thêm vào giỏ hàng
```

#### 4. **Cart & Checkout**
```
✓ /cart → Giỏ hàng
✓ Update quantity (AJAX)
✓ Remove item
✓ /cart/checkout → Form điền thông tin
✓ Submit → Tạo order
✓ /cart/checkout-success → Hiển thị order code
```

#### 5. **Admin**
```
✓ /admin/products → Quản lý sản phẩm
✓ Thêm/sửa/xóa sản phẩm
✓ Upload ảnh
✓ Nhập tồn kho theo size (S, M, L, XL, XXL)
✓ /admin/orders → Quản lý đơn hàng
✓ Xem chi tiết đơn hàng
✓ Cập nhật trạng thái (pending → confirmed → shipping → completed)
✓ Trừ kho khi confirm đơn
```

### Debugging tips

#### 1. **Enable error display**
```php
// public/index.php (đầu file)
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

#### 2. **Database query errors**
```php
// Trong Model
try {
    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($params);
} catch (PDOException $e) {
    error_log("Query error: " . $e->getMessage());
    die("Database error: " . $e->getMessage()); // Development only
}
```

#### 3. **Route debugging**
```php
// public/index.php (sau parse URI)
echo "URI: $uri<br>";
echo "Method: $method<br>";
exit;
```

#### 4. **Session debugging**
```php
echo '<pre>';
print_r($_SESSION);
echo '</pre>';
exit;
```

### Common issues

#### 1. **404 trên tất cả routes**
**Nguyên nhân**: `mod_rewrite` chưa bật hoặc `.htaccess` không hoạt động

**Fix**:
```bash
# Bật mod_rewrite
sudo a2enmod rewrite
sudo systemctl restart apache2

# Kiểm tra AllowOverride
# VirtualHost phải có: AllowOverride All
```

#### 2. **Ảnh upload bị 404**
**Nguyên nhân**: Permission hoặc đường dẫn sai

**Fix**:
```bash
chmod 755 public/uploads
chown www-data:www-data public/uploads
```

#### 3. **Session không lưu**
**Nguyên nhân**: Session path không writable

**Fix**:
```php
// helpers.php
function start_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_save_path('/tmp'); // Hoặc path khác có quyền write
        session_start();
    }
}
```

#### 4. **Database connection error**
**Nguyên nhân**: Sai thông tin kết nối

**Fix**:
```php
// config/database.php
$host = 'localhost';
$port = 5432; // Default PostgreSQL
$dbname = 'fashion_shop';
$username = 'postgres';
$password = 'your_password';
```

#### 5. **CSRF token mismatch**
**Nguyên nhân**: Session bị xóa hoặc token không match

**Fix**:
```php
// helpers.php
function csrf_verify() {
    start_session();
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';

    if (!isset($_SESSION['csrf_token'])) {
        return false; // Token không tồn tại
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}
```

---

## TÓM TẮT ROUTING

### 1. **Entry Point Pattern**
- Tất cả requests → `public/index.php`
- `.htaccess` rewrite URLs
- Single file xử lý toàn bộ routing

### 2. **Routing Process**
```
User Request
    ↓
.htaccess rewrite → index.php
    ↓
Parse URI + Method
    ↓
Match route (if-else or regex)
    ↓
Instantiate Controller
    ↓
Call Action
    ↓
Render View
```

### 3. **Route Types**
- **Static**: `/products` → Exact match
- **Dynamic**: `/products/{slug}` → Regex with capture groups
- **Nested**: `/admin/products/edit/{id}` → Hierarchical

### 4. **Authorization**
- Public routes: Không cần auth
- User routes: `require_login()`
- Admin routes: `require_admin()`

### 5. **404 Handling**
- Không match route nào → 404 page
- `http_response_code(404)` cho SEO

---

## KẾT LUẬN

### Bạn đã hoàn thành

✓ **Phần 1**: Setup & Config (database, helpers)
✓ **Phần 2**: Models (Category, Product, ProductSize)
✓ **Phần 3**: Controllers (Home, Product, Auth, Cart, Admin)
✓ **Phần 4**: Views (13 view files với Bootstrap 5)
✓ **Phần 5**: Routing (index.php + .htaccess)

### Kiến thức đã học

**1. PHP Core**
- MVC Pattern
- OOP (Classes, PDO)
- Session Management
- File Upload
- Password Hashing
- Error Handling

**2. Database**
- PostgreSQL
- PDO (Prepared Statements)
- Transactions
- UPSERT
- Soft Delete

**3. Frontend**
- Bootstrap 5
- Responsive Design
- JavaScript/AJAX
- Form Validation

**4. Security**
- XSS Prevention
- CSRF Protection
- SQL Injection Prevention
- Password Hashing
- Authorization

**5. Architecture**
- Single Entry Point
- URL Routing
- Clean URLs
- RESTful conventions

### Bước tiếp theo

**1. Deploy Production**
- Tắt error display
- Dùng environment variables cho DB credentials
- Enable HTTPS
- Setup backup database

**2. Tính năng mở rộng**
- Tìm kiếm nâng cao (full-text search)
- Đánh giá sản phẩm (ratings & reviews)
- Wishlist (danh sách yêu thích)
- Payment gateway integration (VNPay, MoMo)
- Email notifications (PHPMailer)
- Export orders to Excel/PDF

**3. Optimization**
- Cache (Redis, Memcached)
- Image optimization
- Lazy loading
- CDN for static assets
- Database indexing

**4. Refactoring**
- Sử dụng Composer (autoload classes)
- Tách routing ra file riêng
- Middleware system
- Dependency Injection

---

**Chúc bạn thành công với project!** 🎉

Nếu gặp lỗi, hãy kiểm tra lại từng bước trong các file `CLONE_*.md`. Mỗi đoạn code đều có giải thích chi tiết để bạn hiểu rõ logic hoạt động.
