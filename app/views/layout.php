<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop Quần Áo Thời Trang</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Toastify CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        main {
            flex: 1;
            padding: 20px 0;
        }

        /* Smooth transitions for links */
        a {
            transition: all 0.3s ease;
        }

        /* Navbar custom styles */
        .navbar-brand {
            font-size: 1.1rem;
            letter-spacing: 0.5px;
        }

        .nav-link {
            font-weight: 500;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        /* Footer link hover */
        footer a:hover {
            color: #fff !important;
        }

        /* Responsive adjustments */
        @media (max-width: 991px) {
            .navbar-collapse {
                background-color: #c62828;
                padding: 15px;
                border-radius: 8px;
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>

    <!-- HEADER - Responsive Bootstrap Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-danger sticky-top shadow-sm">
        <div class="container-fluid">
            <!-- Logo -->
            <a class="navbar-brand fw-bold" href="/">
                <i class="bi bi-shop"></i> SHOP QUẦN ÁO THỜI TRANG
            </a>

            <!-- Mobile Toggle Button -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navbar Content -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Main Menu -->
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="/"><i class="bi bi-house-door"></i> Trang chủ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/products"><i class="bi bi-bag"></i> Sản phẩm</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/about"><i class="bi bi-info-circle"></i> Giới thiệu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/contact"><i class="bi bi-envelope"></i> Liên hệ</a>
                    </li>
                    <?php if (is_admin()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-gear"></i> Admin
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/admin/products"><i class="bi bi-box-seam"></i> Sản phẩm</a></li>
                            <li><a class="dropdown-item" href="/admin/orders"><i class="bi bi-cart-check"></i> Đơn hàng</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                </ul>

                <!-- Right Side Actions -->
                <div class="d-flex align-items-center gap-3">
                    <!-- Search Form -->
                    <form action="/search" method="get" class="d-flex" role="search">
                        <div class="input-group input-group-sm">
                            <input type="text" name="q" class="form-control" placeholder="Tìm sản phẩm..." required>
                            <button class="btn btn-light" type="submit">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </form>

                    <!-- Cart -->
                    <a href="/cart" class="btn btn-outline-light position-relative" title="Giỏ hàng">
                        <i class="bi bi-cart3"></i>
                        <?php
                        $cartTotalQty = 0;
                        if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                            foreach ($_SESSION['cart'] as $item) {
                                $cartTotalQty += is_array($item) ? ($item['quantity'] ?? 1) : 1;
                            }
                        }
                        if ($cartTotalQty > 0):
                        ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark">
                            <?= $cartTotalQty ?>
                        </span>
                        <?php endif; ?>
                    </a>

                    <!-- User Menu -->
                    <?php if (isset($_SESSION['user'])): ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['user']['name']) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/orders"><i class="bi bi-box-seam"></i> Đơn hàng của tôi</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/auth/logout"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="/auth/login" class="btn btn-outline-light">
                            <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- NỘI DUNG TRANG -->
    <main>
        <?= $content ?? '' ?>
    </main>

    <!-- FOOTER - Responsive Bootstrap -->
    <footer class="bg-dark text-white mt-5">
        <div class="container py-4">
            <div class="row">
                <!-- About -->
                <div class="col-md-4 mb-3">
                    <h5 class="text-danger"><i class="bi bi-shop"></i> Shop Quần Áo Thời Trang</h5>
                    <p class="text-muted small">
                        Phong cách - Chất lượng - Uy tín<br>
                        Mang đến những sản phẩm thời trang đẹp nhất cho bạn.
                    </p>
                </div>

                <!-- Quick Links -->
                <div class="col-md-4 mb-3">
                    <h6 class="text-danger">Liên kết</h6>
                    <ul class="list-unstyled">
                        <li><a href="/products" class="text-muted text-decoration-none small"><i class="bi bi-chevron-right"></i> Sản phẩm</a></li>
                        <li><a href="/about" class="text-muted text-decoration-none small"><i class="bi bi-chevron-right"></i> Giới thiệu</a></li>
                        <li><a href="/contact" class="text-muted text-decoration-none small"><i class="bi bi-chevron-right"></i> Liên hệ</a></li>
                        <li><a href="/cart" class="text-muted text-decoration-none small"><i class="bi bi-chevron-right"></i> Giỏ hàng</a></li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div class="col-md-4 mb-3">
                    <h6 class="text-danger">Liên hệ</h6>
                    <p class="text-muted small mb-1">
                        <i class="bi bi-geo-alt-fill"></i> 123 Đường ABC, Quận 1, TP.HCM
                    </p>
                    <p class="text-muted small mb-1">
                        <i class="bi bi-telephone-fill"></i> 0123 456 789
                    </p>
                    <p class="text-muted small mb-1">
                        <i class="bi bi-envelope-fill"></i> shop@fashion.com
                    </p>
                </div>
            </div>

            <hr class="border-secondary">

            <div class="text-center">
                <small class="text-muted">© 2025 Shop Quần Áo Thời Trang. All rights reserved.</small>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Toastify JS -->
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

    <!-- Flash Messages với Toastify -->
    <?php if (isset($_SESSION['flash_success'])): ?>
    <script>
        // Using JSON encode for safety
        Toastify({
            text: <?= json_encode($_SESSION['flash_success'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            duration: 3000,
            gravity: "top",
            position: "right",
            style: {
                background: "linear-gradient(to right, #00b09b, #96c93d)",
            }
        }).showToast();
    </script>
    <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
    <script>
        // Show error toast - using JSON encode for safety
        const errorMsg = <?= json_encode($_SESSION['flash_error'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        Toastify({
            text: errorMsg,
            duration: 10000,
            gravity: "top",
            position: "right",
            style: {
                background: "linear-gradient(to right, #ff5f6d, #ffc371)",
            }
        }).showToast();

        // Also alert for checkout errors to catch them
        <?php if (strpos($_SESSION['flash_error'], 'Giỏ hàng') !== false ||
                  strpos($_SESSION['flash_error'], 'CSRF') !== false ||
                  strpos($_SESSION['flash_error'], 'không hợp lệ') !== false): ?>
        alert("LỖI CHECKOUT:\n\n" + errorMsg);
        <?php endif; ?>
    </script>
    <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>
</body>
</html>