# 📚 HƯỚNG DẪN CODE DỰ ÁN SHOP QUẦN ÁO THỜI TRANG TỪ ĐẦU

## 🎯 Mục tiêu dự án
Xây dựng website bán quần áo thời trang với các chức năng:
- **User**: Xem sản phẩm, thêm vào giỏ hàng, đặt hàng (COD)
- **Admin**: Quản lý sản phẩm, quản lý đơn hàng, quản lý tồn kho theo size

## 🛠️ Công nghệ sử dụng
- **Backend**: PHP thuần (không framework)
- **Database**: PostgreSQL
- **Frontend**: HTML, CSS, Bootstrap 5, JavaScript
- **Architecture**: MVC Pattern

---

# 📋 MỤC LỤC

## GIAI ĐOẠN 1: THIẾT LẬP CƠ BẢN (Dễ) ⭐
1. [Thiết lập môi trường](#giai-đoạn-1-thiết-lập-môi-trường)
2. [Tạo cấu trúc thư mục](#bước-2-tạo-cấu-trúc-thư-mục)
3. [Kết nối database](#bước-3-kết-nối-database)
4. [Tạo file helpers](#bước-4-tạo-file-helpers)

## GIAI ĐOẠN 2: XÂY DỰNG TRANG TĨNH (Dễ) ⭐
5. [Tạo layout chung](#giai-đoạn-2-xây-dựng-layout)
6. [Trang chủ cơ bản](#bước-6-trang-chủ-cơ-bản)

## GIAI ĐOẠN 3: QUẢN LÝ DANH MỤC (Trung bình) ⭐⭐
7. [Model Category](#giai-đoạn-3-quản-lý-danh-mục)
8. [CRUD danh mục (admin)](#bước-8-crud-danh-mục)

## GIAI ĐOẠN 4: QUẢN LÝ SẢN PHẨM (Trung bình) ⭐⭐
9. [Model Product](#giai-đoạn-4-quản-lý-sản-phẩm)
10. [Upload ảnh](#bước-10-upload-ảnh)
11. [CRUD sản phẩm](#bước-11-crud-sản-phẩm)
12. [Hiển thị danh sách sản phẩm](#bước-12-hiển-thị-sản-phẩm-user)

## GIAI ĐOẠN 5: XÁC THỰC NGƯỜI DÙNG (Trung bình) ⭐⭐
13. [Đăng ký tài khoản](#giai-đoạn-5-xác-thực-người-dùng)
14. [Đăng nhập](#bước-14-đăng-nhập)
15. [Phân quyền admin/user](#bước-15-phân-quyền)

## GIAI ĐOẠN 6: GIỎ HÀNG (Khó) ⭐⭐⭐
16. [Session cart](#giai-đoạn-6-giỏ-hàng)
17. [Thêm/xóa/cập nhật giỏ hàng](#bước-17-thêmxóacập-nhật-giỏ-hàng)
18. [AJAX cập nhật số lượng](#bước-18-ajax-cập-nhật-số-lượng)

## GIAI ĐOẠN 7: ĐẶT HÀNG (Khó) ⭐⭐⭐
19. [Tạo đơn hàng](#giai-đoạn-7-đặt-hàng)
20. [Lưu order items](#bước-20-lưu-order-items)
21. [Trang đặt hàng thành công](#bước-21-trang-đặt-hàng-thành-công)

## GIAI ĐOẠN 8: QUẢN LÝ ĐÔN HÀNG (Khó) ⭐⭐⭐
22. [Danh sách đơn hàng](#giai-đoạn-8-quản-lý-đơn-hàng)
23. [Chi tiết đơn hàng](#bước-23-chi-tiết-đơn-hàng)
24. [Cập nhật trạng thái](#bước-24-cập-nhật-trạng-thái)

## GIAI ĐOẠN 9: TỒN KHO CƠ BẢN (Trung bình) ⭐⭐
25. [Thêm field stock_quantity](#giai-đoạn-9-quản-lý-tồn-kho-cơ-bản)
26. [Validate khi thêm giỏ hàng](#bước-26-validate-stock)
27. [Trừ kho khi xác nhận đơn](#bước-27-trừ-kho)

## GIAI ĐOẠN 10: TỒN KHO THEO SIZE (Rất khó) ⭐⭐⭐⭐
28. [Tạo bảng product_sizes](#giai-đoạn-10-tồn-kho-theo-size)
29. [Model ProductSize](#bước-29-model-productsize)
30. [Admin quản lý size stocks](#bước-30-admin-form-size)
31. [User chọn size](#bước-31-user-chọn-size)
32. [Cart theo size](#bước-32-cart-theo-size)
33. [Trừ kho theo size](#bước-33-trừ-kho-theo-size)

---

# GIAI ĐOẠN 1: THIẾT LẬP MÔI TRƯỜNG

## Bước 1: Thiết lập môi trường

### 1.1. Cài đặt PHP, PostgreSQL
```bash
# Windows: Cài XAMPP hoặc WAMP
# Mac: brew install php postgresql
# Linux: sudo apt install php postgresql
```

### 1.2. Tạo database
```bash
createdb -U postgres shopdb
```

### 1.3. Chạy file init database
```bash
psql -U postgres -d shopdb -f sql/init_database.sql
```

**Giải thích:**
- File `init_database.sql` chứa toàn bộ cấu trúc database
- Tạo sẵn 8 bảng chính
- Insert tài khoản admin mặc định

---

## Bước 2: Tạo cấu trúc thư mục

```
project/
├── app/
│   ├── Controllers/      # Xử lý logic nghiệp vụ
│   ├── Models/           # Tương tác với database
│   ├── views/            # Giao diện hiển thị
│   └── helpers.php       # Hàm tiện ích
├── config/
│   └── database.php      # Kết nối database
├── public/
│   ├── index.php         # Entry point (routing)
│   ├── uploads/          # Lưu ảnh upload
│   └── images/           # Ảnh tĩnh (banner, logo)
└── sql/
    └── init_database.sql # Script tạo database
```

**Giải thích MVC:**
- **Model**: Quản lý dữ liệu, tương tác database
- **View**: Hiển thị giao diện cho user
- **Controller**: Nhận request, xử lý logic, trả về view

---

## Bước 3: Kết nối database

**File: `config/database.php`**

```php
<?php
class Database
{
    private static $instance = null;

    public static function getInstance()
    {
        if (self::$instance === null) {
            try {
                // Thông tin kết nối
                $host = 'localhost';
                $dbname = 'shopdb';
                $username = 'postgres';
                $password = 'your_password'; // ⚠️ Đổi password của bạn

                // Tạo kết nối PDO
                self::$instance = new PDO(
                    "pgsql:host=$host;dbname=$dbname",
                    $username,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]
                );
            } catch (PDOException $e) {
                die("Lỗi kết nối database: " . $e->getMessage());
            }
        }

        return self::$instance;
    }
}

// Tạo biến global $pdo để sử dụng
$pdo = Database::getInstance();
```

**Giải thích:**
- **Singleton Pattern**: Chỉ tạo 1 kết nối duy nhất
- **PDO**: PHP Data Objects - An toàn hơn mysql_*
- **ERRMODE_EXCEPTION**: Hiển thị lỗi khi query sai
- **FETCH_ASSOC**: Trả về array associative (key = tên cột)

**Test kết nối:**
```php
<?php
require_once __DIR__ . '/config/database.php';

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    echo "Kết nối thành công! Có $count users.";
} catch (Exception $e) {
    echo "Lỗi: " . $e->getMessage();
}
```

---

## Bước 4: Tạo file helpers

**File: `app/helpers.php`**

```php
<?php
/**
 * HELPER FUNCTIONS
 * Các hàm tiện ích dùng chung trong project
 */

// ============================================================================
// 1. SESSION HELPERS
// ============================================================================

/**
 * Khởi động session nếu chưa có
 */
function start_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Kiểm tra user đã đăng nhập chưa
 */
function is_logged_in()
{
    start_session();
    return isset($_SESSION['user_id']);
}

/**
 * Lấy thông tin user đang đăng nhập
 */
function current_user()
{
    start_session();
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['user_name'] ?? null,
        'email' => $_SESSION['user_email'] ?? null,
        'role' => $_SESSION['user_role'] ?? 'customer'
    ];
}

/**
 * Kiểm tra user có phải admin không
 */
function is_admin()
{
    start_session();
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

/**
 * Yêu cầu user phải đăng nhập
 */
function require_login()
{
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Vui lòng đăng nhập để tiếp tục';
        header('Location: /auth/login');
        exit;
    }
}

/**
 * Yêu cầu user phải là admin
 */
function require_admin()
{
    require_login();
    if (!is_admin()) {
        $_SESSION['flash_error'] = 'Bạn không có quyền truy cập';
        header('Location: /');
        exit;
    }
}

// ============================================================================
// 2. SECURITY HELPERS
// ============================================================================

/**
 * Escape HTML để tránh XSS
 */
function e($string)
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Tạo CSRF token
 */
function csrf_token()
{
    start_session();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function csrf_verify()
{
    start_session();
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ============================================================================
// 3. FILE UPLOAD HELPERS
// ============================================================================

/**
 * Upload ảnh sản phẩm
 */
function upload_image($file)
{
    // Kiểm tra file có được upload không
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Vui lòng chọn file'];
    }

    // Kiểm tra kích thước (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['error' => 'File quá lớn (max 5MB)'];
    }

    // Kiểm tra định dạng
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed)) {
        return ['error' => 'Chỉ chấp nhận file ảnh (JPG, PNG, GIF, WEBP)'];
    }

    // Tạo tên file unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;

    // Di chuyển file vào thư mục uploads
    $uploadDir = __DIR__ . '/../public/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return ['filename' => $filename];
    }

    return ['error' => 'Lỗi khi upload file'];
}

/**
 * Xóa ảnh
 */
function delete_image($filename)
{
    if (empty($filename)) return;

    $path = __DIR__ . '/../public/uploads/' . $filename;
    if (file_exists($path)) {
        unlink($path);
    }
}

// ============================================================================
// 4. FORMAT HELPERS
// ============================================================================

/**
 * Format tiền VND
 */
function format_vnd($amount)
{
    return number_format($amount, 0, ',', '.') . 'đ';
}

/**
 * Format ngày tháng
 */
function format_date($date)
{
    return date('d/m/Y', strtotime($date));
}

/**
 * Format datetime
 */
function format_datetime($datetime)
{
    return date('d/m/Y H:i', strtotime($datetime));
}

// ============================================================================
// 5. FLASH MESSAGE HELPERS
// ============================================================================

/**
 * Hiển thị flash message
 */
function flash_message()
{
    start_session();

    if (isset($_SESSION['flash_success'])) {
        echo '<div class="alert alert-success alert-dismissible fade show">';
        echo '<i class="bi bi-check-circle"></i> ' . e($_SESSION['flash_success']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['flash_success']);
    }

    if (isset($_SESSION['flash_error'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show">';
        echo '<i class="bi bi-exclamation-triangle"></i> ' . e($_SESSION['flash_error']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['flash_error']);
    }
}
```

**Giải thích các hàm:**

1. **Session helpers**: Quản lý đăng nhập, phân quyền
2. **Security helpers**:
   - `e()`: Escape HTML tránh XSS attack
   - `csrf_token()`: Tạo token chống CSRF attack
3. **File upload**: Validate, upload, xóa ảnh
4. **Format**: Định dạng tiền, ngày tháng
5. **Flash message**: Hiển thị thông báo 1 lần

---

# GIAI ĐOẠN 2: XÂY DỰNG LAYOUT

## Bước 5: Tạo layout chung

**File: `app/views/layout.php`**

```php
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Shop Quần Áo Thời Trang' ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #dc3545;
            --secondary-color: #6c757d;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .navbar-brand {
            font-weight: bold;
            color: var(--primary-color) !important;
        }

        footer {
            margin-top: auto;
            background-color: #f8f9fa;
            padding: 20px 0;
        }
    </style>
</head>
<body>
    <!-- HEADER / NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="/">
                <i class="bi bi-shop"></i> FASHION SHOP
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Left Menu -->
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/">
                            <i class="bi bi-house"></i> Trang chủ
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/products">
                            <i class="bi bi-bag"></i> Sản phẩm
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/about">
                            <i class="bi bi-info-circle"></i> Giới thiệu
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/contact">
                            <i class="bi bi-envelope"></i> Liên hệ
                        </a>
                    </li>
                </ul>

                <!-- Right Menu -->
                <ul class="navbar-nav">
                    <!-- Search -->
                    <li class="nav-item">
                        <form method="GET" action="/search" class="d-flex me-2">
                            <input class="form-control form-control-sm" type="search"
                                   name="q" placeholder="Tìm kiếm...">
                        </form>
                    </li>

                    <!-- Cart -->
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="/cart">
                            <i class="bi bi-cart3"></i> Giỏ hàng
                            <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?= count($_SESSION['cart']) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <!-- User Menu -->
                    <?php if (is_logged_in()): ?>
                        <?php $user = current_user(); ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?= e($user['name']) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if (is_admin()): ?>
                                    <li><a class="dropdown-item" href="/admin/products">
                                        <i class="bi bi-gear"></i> Quản lý
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="/orders">
                                    <i class="bi bi-receipt"></i> Đơn hàng của tôi
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="/auth/logout">
                                    <i class="bi bi-box-arrow-right"></i> Đăng xuất
                                </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/auth/login">
                                <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- FLASH MESSAGES -->
    <div class="container mt-3">
        <?php flash_message(); ?>
    </div>

    <!-- MAIN CONTENT -->
    <main>
        <?= $content ?? '' ?>
    </main>

    <!-- FOOTER -->
    <footer class="mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>FASHION SHOP</h5>
                    <p>Shop quần áo thời trang uy tín, chất lượng cao</p>
                </div>
                <div class="col-md-4">
                    <h5>Liên hệ</h5>
                    <p>
                        <i class="bi bi-geo-alt"></i> Đại học Cần Thơ<br>
                        <i class="bi bi-telephone"></i> 0123-456-789<br>
                        <i class="bi bi-envelope"></i> shop@fashion.com
                    </p>
                </div>
                <div class="col-md-4">
                    <h5>Theo dõi chúng tôi</h5>
                    <a href="#" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="#" class="btn btn-outline-danger btn-sm me-2">
                        <i class="bi bi-instagram"></i>
                    </a>
                    <a href="#" class="btn btn-outline-info btn-sm">
                        <i class="bi bi-twitter"></i>
                    </a>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; 2025 Fashion Shop. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
```

**Giải thích:**
- **Layout dùng chung** cho tất cả trang
- **Navbar**: Menu điều hướng, cart counter, user dropdown
- **Flash message**: Hiển thị thông báo
- **Content**: Nội dung từng trang được inject vào `<?= $content ?>`
- **Footer**: Thông tin liên hệ, social

---

## Bước 6: Trang chủ cơ bản

**File: `app/Controllers/HomeController.php`**

```php
<?php
require_once __DIR__ . '/../Models/Product.php';

class HomeController
{
    public function index()
    {
        // Lấy 8 sản phẩm mới nhất
        $productModel = new Product();
        $latest = $productModel->latest(8);

        // Include view
        include __DIR__ . '/../views/home.php';
    }
}
```

**File: `app/views/home.php`**

```php
<?php ob_start(); ?>

<style>
body {
  background: #f8f9fa;
}

/* Banner */
.banner {
  position: relative;
  width: 100%;
  height: 400px;
  overflow: hidden;
  margin-bottom: 30px;
}

.banner img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.banner-text {
  position: absolute;
  left: 50%;
  bottom: 20px;
  transform: translateX(-50%);
  background: rgba(0, 0, 0, 0.6);
  color: #fff;
  padding: 15px 30px;
  border-radius: 8px;
  font-size: 24px;
  font-weight: bold;
}

/* Product Grid */
.product-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 25px;
  padding: 0 15px;
  max-width: 1200px;
  margin: auto;
}

/* Product Card */
.product-card {
  background: white;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  transition: transform 0.3s, box-shadow 0.3s;
  cursor: pointer;
}

.product-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.product-image {
  width: 100%;
  height: 250px;
  object-fit: cover;
}

.product-info {
  padding: 15px;
  text-align: center;
}

.product-name {
  font-weight: 600;
  color: #333;
  margin-bottom: 10px;
  font-size: 16px;
}

.product-price {
  color: #dc3545;
  font-weight: bold;
  font-size: 18px;
  margin-bottom: 10px;
}

.btn-buy {
  background: #dc3545;
  color: white;
  border: none;
  padding: 8px 20px;
  border-radius: 5px;
  text-decoration: none;
  display: inline-block;
  transition: background 0.3s;
}

.btn-buy:hover {
  background: #b71c1c;
  color: white;
}
</style>

<!-- Banner -->
<div class="banner">
  <img src="/images/banner-fashion-1.jpg" alt="Banner"
       onerror="this.src='https://via.placeholder.com/1200x400?text=FASHION+SHOP'">
  <div class="banner-text">
    🔥 SALE 30% - MẪU MỚI MỖI TUẦN
  </div>
</div>

<!-- Product Section -->
<div class="container my-5">
  <h2 class="text-center text-danger mb-4">
    <i class="bi bi-star-fill"></i> SẢN PHẨM MỚI NHẤT
  </h2>

  <div class="product-list">
    <?php foreach ($latest as $product): ?>
      <div class="product-card">
        <img src="/uploads/<?= e($product['image']) ?>"
             class="product-image"
             alt="<?= e($product['name']) ?>"
             onerror="this.src='https://via.placeholder.com/300x300?text=No+Image'">

        <div class="product-info">
          <div class="product-name"><?= e($product['name']) ?></div>
          <div class="product-price"><?= format_vnd($product['price']) ?></div>
          <a href="/products?action=detail&id=<?= $product['id'] ?>" class="btn-buy">
            Xem chi tiết
          </a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
```

**Giải thích:**
- `ob_start()` và `ob_get_clean()`: Buffer output để lưu vào `$content`
- Grid layout: Tự động responsive
- `onerror`: Hiển thị placeholder nếu ảnh không tồn tại
- Helper functions: `e()`, `format_vnd()`

---

**File: `public/index.php` - Entry Point**

```php
<?php
// Load helpers và database
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../config/database.php';

// Start session
start_session();

// Get request path
$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

// ROUTING
switch ($path) {
    // Trang chủ
    case '':
        require_once __DIR__ . '/../app/Controllers/HomeController.php';
        (new HomeController())->index();
        break;

    // TODO: Thêm các routes khác ở đây

    // 404
    default:
        http_response_code(404);
        echo '<h1>404 - Không tìm thấy trang</h1>';
        break;
}
```

**Test:**
1. Mở trình duyệt: `http://localhost:8000`
2. Bạn sẽ thấy trang chủ với banner và sản phẩm mới nhất

---

# 🎯 TIẾP TỤC CODING

Đây là phần foundation (nền tảng). Tiếp theo bạn sẽ code:

## GIAI ĐOẠN 3: QUẢN LÝ SẢN PHẨM

Tôi sẽ tiếp tục viết các phần còn lại trong file này. Bạn muốn tôi:
1. **Viết tiếp tất cả các giai đoạn** (rất dài, ~3000 dòng)
2. **Chia thành nhiều file MD** theo từng giai đoạn
3. **Chỉ viết outline** chi tiết hơn, bạn tự code theo

Bạn chọn cách nào? 🤔
