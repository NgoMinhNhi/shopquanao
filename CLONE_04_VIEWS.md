# HƯỚNG DẪN CLONE PROJECT - PHẦN 4: VIEWS (GIAO DIỆN)

## MỤC LỤC
1. [Giới thiệu về Views](#1-giới-thiệu-về-views)
2. [Layout chính](#2-layout-chính)
3. [Trang chủ và giới thiệu](#3-trang-chủ-và-giới-thiệu)
4. [Trang sản phẩm](#4-trang-sản-phẩm)
5. [Giỏ hàng và thanh toán](#5-giỏ-hàng-và-thanh-toán)
6. [Trang quản trị](#6-trang-quản-trị)
7. [Trang đăng nhập/đăng ký](#7-trang-đăng-nhậpđăng-ký)

---

## 1. GIỚI THIỆU VỀ VIEWS

### Views là gì?
**Views** (Giao diện) là tầng **Presentation** trong mô hình MVC:
- **Nhiệm vụ**: Hiển thị dữ liệu cho người dùng
- **Ngôn ngữ**: HTML + PHP (embedded)
- **Không chứa**: Logic phức tạp, truy vấn database
- **Chỉ chứa**: Vòng lặp đơn giản, điều kiện hiển thị, format dữ liệu

### Cấu trúc thư mục Views
```
app/views/
├── layout.php              ← Layout chính (navbar, footer)
├── home.php                ← Trang chủ
├── contact.php             ← Trang liên hệ
├── products/
│   ├── list.php           ← Danh sách sản phẩm
│   ├── detail.php         ← Chi tiết sản phẩm
│   └── admin_form.php     ← Form thêm/sửa sản phẩm (admin)
├── cart.php                ← Giỏ hàng
├── checkout_form.php       ← Form điền thông tin đặt hàng
├── checkout_success.php    ← Trang đặt hàng thành công
├── orders/
│   └── list.php           ← Danh sách đơn hàng của user
├── admin/
│   ├── admin_list.php     ← Quản lý sản phẩm (admin)
│   ├── orders.php         ← Danh sách đơn hàng (admin)
│   └── order_detail.php   ← Chi tiết đơn hàng (admin)
└── auth/
    ├── login.php          ← Trang đăng nhập
    └── register.php       ← Trang đăng ký
```

### Quy tắc khi viết Views
1. **Sử dụng short echo syntax**: `<?= $variable ?>` thay vì `<?php echo $variable; ?>`
2. **Luôn escape output**: `<?= escape($data) ?>` để tránh XSS
3. **Tách logic hiển thị**: Nếu cần logic phức tạp, xử lý ở Controller trước
4. **Sử dụng helper functions**: Gọi các hàm từ `app/helpers.php`

---

## 2. LAYOUT CHÍNH

### File: `app/views/layout.php`

Layout chính là **template wrapper** bao quanh tất cả các trang. Nó chứa:
- Thẻ `<head>` với CSS (Bootstrap 5)
- Navbar (thanh điều hướng)
- Flash messages (thông báo tạm thời)
- Content area (`<?= $content ?>`)
- Footer
- JavaScript (Bootstrap Bundle)

```php
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Shop Quần Áo Thời Trang' ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome (icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #e74c3c;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 56px; /* Navbar height */
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, #34495e 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }

        .nav-link {
            transition: all 0.3s;
        }

        .nav-link:hover {
            transform: translateY(-2px);
        }

        .badge-cart {
            position: absolute;
            top: -5px;
            right: -10px;
            background: var(--secondary-color);
        }

        footer {
            background: var(--primary-color);
            color: white;
            margin-top: 4rem;
            padding: 2rem 0;
        }

        .product-card {
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .btn-primary {
            background: var(--secondary-color);
            border-color: var(--secondary-color);
        }

        .btn-primary:hover {
            background: #c0392b;
            border-color: #c0392b;
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="/">
                <i class="fas fa-store"></i> Fashion Shop
            </a>

            <!-- Mobile toggle button -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Left menu -->
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/">
                            <i class="fas fa-home"></i> Trang chủ
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/products">
                            <i class="fas fa-tshirt"></i> Sản phẩm
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/contact">
                            <i class="fas fa-envelope"></i> Liên hệ
                        </a>
                    </li>
                </ul>

                <!-- Right menu -->
                <ul class="navbar-nav">
                    <!-- Cart -->
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="/cart">
                            <i class="fas fa-shopping-cart"></i> Giỏ hàng
                            <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                                <span class="badge bg-danger badge-cart">
                                    <?= count($_SESSION['cart']) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <!-- User menu -->
                    <?php if (is_logged_in()): ?>
                        <!-- Admin menu -->
                        <?php if (is_admin()): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                    <i class="fas fa-user-shield"></i> Admin
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/admin/products">Quản lý sản phẩm</a></li>
                                    <li><a class="dropdown-item" href="/admin/orders">Quản lý đơn hàng</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>

                        <!-- User profile -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> Tài khoản
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="/orders">Đơn hàng của tôi</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/logout">Đăng xuất</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Guest menu -->
                        <li class="nav-item">
                            <a class="nav-link" href="/login">
                                <i class="fas fa-sign-in-alt"></i> Đăng nhập
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/register">
                                <i class="fas fa-user-plus"></i> Đăng ký
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- FLASH MESSAGES -->
    <?php if ($flash_success = flash_get('flash_success')): ?>
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= escape($flash_success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($flash_error = flash_get('flash_error')): ?>
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= escape($flash_error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>

    <!-- MAIN CONTENT -->
    <main class="container my-4">
        <?= $content ?>
    </main>

    <!-- FOOTER -->
    <footer class="text-center">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fas fa-store"></i> Fashion Shop</h5>
                    <p>Thời trang chất lượng cao</p>
                </div>
                <div class="col-md-4">
                    <h5><i class="fas fa-map-marker-alt"></i> Địa chỉ</h5>
                    <p>123 Đường ABC, Quận XYZ, TP.HCM</p>
                </div>
                <div class="col-md-4">
                    <h5><i class="fas fa-phone"></i> Liên hệ</h5>
                    <p>Email: info@fashionshop.vn<br>SĐT: 0123-456-789</p>
                </div>
            </div>
            <hr class="bg-light">
            <p>&copy; <?= date('Y') ?> Fashion Shop. All rights reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle (includes Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JS -->
    <script>
        // Auto-hide flash messages after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
```

### GIẢI THÍCH LAYOUT

#### 1. **Cấu trúc chung**
```php
<!DOCTYPE html>
<html>
<head>...</head>
<body>
    <nav>...</nav>           ← Thanh điều hướng
    <!-- Flash messages --> ← Thông báo tạm thời
    <main>
        <?= $content ?>     ← Nội dung trang
    </main>
    <footer>...</footer>     ← Chân trang
</body>
</html>
```

**Nguyên lý hoạt động**:
- Controller gọi `render('view_name', $data)`
- Helper function `render()` sẽ:
  1. Load file view → lưu output vào biến `$content`
  2. Load `layout.php` → truyền biến `$content` vào
  3. Echo toàn bộ HTML

#### 2. **Navbar với dropdown**
```php
<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
        <i class="fas fa-user"></i> Tài khoản
    </a>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="/orders">Đơn hàng của tôi</a></li>
        <li><a class="dropdown-item" href="/logout">Đăng xuất</a></li>
    </ul>
</li>
```

**Bootstrap 5 dropdown**:
- `dropdown-toggle`: Hiển thị mũi tên xuống
- `data-bs-toggle="dropdown"`: JavaScript sẽ xử lý click
- `dropdown-menu`: Container chứa các items
- `dropdown-item`: Từng link trong menu

#### 3. **Cart badge (số lượng giỏ hàng)**
```php
<a class="nav-link position-relative" href="/cart">
    <i class="fas fa-shopping-cart"></i> Giỏ hàng
    <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
        <span class="badge bg-danger badge-cart">
            <?= count($_SESSION['cart']) ?>
        </span>
    <?php endif; ?>
</a>
```

**CSS positioning**:
```css
.badge-cart {
    position: absolute;
    top: -5px;
    right: -10px;
}
```
- Badge được đặt `absolute` so với link (có `position: relative`)
- Hiển thị ở góc trên-phải của icon

#### 4. **Flash messages tự động ẩn**
```javascript
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000); // 5 seconds
```

**Bootstrap Alert API**:
- `new bootstrap.Alert(element)`: Tạo instance
- `.close()`: Trigger animation fade out và xóa element

#### 5. **Responsive navbar**
```php
<button class="navbar-toggler" type="button" data-bs-toggle="collapse"
        data-bs-target="#navbarNav">
    <span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="navbarNav">
    <!-- Menu items -->
</div>
```

**Cách hoạt động trên mobile**:
- Màn hình lớn: Menu hiển thị ngang
- Màn hình nhỏ: Menu collapse thành nút hamburger (☰)
- Click nút → JavaScript toggle class `show` → Menu dropdown

---

## 3. TRANG CHỦ VÀ GIỚI THIỆU

### File: `app/views/home.php`

Trang chủ hiển thị:
- Banner chào mừng
- Sản phẩm nổi bật (featured products)
- Danh mục sản phẩm

```php
<!-- HERO SECTION -->
<div class="row mb-5">
    <div class="col-12">
        <div class="p-5 text-center bg-light rounded-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <h1 class="display-4 fw-bold">
                <i class="fas fa-tshirt"></i> Chào mừng đến Fashion Shop
            </h1>
            <p class="lead">Khám phá bộ sưu tập thời trang mới nhất</p>
            <a href="/products" class="btn btn-light btn-lg">
                <i class="fas fa-shopping-bag"></i> Xem sản phẩm
            </a>
        </div>
    </div>
</div>

<!-- FEATURED PRODUCTS -->
<div class="row mb-5">
    <div class="col-12">
        <h2 class="text-center mb-4">
            <i class="fas fa-star text-warning"></i> Sản phẩm nổi bật
        </h2>
    </div>

    <?php if (!empty($featuredProducts)): ?>
        <?php foreach ($featuredProducts as $product): ?>
            <div class="col-md-3 mb-4">
                <div class="card product-card h-100">
                    <!-- Product image -->
                    <img src="/uploads/<?= escape($product['image']) ?>"
                         class="card-img-top"
                         alt="<?= escape($product['name']) ?>"
                         style="height: 250px; object-fit: cover;">

                    <div class="card-body">
                        <h5 class="card-title"><?= escape($product['name']) ?></h5>
                        <p class="card-text text-muted">
                            <?= escape(mb_substr($product['description'], 0, 80)) ?>...
                        </p>

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="h5 text-danger mb-0">
                                <?= number_format($product['price']) ?>₫
                            </span>

                            <?php if ($product['stock_quantity'] > 0): ?>
                                <span class="badge bg-success">Còn hàng</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Hết hàng</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-footer bg-transparent">
                        <a href="/products/<?= escape($product['slug']) ?>"
                           class="btn btn-primary w-100">
                            <i class="fas fa-eye"></i> Xem chi tiết
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle"></i> Chưa có sản phẩm nào
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- CATEGORIES -->
<div class="row">
    <div class="col-12">
        <h2 class="text-center mb-4">
            <i class="fas fa-tags"></i> Danh mục sản phẩm
        </h2>
    </div>

    <?php if (!empty($categories)): ?>
        <?php foreach ($categories as $category): ?>
            <div class="col-md-4 mb-4">
                <a href="/products?category=<?= $category['id'] ?>"
                   class="text-decoration-none">
                    <div class="card text-center h-100 shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-folder-open fa-3x text-primary mb-3"></i>
                            <h5 class="card-title"><?= escape($category['name']) ?></h5>
                            <p class="card-text text-muted">
                                <?= escape($category['description']) ?>
                            </p>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
```

### GIẢI THÍCH TRANG CHỦ

#### 1. **Hero Section (Banner lớn)**
```php
<div class="p-5 text-center bg-light rounded-3"
     style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <h1 class="display-4 fw-bold">...</h1>
    <a href="/products" class="btn btn-light btn-lg">Xem sản phẩm</a>
</div>
```

**Bootstrap utility classes**:
- `p-5`: Padding lớn
- `text-center`: Căn giữa text
- `rounded-3`: Bo tròn góc
- `display-4`: Font size lớn cho heading
- `fw-bold`: Font weight bold
- `btn-lg`: Button size lớn

**Gradient background**:
```css
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
```
- `135deg`: Góc chéo từ trái-trên sang phải-dưới
- Chuyển màu từ tím nhạt (#667eea) sang tím đậm (#764ba2)

#### 2. **Product card với hover effect**
```php
<div class="card product-card h-100">
    <img src="/uploads/<?= escape($product['image']) ?>"
         style="height: 250px; object-fit: cover;">
    ...
</div>
```

**CSS cho hover effect**:
```css
.product-card {
    transition: transform 0.3s, box-shadow 0.3s;
}

.product-card:hover {
    transform: translateY(-5px);  /* Nâng lên 5px */
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}
```

**object-fit: cover**:
- Ảnh sẽ được scale để fill toàn bộ box
- Giữ nguyên tỷ lệ (aspect ratio)
- Crop phần thừa nếu cần

#### 3. **Truncate text (cắt ngắn mô tả)**
```php
<?= escape(mb_substr($product['description'], 0, 80)) ?>...
```

- `mb_substr()`: Cắt chuỗi có hỗ trợ UTF-8 (tiếng Việt)
- `substr()` thường: Chỉ hỗ trợ ASCII, sẽ lỗi với tiếng Việt
- Lấy 80 ký tự đầu + "..."

#### 4. **Flexbox alignment**
```php
<div class="d-flex justify-content-between align-items-center">
    <span class="h5 text-danger">100.000₫</span>
    <span class="badge bg-success">Còn hàng</span>
</div>
```

**Bootstrap flexbox utilities**:
- `d-flex`: Display flex
- `justify-content-between`: Space-between (đẩy 2 bên)
- `align-items-center`: Căn giữa theo chiều dọc

---

### File: `app/views/contact.php`

```php
<div class="row justify-content-center">
    <div class="col-md-8">
        <h1 class="mb-4">
            <i class="fas fa-envelope"></i> Liên hệ với chúng tôi
        </h1>

        <div class="card shadow">
            <div class="card-body">
                <form method="POST" action="/contact">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-user"></i> Họ tên
                        </label>
                        <input type="text" name="name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-envelope"></i> Email
                        </label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-comment"></i> Nội dung
                        </label>
                        <textarea name="message" class="form-control" rows="5" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="fas fa-paper-plane"></i> Gửi tin nhắn
                    </button>
                </form>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-4 text-center">
                <i class="fas fa-map-marker-alt fa-3x text-primary mb-2"></i>
                <h5>Địa chỉ</h5>
                <p>123 Đường ABC, Quận XYZ, TP.HCM</p>
            </div>
            <div class="col-md-4 text-center">
                <i class="fas fa-phone fa-3x text-primary mb-2"></i>
                <h5>Điện thoại</h5>
                <p>0123-456-789</p>
            </div>
            <div class="col-md-4 text-center">
                <i class="fas fa-envelope fa-3x text-primary mb-2"></i>
                <h5>Email</h5>
                <p>info@fashionshop.vn</p>
            </div>
        </div>
    </div>
</div>
```

---

## 4. TRANG SẢN PHẨM

### File: `app/views/products/list.php`

Danh sách sản phẩm với:
- Thanh tìm kiếm
- Lọc theo danh mục
- Phân trang (pagination)

```php
<div class="row">
    <!-- SIDEBAR: Search & Filter -->
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-filter"></i> Tìm kiếm & Lọc
            </div>
            <div class="card-body">
                <form method="GET" action="/products">
                    <!-- Search box -->
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-search"></i> Tìm kiếm
                        </label>
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Tên sản phẩm..."
                               value="<?= escape($_GET['search'] ?? '') ?>">
                    </div>

                    <!-- Category filter -->
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-folder"></i> Danh mục
                        </label>
                        <select name="category" class="form-select">
                            <option value="">-- Tất cả --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"
                                    <?= (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= escape($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Price range -->
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-tag"></i> Giá
                        </label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number"
                                       name="min_price"
                                       class="form-control form-control-sm"
                                       placeholder="Từ"
                                       value="<?= escape($_GET['min_price'] ?? '') ?>">
                            </div>
                            <div class="col-6">
                                <input type="number"
                                       name="max_price"
                                       class="form-control form-control-sm"
                                       placeholder="Đến"
                                       value="<?= escape($_GET['max_price'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Lọc
                    </button>

                    <a href="/products" class="btn btn-outline-secondary w-100 mt-2">
                        <i class="fas fa-redo"></i> Xóa bộ lọc
                    </a>
                </form>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT: Product Grid -->
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <i class="fas fa-tshirt"></i> Sản phẩm
                <?php if (!empty($_GET['search'])): ?>
                    <small class="text-muted">(Kết quả: "<?= escape($_GET['search']) ?>")</small>
                <?php endif; ?>
            </h2>

            <div>
                Tìm thấy <strong><?= $total ?></strong> sản phẩm
            </div>
        </div>

        <!-- Product grid -->
        <?php if (!empty($products)): ?>
            <div class="row">
                <?php foreach ($products as $product): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card product-card h-100">
                            <img src="/uploads/<?= escape($product['image']) ?>"
                                 class="card-img-top"
                                 alt="<?= escape($product['name']) ?>"
                                 style="height: 200px; object-fit: cover;">

                            <div class="card-body">
                                <h5 class="card-title"><?= escape($product['name']) ?></h5>

                                <p class="text-muted small mb-2">
                                    <i class="fas fa-folder"></i>
                                    <?= escape($product['category_name'] ?? 'Chưa phân loại') ?>
                                </p>

                                <p class="card-text">
                                    <?= escape(mb_substr($product['description'], 0, 60)) ?>...
                                </p>

                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="h5 text-danger mb-0">
                                        <?= number_format($product['price']) ?>₫
                                    </span>

                                    <?php if ($product['stock_quantity'] > 0): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-check"></i> Còn hàng
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Hết hàng</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-footer bg-transparent">
                                <a href="/products/<?= escape($product['slug']) ?>"
                                   class="btn btn-outline-primary w-100">
                                    <i class="fas fa-eye"></i> Xem chi tiết
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- PAGINATION -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Product pagination">
                    <ul class="pagination justify-content-center">
                        <!-- Previous button -->
                        <li class="page-item <?= ($currentPage <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $currentPage - 1 ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>

                        <!-- Page numbers -->
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $currentPage): ?>
                                <li class="page-item active">
                                    <span class="page-link"><?= $i ?></span>
                                </li>
                            <?php elseif ($i == 1 || $i == $totalPages || abs($i - $currentPage) <= 2): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $i ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php elseif (abs($i - $currentPage) == 3): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <!-- Next button -->
                        <li class="page-item <?= ($currentPage >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $currentPage + 1 ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-warning text-center">
                <i class="fas fa-exclamation-triangle"></i>
                Không tìm thấy sản phẩm nào
            </div>
        <?php endif; ?>
    </div>
</div>
```

### GIẢI THÍCH PRODUCT LIST

#### 1. **Preserve query params in pagination**
```php
<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>
```

**Giải thích từng bước**:
```php
// Bước 1: Lọc bỏ key 'page' khỏi $_GET
array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)

// Bước 2: Build query string
http_build_query([...])

// Kết quả: "search=ao&category=1&min_price=100000"
```

**Tại sao cần?**
- Khi click pagination, muốn giữ lại filter (search, category, price)
- Nhưng phải loại bỏ `page` cũ để thay bằng page mới
- Ví dụ: `/products?search=ao&category=1&page=2`

#### 2. **Smart pagination (hiển thị ... khi nhiều trang)**
```php
<?php if ($i == 1 || $i == $totalPages || abs($i - $currentPage) <= 2): ?>
    <!-- Show page number -->
<?php elseif (abs($i - $currentPage) == 3): ?>
    <li class="page-item disabled"><span class="page-link">...</span></li>
<?php endif; ?>
```

**Logic**:
- Luôn hiển thị: Trang 1, trang cuối, trang hiện tại ± 2
- Nếu có khoảng trống > 1 trang → hiển thị "..."

**Ví dụ với totalPages = 20, currentPage = 10**:
```
[1] ... [8] [9] [10] [11] [12] ... [20]
```

#### 3. **Select dropdown retain value**
```php
<select name="category">
    <option value="">-- Tất cả --</option>
    <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>"
            <?= (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : '' ?>>
            <?= escape($cat['name']) ?>
        </option>
    <?php endforeach; ?>
</select>
```

**Tại sao cần `selected`?**
- Khi submit form, browser reload trang
- Nếu không có `selected`, dropdown sẽ reset về default
- So sánh `$_GET['category']` với từng option → đánh dấu `selected`

---

### File: `app/views/products/detail.php`

Chi tiết sản phẩm với:
- Ảnh lớn
- Thông tin sản phẩm
- Chọn size (radio buttons)
- Thêm vào giỏ hàng

```php
<div class="row">
    <!-- Product Image -->
    <div class="col-md-6">
        <div class="card">
            <img src="/uploads/<?= escape($product['image']) ?>"
                 class="card-img-top"
                 alt="<?= escape($product['name']) ?>"
                 style="width: 100%; height: 500px; object-fit: cover;">
        </div>
    </div>

    <!-- Product Info -->
    <div class="col-md-6">
        <h1 class="mb-3"><?= escape($product['name']) ?></h1>

        <div class="mb-3">
            <span class="badge bg-primary">
                <i class="fas fa-folder"></i>
                <?= escape($product['category_name'] ?? 'Chưa phân loại') ?>
            </span>
        </div>

        <h2 class="text-danger mb-4">
            <?= number_format($product['price']) ?>₫
        </h2>

        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-info-circle"></i> Mô tả sản phẩm
            </div>
            <div class="card-body">
                <?= nl2br(escape($product['description'])) ?>
            </div>
        </div>

        <!-- SIZES SECTION -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-ruler"></i> Chọn size
            </div>
            <div class="card-body">
                <?php if (!empty($sizes)): ?>
                    <form id="addToCartForm" method="GET" action="/cart/add">
                        <input type="hidden" name="id" value="<?= $product['id'] ?>">

                        <div class="mb-3">
                            <div class="btn-group" role="group">
                                <?php foreach ($sizes as $size): ?>
                                    <?php
                                    $isAvailable = $size['stock_quantity'] > 0;
                                    $disabled = !$isAvailable ? 'disabled' : '';
                                    ?>

                                    <input type="radio"
                                           class="btn-check"
                                           name="size"
                                           id="size_<?= $size['size'] ?>"
                                           value="<?= $size['size'] ?>"
                                           required
                                           <?= $disabled ?>>

                                    <label class="btn btn-outline-primary <?= $disabled ?>"
                                           for="size_<?= $size['size'] ?>">
                                        <?= $size['size'] ?>
                                        <br>
                                        <small class="<?= $isAvailable ? 'text-success' : 'text-muted' ?>">
                                            <?php if ($isAvailable): ?>
                                                (Còn <?= $size['stock_quantity'] ?>)
                                            <?php else: ?>
                                                (Hết hàng)
                                            <?php endif; ?>
                                        </small>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-sort-numeric-up"></i> Số lượng
                            </label>
                            <input type="number"
                                   name="quantity"
                                   class="form-control"
                                   value="1"
                                   min="1"
                                   max="10"
                                   required>
                        </div>

                        <?php if ($product['stock_quantity'] > 0): ?>
                            <button type="submit" class="btn btn-danger btn-lg w-100">
                                <i class="fas fa-cart-plus"></i> Thêm vào giỏ hàng
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary btn-lg w-100" disabled>
                                <i class="fas fa-times"></i> Hết hàng
                            </button>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        Sản phẩm tạm thời hết hàng
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Additional Info -->
        <div class="card">
            <div class="card-body">
                <h5><i class="fas fa-truck"></i> Thông tin giao hàng</h5>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success"></i> Miễn phí vận chuyển với đơn hàng > 500.000₫</li>
                    <li><i class="fas fa-check text-success"></i> Giao hàng toàn quốc trong 3-5 ngày</li>
                    <li><i class="fas fa-check text-success"></i> Đổi trả trong 7 ngày</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// Client-side validation: Check size selected before submit
document.getElementById('addToCartForm').addEventListener('submit', function(e) {
    const sizeSelected = document.querySelector('input[name="size"]:checked');

    if (!sizeSelected) {
        e.preventDefault();
        alert('Vui lòng chọn size');
        return false;
    }
});
</script>
```

### GIẢI THÍCH PRODUCT DETAIL

#### 1. **Radio buttons với Bootstrap 5**
```php
<input type="radio" class="btn-check" name="size" id="size_M" value="M" required>
<label class="btn btn-outline-primary" for="size_M">
    M<br><small>(Còn 10)</small>
</label>
```

**Bootstrap 5 button group**:
- `btn-check`: Input ẩn
- `for="size_M"`: Click label sẽ trigger input
- `btn-outline-primary`: Style button
- Khi checked → tự động thêm class `active`

**CSS (Bootstrap tự động thêm)**:
```css
.btn-check:checked + .btn {
    background-color: #0d6efd;
    color: white;
}
```

#### 2. **Disable size hết hàng**
```php
<?php
$isAvailable = $size['stock_quantity'] > 0;
$disabled = !$isAvailable ? 'disabled' : '';
?>

<input type="radio" <?= $disabled ?>>
<label class="btn <?= $disabled ?>">...</label>
```

**Kết quả**:
- Size còn hàng: Click được
- Size hết hàng: `disabled` → không click được, màu xám

#### 3. **nl2br() - Convert newlines to <br>**
```php
<?= nl2br(escape($product['description'])) ?>
```

**Tại sao cần?**
- User nhập mô tả với nhiều dòng (Enter)
- Database lưu: `"Dòng 1\nDòng 2"`
- HTML render: Bỏ qua `\n`, hiển thị 1 dòng dài
- `nl2br()`: Chuyển `\n` → `<br>` để xuống dòng

**Thứ tự quan trọng**:
```php
nl2br(escape($text))  // ✓ Đúng: Escape trước, sau đó thêm <br>
escape(nl2br($text))  // ✗ Sai: <br> sẽ bị escape thành &lt;br&gt;
```

#### 4. **Client-side validation**
```javascript
document.getElementById('addToCartForm').addEventListener('submit', function(e) {
    const sizeSelected = document.querySelector('input[name="size"]:checked');

    if (!sizeSelected) {
        e.preventDefault(); // Chặn submit
        alert('Vui lòng chọn size');
        return false;
    }
});
```

**querySelector với :checked**:
- `:checked`: Pseudo-class CSS
- Chỉ select radio/checkbox đang được tick
- Nếu null → chưa chọn

---

## 5. GIỎ HÀNG VÀ THANH TOÁN

### File: `app/views/cart.php`

```php
<h1 class="mb-4">
    <i class="fas fa-shopping-cart"></i> Giỏ hàng của bạn
</h1>

<?php if (!empty($cartItems)): ?>
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Size</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Tổng</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $key => $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="/uploads/<?= escape($item['image']) ?>"
                                                 alt="<?= escape($item['name']) ?>"
                                                 style="width: 60px; height: 60px; object-fit: cover;"
                                                 class="me-3">
                                            <div>
                                                <strong><?= escape($item['name']) ?></strong><br>
                                                <small class="text-muted">
                                                    <?= escape($item['category_name']) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?= escape($item['size']) ?></span>
                                    </td>
                                    <td><?= number_format($item['price']) ?>₫</td>
                                    <td>
                                        <div class="input-group" style="width: 130px;">
                                            <button class="btn btn-sm btn-outline-secondary"
                                                    onclick="updateQuantity('<?= $key ?>', -1)">
                                                <i class="fas fa-minus"></i>
                                            </button>

                                            <input type="number"
                                                   id="qty_<?= $key ?>"
                                                   class="form-control form-control-sm text-center"
                                                   value="<?= $item['quantity'] ?>"
                                                   min="1"
                                                   readonly>

                                            <button class="btn btn-sm btn-outline-secondary"
                                                    onclick="updateQuantity('<?= $key ?>', 1)">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        <strong class="text-danger">
                                            <?= number_format($item['price'] * $item['quantity']) ?>₫
                                        </strong>
                                    </td>
                                    <td>
                                        <a href="/cart/remove?key=<?= urlencode($key) ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Xóa sản phẩm này?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-calculator"></i> Tổng tiền
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Tạm tính:</span>
                        <strong><?= number_format($subtotal) ?>₫</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Phí vận chuyển:</span>
                        <strong><?= number_format($shippingFee) ?>₫</strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <h5>Tổng cộng:</h5>
                        <h5 class="text-danger"><?= number_format($total) ?>₫</h5>
                    </div>

                    <?php if (is_logged_in()): ?>
                        <a href="/cart/checkout" class="btn btn-danger btn-lg w-100">
                            <i class="fas fa-credit-card"></i> Thanh toán
                        </a>
                    <?php else: ?>
                        <a href="/login?redirect=/cart/checkout" class="btn btn-warning btn-lg w-100">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập để thanh toán
                        </a>
                    <?php endif; ?>

                    <a href="/products" class="btn btn-outline-secondary w-100 mt-2">
                        <i class="fas fa-arrow-left"></i> Tiếp tục mua hàng
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">
        <i class="fas fa-shopping-cart fa-3x mb-3"></i>
        <h4>Giỏ hàng trống</h4>
        <p>Bạn chưa có sản phẩm nào trong giỏ hàng</p>
        <a href="/products" class="btn btn-primary">
            <i class="fas fa-shopping-bag"></i> Tiếp tục mua sắm
        </a>
    </div>
<?php endif; ?>

<script>
function updateQuantity(cartKey, delta) {
    const qtyInput = document.getElementById('qty_' + cartKey);
    let newQty = parseInt(qtyInput.value) + delta;

    if (newQty < 1) {
        if (confirm('Bạn muốn xóa sản phẩm này?')) {
            window.location.href = '/cart/remove?key=' + encodeURIComponent(cartKey);
        }
        return;
    }

    // AJAX update
    fetch('/cart/update-quantity?key=' + encodeURIComponent(cartKey) + '&quantity=' + newQty)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload(); // Reload to update totals
            } else {
                alert(data.message || 'Có lỗi xảy ra');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Không thể cập nhật số lượng');
        });
}
</script>
```

### GIẢI THÍCH CART

#### 1. **Input group với +/- buttons**
```php
<div class="input-group">
    <button onclick="updateQuantity('<?= $key ?>', -1)">
        <i class="fas fa-minus"></i>
    </button>

    <input type="number" id="qty_<?= $key ?>" value="<?= $item['quantity'] ?>" readonly>

    <button onclick="updateQuantity('<?= $key ?>', 1)">
        <i class="fas fa-plus"></i>
    </button>
</div>
```

**Tại sao input `readonly`?**
- Chỉ cho phép thay đổi qua buttons
- Tránh user nhập số âm, số 0, text

#### 2. **AJAX update với Fetch API**
```javascript
fetch('/cart/update-quantity?key=' + cartKey + '&quantity=' + newQty)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        alert('Không thể cập nhật');
    });
```

**Flow**:
1. Click +/- → JavaScript gửi AJAX request
2. Server trả về JSON: `{"success": true}` hoặc `{"success": false, "message": "..."}`
3. Nếu success → reload page để cập nhật tổng tiền
4. Nếu error → hiển thị alert

#### 3. **Redirect after login**
```php
<a href="/login?redirect=/cart/checkout">Đăng nhập để thanh toán</a>
```

**AuthController xử lý**:
```php
// Trong handleLogin()
$redirect = $_GET['redirect'] ?? '/';
header("Location: $redirect");
```

**Flow**:
1. User chưa login → click "Thanh toán"
2. Redirect đến `/login?redirect=/cart/checkout`
3. Sau khi login → tự động redirect về `/cart/checkout`

---

### File: `app/views/checkout_form.php`

```php
<h1 class="mb-4">
    <i class="fas fa-credit-card"></i> Thanh toán đơn hàng
</h1>

<div class="row">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-user"></i> Thông tin giao hàng
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="/cart/checkout">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-user"></i> Họ tên <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="customer_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-phone"></i> Số điện thoại <span class="text-danger">*</span>
                        </label>
                        <input type="tel" name="customer_phone" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-envelope"></i> Email
                        </label>
                        <input type="email" name="customer_email" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-map-marker-alt"></i> Địa chỉ giao hàng <span class="text-danger">*</span>
                        </label>
                        <textarea name="shipping_address" class="form-control" rows="3" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-comment"></i> Ghi chú
                        </label>
                        <textarea name="note" class="form-control" rows="2"></textarea>
                    </div>

                    <button type="submit" class="btn btn-danger btn-lg w-100">
                        <i class="fas fa-check"></i> Đặt hàng
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-shopping-bag"></i> Đơn hàng (<?= count($cartItems) ?> sản phẩm)
                </h5>
            </div>
            <div class="card-body">
                <?php foreach ($cartItems as $item): ?>
                    <div class="d-flex mb-3 pb-3 border-bottom">
                        <img src="/uploads/<?= escape($item['image']) ?>"
                             style="width: 60px; height: 60px; object-fit: cover;"
                             class="me-3">
                        <div class="flex-grow-1">
                            <strong><?= escape($item['name']) ?></strong><br>
                            <small class="text-muted">
                                Size: <?= escape($item['size']) ?> |
                                SL: <?= $item['quantity'] ?>
                            </small>
                        </div>
                        <div class="text-end">
                            <strong><?= number_format($item['price'] * $item['quantity']) ?>₫</strong>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="d-flex justify-content-between mb-2">
                    <span>Tạm tính:</span>
                    <strong><?= number_format($subtotal) ?>₫</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Phí vận chuyển:</span>
                    <strong><?= number_format($shippingFee) ?>₫</strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <h5>Tổng cộng:</h5>
                    <h5 class="text-danger"><?= number_format($total) ?>₫</h5>
                </div>
            </div>
        </div>
    </div>
</div>
```

---

### File: `app/views/checkout_success.php`

```php
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card text-center">
            <div class="card-body py-5">
                <i class="fas fa-check-circle fa-5x text-success mb-4"></i>

                <h1 class="mb-3">Đặt hàng thành công!</h1>

                <p class="lead">
                    Cảm ơn bạn đã đặt hàng tại Fashion Shop
                </p>

                <div class="alert alert-info">
                    <h5>Mã đơn hàng: <strong><?= escape($orderCode) ?></strong></h5>
                    <p class="mb-0">Vui lòng lưu lại mã đơn hàng để tra cứu</p>
                </div>

                <p>
                    Chúng tôi sẽ liên hệ với bạn trong thời gian sớm nhất để xác nhận đơn hàng.
                </p>

                <div class="d-grid gap-2">
                    <a href="/" class="btn btn-primary btn-lg">
                        <i class="fas fa-home"></i> Về trang chủ
                    </a>
                    <a href="/orders" class="btn btn-outline-secondary">
                        <i class="fas fa-list"></i> Xem đơn hàng của tôi
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
```

---

## 6. TRANG QUẢN TRỊ

### File: `app/views/admin/admin_list.php`

Quản lý sản phẩm (admin):
- Danh sách sản phẩm
- Nút thêm/sửa/xóa
- Hiển thị stock theo size

```php
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>
        <i class="fas fa-box"></i> Quản lý sản phẩm
    </h1>
    <a href="/admin/products/create" class="btn btn-success btn-lg">
        <i class="fas fa-plus"></i> Thêm sản phẩm mới
    </a>
</div>

<?php if (!empty($products)): ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Ảnh</th>
                            <th>Tên sản phẩm</th>
                            <th>Danh mục</th>
                            <th>Giá</th>
                            <th>Tồn kho (theo size)</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= $product['id'] ?></td>
                                <td>
                                    <img src="/uploads/<?= escape($product['image']) ?>"
                                         style="width: 50px; height: 50px; object-fit: cover;">
                                </td>
                                <td>
                                    <strong><?= escape($product['name']) ?></strong><br>
                                    <small class="text-muted"><?= escape($product['slug']) ?></small>
                                </td>
                                <td><?= escape($product['category_name'] ?? '-') ?></td>
                                <td><?= number_format($product['price']) ?>₫</td>
                                <td>
                                    <?php if (!empty($product['sizes'])): ?>
                                        <div class="d-flex gap-1 flex-wrap">
                                            <?php foreach ($product['sizes'] as $size): ?>
                                                <span class="badge <?= ($size['stock_quantity'] > 0) ? 'bg-success' : 'bg-secondary' ?>">
                                                    <?= $size['size'] ?>: <?= $size['stock_quantity'] ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                    <div class="mt-1">
                                        <small class="text-muted">
                                            Tổng: <strong><?= $product['stock_quantity'] ?></strong>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($product['stock_quantity'] > 0): ?>
                                        <span class="badge bg-success">Còn hàng</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Hết hàng</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="/admin/products/edit/<?= $product['id'] ?>"
                                           class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="/admin/products/delete/<?= $product['id'] ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Xóa sản phẩm này?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> Chưa có sản phẩm nào
    </div>
<?php endif; ?>
```

### GIẢI THÍCH ADMIN LIST

#### 1. **Badge colors động**
```php
<span class="badge <?= ($size['stock_quantity'] > 0) ? 'bg-success' : 'bg-secondary' ?>">
    <?= $size['size'] ?>: <?= $size['stock_quantity'] ?>
</span>
```

**Ternary operator trong class**:
- Còn hàng (`> 0`): `bg-success` (màu xanh)
- Hết hàng (`= 0`): `bg-secondary` (màu xám)

#### 2. **Button group**
```php
<div class="btn-group">
    <a class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
    <a class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></a>
</div>
```

**Bootstrap btn-group**:
- Gộp các button lại thành 1 nhóm
- Các button sát nhau, không có khoảng cách
- Bo tròn chỉ ở góc đầu và cuối

#### 3. **onclick confirm**
```php
<a href="/admin/products/delete/<?= $product['id'] ?>"
   onclick="return confirm('Xóa sản phẩm này?')">
```

**JavaScript confirm()**:
- Hiển thị popup với 2 nút: OK / Cancel
- Nếu OK → return true → link được follow
- Nếu Cancel → return false → chặn link

---

### File: `app/views/products/admin_form.php`

Form thêm/sửa sản phẩm với input cho từng size:

```php
<h1 class="mb-4">
    <i class="fas fa-edit"></i>
    <?= isset($product) ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới' ?>
</h1>

<form method="POST" enctype="multipart/form-data"
      action="<?= isset($product) ? '/admin/products/edit/' . $product['id'] : '/admin/products/create' ?>">

    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Thông tin cơ bản</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">
                            Tên sản phẩm <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="name"
                               class="form-control"
                               value="<?= escape($product['name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Danh mục <span class="text-danger">*</span>
                        </label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Chọn danh mục --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"
                                    <?= (isset($product) && $product['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= escape($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Giá <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="number"
                                   name="price"
                                   class="form-control"
                                   value="<?= $product['price'] ?? '' ?>"
                                   required>
                            <span class="input-group-text">₫</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Mô tả</label>
                        <textarea name="description" class="form-control" rows="5"><?= escape($product['description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- SIZES SECTION -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-ruler"></i> Tồn kho theo size
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php
                        $sizes = ['S', 'M', 'L', 'XL', 'XXL'];
                        foreach ($sizes as $size):
                            $sizeStock = 0;
                            if (isset($product['sizes'])) {
                                foreach ($product['sizes'] as $s) {
                                    if ($s['size'] === $size) {
                                        $sizeStock = $s['stock_quantity'];
                                        break;
                                    }
                                }
                            }
                        ?>
                            <div class="col-md-2">
                                <label class="form-label fw-bold"><?= $size ?></label>
                                <input type="number"
                                       name="sizes[<?= $size ?>]"
                                       class="form-control"
                                       value="<?= $sizeStock ?>"
                                       min="0"
                                       placeholder="0">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="alert alert-info mt-3 mb-0">
                        <i class="fas fa-info-circle"></i>
                        Tổng tồn kho sẽ được tính tự động từ tổng các size
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-image"></i> Hình ảnh</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($product['image'])): ?>
                        <div class="mb-3">
                            <img src="/uploads/<?= escape($product['image']) ?>"
                                 class="img-fluid rounded">
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">
                            <?= isset($product) ? 'Thay đổi ảnh' : 'Chọn ảnh' ?>
                        </label>
                        <input type="file"
                               name="image"
                               class="form-control"
                               accept="image/*"
                               <?= isset($product) ? '' : 'required' ?>>
                        <small class="text-muted">
                            JPG, PNG, WebP (max 2MB)
                        </small>
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save"></i>
                    <?= isset($product) ? 'Cập nhật' : 'Tạo mới' ?>
                </button>
                <a href="/admin/products" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i> Hủy
                </a>
            </div>
        </div>
    </div>
</form>
```

### GIẢI THÍCH ADMIN FORM

#### 1. **Dynamic form action**
```php
<form action="<?= isset($product) ? '/admin/products/edit/' . $product['id'] : '/admin/products/create' ?>">
```

**Tại sao cần?**
- Form được dùng cho cả **thêm mới** và **sửa**
- Nếu `$product` tồn tại → POST đến `/admin/products/edit/{id}`
- Nếu không → POST đến `/admin/products/create`

#### 2. **Multipart form (upload file)**
```php
<form enctype="multipart/form-data">
```

**Bắt buộc khi có `<input type="file">`**:
- Default encoding: `application/x-www-form-urlencoded`
- File upload cần: `multipart/form-data`
- Server sẽ nhận file trong `$_FILES`

#### 3. **Size inputs với array name**
```php
<?php foreach (['S', 'M', 'L', 'XL', 'XXL'] as $size): ?>
    <input name="sizes[<?= $size ?>]" value="<?= $sizeStock ?>">
<?php endforeach; ?>
```

**Kết quả $_POST**:
```php
$_POST['sizes'] = [
    'S' => 10,
    'M' => 20,
    'L' => 15,
    'XL' => 5,
    'XXL' => 0
]
```

**Controller xử lý**:
```php
$sizeStocks = $_POST['sizes']; // Array
$productSizeModel->updateProductSizes($productId, $sizeStocks);
```

#### 4. **Conditional required attribute**
```php
<input type="file" name="image" <?= isset($product) ? '' : 'required' ?>>
```

**Logic**:
- **Thêm mới**: Bắt buộc upload ảnh (`required`)
- **Sửa**: Không bắt buộc (giữ ảnh cũ nếu không upload ảnh mới)

#### 5. **Input group with suffix**
```php
<div class="input-group">
    <input type="number" name="price" class="form-control">
    <span class="input-group-text">₫</span>
</div>
```

**Hiển thị**:
```
┌───────────┬───┐
│  100000   │ ₫ │
└───────────┴───┘
```

---

### File: `app/views/admin/orders.php`

Danh sách đơn hàng (admin):

```php
<h1 class="mb-4">
    <i class="fas fa-shopping-bag"></i> Quản lý đơn hàng
</h1>

<?php if (!empty($orders)): ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>SĐT</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Ngày đặt</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <a href="/admin/orders/<?= $order['id'] ?>">
                                        <strong><?= escape($order['order_code']) ?></strong>
                                    </a>
                                </td>
                                <td><?= escape($order['customer_name']) ?></td>
                                <td><?= escape($order['customer_phone']) ?></td>
                                <td><strong><?= number_format($order['total_amount']) ?>₫</strong></td>
                                <td>
                                    <?php
                                    $statusBadges = [
                                        'pending' => '<span class="badge bg-warning">Chờ xử lý</span>',
                                        'confirmed' => '<span class="badge bg-info">Đã xác nhận</span>',
                                        'shipping' => '<span class="badge bg-primary">Đang giao</span>',
                                        'completed' => '<span class="badge bg-success">Hoàn thành</span>',
                                        'cancelled' => '<span class="badge bg-danger">Đã hủy</span>'
                                    ];
                                    echo $statusBadges[$order['status']] ?? $order['status'];
                                    ?>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                <td>
                                    <a href="/admin/orders/<?= $order['id'] ?>"
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> Chi tiết
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> Chưa có đơn hàng nào
    </div>
<?php endif; ?>
```

### GIẢI THÍCH ORDERS LIST

#### 1. **Status badges mapping**
```php
<?php
$statusBadges = [
    'pending' => '<span class="badge bg-warning">Chờ xử lý</span>',
    'confirmed' => '<span class="badge bg-info">Đã xác nhận</span>',
    // ...
];
echo $statusBadges[$order['status']] ?? $order['status'];
?>
```

**Null coalescing operator `??`**:
- Nếu key tồn tại: Lấy value
- Nếu không: Fallback về `$order['status']` (raw value)

**Tại sao không dùng if-else?**
```php
// Cách cũ (dài dòng)
if ($order['status'] === 'pending') {
    echo '<span class="badge bg-warning">Chờ xử lý</span>';
} elseif ($order['status'] === 'confirmed') {
    // ...
}

// Cách mới (ngắn gọn)
echo $statusBadges[$order['status']] ?? $order['status'];
```

---

### File: `app/views/admin/order_detail.php`

```php
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>
        <i class="fas fa-file-invoice"></i>
        Chi tiết đơn hàng #<?= escape($order['order_code']) ?>
    </h1>
    <a href="/admin/orders" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Quay lại
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Order Items -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-shopping-cart"></i> Sản phẩm đã đặt
                </h5>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Size</th>
                            <th>Đơn giá</th>
                            <th>SL</th>
                            <th>Tổng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td><?= escape($item['product_name']) ?></td>
                                <td><span class="badge bg-secondary"><?= escape($item['size']) ?></span></td>
                                <td><?= number_format($item['price']) ?>₫</td>
                                <td><?= $item['quantity'] ?></td>
                                <td><strong><?= number_format($item['price'] * $item['quantity']) ?>₫</strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-end"><strong>Tổng cộng:</strong></td>
                            <td><h5 class="text-danger mb-0"><?= number_format($order['total_amount']) ?>₫</h5></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Customer Info -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user"></i> Thông tin khách hàng</h5>
            </div>
            <div class="card-body">
                <p><strong>Họ tên:</strong><br><?= escape($order['customer_name']) ?></p>
                <p><strong>SĐT:</strong><br><?= escape($order['customer_phone']) ?></p>
                <?php if ($order['customer_email']): ?>
                    <p><strong>Email:</strong><br><?= escape($order['customer_email']) ?></p>
                <?php endif; ?>
                <p><strong>Địa chỉ:</strong><br><?= nl2br(escape($order['shipping_address'])) ?></p>
                <?php if ($order['note']): ?>
                    <p><strong>Ghi chú:</strong><br><?= nl2br(escape($order['note'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Change Status -->
        <div class="card">
            <div class="card-header bg-warning text-white">
                <h5 class="mb-0"><i class="fas fa-exchange-alt"></i> Cập nhật trạng thái</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="/admin/orders/update-status/<?= $order['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <div class="mb-3">
                        <label class="form-label">Trạng thái hiện tại:</label>
                        <div>
                            <?php
                            $statusLabels = [
                                'pending' => 'Chờ xử lý',
                                'confirmed' => 'Đã xác nhận',
                                'shipping' => 'Đang giao',
                                'completed' => 'Hoàn thành',
                                'cancelled' => 'Đã hủy'
                            ];
                            ?>
                            <span class="badge bg-info">
                                <?= $statusLabels[$order['status']] ?? $order['status'] ?>
                            </span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Chuyển sang:</label>
                        <select name="status" class="form-select" required>
                            <?php foreach ($statusLabels as $value => $label): ?>
                                <option value="<?= $value ?>"
                                    <?= ($value === $order['status']) ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-warning w-100">
                        <i class="fas fa-save"></i> Cập nhật
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
```

---

## 7. TRANG ĐĂNG NHẬP/ĐĂNG KÝ

### File: `app/views/auth/login.php`

```php
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="text-center mb-4">
                    <i class="fas fa-sign-in-alt"></i> Đăng nhập
                </h2>

                <form method="POST" action="/login">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-envelope"></i> Email
                        </label>
                        <input type="email"
                               name="email"
                               class="form-control form-control-lg"
                               placeholder="example@email.com"
                               required
                               autofocus>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-lock"></i> Mật khẩu
                        </label>
                        <input type="password"
                               name="password"
                               class="form-control form-control-lg"
                               placeholder="••••••••"
                               required>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="mb-0">
                            Chưa có tài khoản?
                            <a href="/register">Đăng ký ngay</a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
```

### File: `app/views/auth/register.php`

```php
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="text-center mb-4">
                    <i class="fas fa-user-plus"></i> Đăng ký tài khoản
                </h2>

                <form method="POST" action="/register">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-user"></i> Họ tên <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="name"
                               class="form-control form-control-lg"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-envelope"></i> Email <span class="text-danger">*</span>
                        </label>
                        <input type="email"
                               name="email"
                               class="form-control form-control-lg"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-lock"></i> Mật khẩu <span class="text-danger">*</span>
                        </label>
                        <input type="password"
                               name="password"
                               class="form-control form-control-lg"
                               minlength="6"
                               required>
                        <small class="text-muted">Tối thiểu 6 ký tự</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-lock"></i> Xác nhận mật khẩu <span class="text-danger">*</span>
                        </label>
                        <input type="password"
                               name="password_confirm"
                               class="form-control form-control-lg"
                               required>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-user-plus"></i> Đăng ký
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="mb-0">
                            Đã có tài khoản?
                            <a href="/login">Đăng nhập</a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
```

---

## TÓM TẮT VIEWS

### 1. **Layout System**
- `layout.php`: Wrapper chung (navbar, footer, flash messages)
- `$content`: Biến chứa nội dung trang con
- Helper `render()`: Load view → nhúng vào layout

### 2. **Bootstrap 5 Components**
- **Cards**: Container cho nội dung
- **Badges**: Trạng thái, tags
- **Buttons**: Actions, links
- **Forms**: Input, select, textarea
- **Tables**: Danh sách dữ liệu
- **Alerts**: Thông báo
- **Pagination**: Phân trang

### 3. **Security trong Views**
- `escape()`: Tránh XSS
- `csrf_token()`: CSRF protection
- `is_logged_in()`, `is_admin()`: Authorization

### 4. **JavaScript**
- AJAX với Fetch API (cart update)
- Auto-hide alerts
- Form validation
- Confirm dialogs

### 5. **PHP Tricks**
- Short echo: `<?= $var ?>`
- Ternary operator: `$condition ? 'yes' : 'no'`
- Null coalescing: `$var ?? 'default'`
- Array filtering: `array_filter()`
- `nl2br()`: Newlines to `<br>`
- `mb_substr()`: UTF-8 substring

---

**Tổng số file views đã tạo**: 13 files

Tiếp theo sẽ là **CLONE_05_ROUTING.md** (public/index.php - routing system).
