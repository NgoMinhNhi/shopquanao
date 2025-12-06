# ✅ CÁC FILE ĐÃ CẬP NHẬT

## 🎯 TỔNG QUAN

Đã cập nhật source code để tương thích với database mới (`complete_shop_schema.sql`) với các tính năng:
- ✅ Cart hỗ trợ size/color/stock checking
- ✅ Order với order_code tự động, shipping_fee
- ✅ OrderController để xem đơn hàng
- ✅ IDOR protection
- ✅ Sold_count tracking

---

## 📁 CÁC FILE ĐÃ CẬP NHẬT

### 1. ✅ app/Controllers/CartController.php

**Thay đổi:**
- `add()`: Hỗ trợ size/color, check stock_quantity
- `checkout()`: Tính shipping_fee, generate order_code, update sold_count
- Cart structure mới: `['product_id' => 1, 'quantity' => 2, 'size' => 'M', 'color' => 'red']`

**Key features:**
```php
// Cart key with variants
$cartKey = $id . '_' . $size . '_' . $color;

// Stock checking
if ($product['stock_quantity'] < $quantity) {
    throw new Exception('Không đủ hàng');
}

// Generate order code
$stmt = $pdo->query("SELECT generate_order_code()");
$orderCode = $stmt->fetchColumn(); // ORD-20250105-0001

// Shipping fee (free if >= 500k)
$shippingFee = $subtotal >= 500000 ? 0 : 30000;

// Update sold count
UPDATE products SET sold_count = sold_count + ? WHERE id = ?
```

### 2. ✅ app/Controllers/OrderController.php (MỚI)

**File hoàn toàn mới** để quản lý đơn hàng:

```php
- index()  // Danh sách đơn hàng của user
- detail() // Chi tiết đơn hàng với IDOR protection
```

**IDOR Prevention:**
```php
if ($order['user_id'] != $_SESSION['user']['id'] && !is_admin()) {
    die('Access Denied');
}
```

---

## 🔄 CÒN CẦN LÀM (MANUAL)

### 1. Tạo Views cho Orders

Tạo folder: `app/views/orders/`

**File 1: app/views/orders/index.php**
```php
<?php ob_start(); ?>

<div class="container my-4">
    <h2 class="text-danger mb-4">
        <i class="bi bi-cart-check"></i> Đơn hàng của tôi
    </h2>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info">
            Bạn chưa có đơn hàng nào. <a href="/products">Mua sắm ngay</a>
        </div>
    <?php else: ?>
        <table class="table table-hover">
            <thead class="table-danger">
                <tr>
                    <th>Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td class="fw-bold"><?= e($order['order_code']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                    <td class="text-danger fw-bold"><?= format_vnd($order['total_amount']) ?></td>
                    <td>
                        <span class="badge bg-warning"><?= $order['status'] ?></span>
                    </td>
                    <td>
                        <a href="/orders/detail?id=<?= $order['id'] ?>"
                           class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i> Chi tiết
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>
```

**File 2: app/views/orders/detail.php**
```php
<?php ob_start(); ?>

<div class="container my-4">
    <h3>Chi tiết đơn hàng: <?= e($order['order_code']) ?></h3>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-body">
                    <h5>Thông tin giao hàng</h5>
                    <p><strong>Họ tên:</strong> <?= e($order['customer_name']) ?></p>
                    <p><strong>Email:</strong> <?= e($order['customer_email']) ?></p>
                    <p><strong>SĐT:</strong> <?= e($order['customer_phone']) ?></p>
                    <p><strong>Địa chỉ:</strong> <?= e($order['customer_address']) ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5>Sản phẩm</h5>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Size</th>
                                <th>Màu</th>
                                <th>Giá</th>
                                <th>SL</th>
                                <th>Tổng</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order['items'] as $item): ?>
                            <tr>
                                <td>
                                    <?php if ($item['product_image']): ?>
                                    <img src="/uploads/<?= e($item['product_image']) ?>"
                                         style="width: 50px" class="me-2">
                                    <?php endif; ?>
                                    <?= e($item['product_name']) ?>
                                </td>
                                <td><?= e($item['size'] ?? '-') ?></td>
                                <td><?= e($item['color'] ?? '-') ?></td>
                                <td><?= format_vnd($item['product_price']) ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td class="fw-bold"><?= format_vnd($item['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5>Tổng kết</h5>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span>Tạm tính:</span>
                        <span><?= format_vnd($order['subtotal']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Phí vận chuyển:</span>
                        <span><?= format_vnd($order['shipping_fee']) ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold">
                        <span>Tổng cộng:</span>
                        <span class="text-danger"><?= format_vnd($order['total_amount']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>
```

### 2. Cập nhật Routes trong public/index.php

**Thêm vào switch-case:**
```php
// Thêm routes mới
case 'orders':
    require_once __DIR__ . '/../app/Controllers/OrderController.php';
    $controller = new OrderController();
    $controller->index();
    break;

case 'orders/detail':
    require_once __DIR__ . '/../app/Controllers/OrderController.php';
    $controller = new OrderController();
    $controller->detail();
    break;
```

### 3. Cập nhật Layout - Thêm link "Đơn hàng" trong navbar

Trong `app/views/layout.php`, thêm menu item:
```php
<?php if (isset($_SESSION['user'])): ?>
    <li class="nav-item">
        <a class="nav-link" href="/orders">
            <i class="bi bi-receipt"></i> Đơn hàng
        </a>
    </li>
<?php endif; ?>
```

---

## 🧪 TESTING

### Bước 1: Import Database Mới
```bash
psql -U postgres
CREATE DATABASE shop_fashion_new;
\c shop_fashion_new
\i sql/complete_shop_schema.sql
```

### Bước 2: Update config/database.php
```php
$dbname = 'shop_fashion_new'; // Đổi tên database
```

### Bước 3: Test Flow

**1. Login:**
- Email: `admin@shop.com`
- Password: `admin123`

**2. Test Cart với Size:**
- Vào `/products`
- Click vào sản phẩm
- Chọn size (S/M/L/XL)
- Click "Thêm vào giỏ"
- Kiểm tra giỏ hàng có hiện size không

**3. Test Checkout:**
- Vào `/cart`
- Click "Thanh toán"
- Kiểm tra:
  - Order code: ORD-YYYYMMDD-XXXX
  - Phí vận chuyển (30k nếu < 500k)
  - Sold_count tăng

**4. Test Orders:**
- Vào `/orders` - xem danh sách
- Click "Chi tiết" - xem chi tiết đơn hàng
- Kiểm tra size/color hiển thị
- Test IDOR: Thử access `/orders/detail?id=999` (order không phải của mình)

---

## 📊 SO SÁNH CŨ vs MỚI

| Feature | Trước | Sau |
|---------|-------|-----|
| Cart storage | Full product object | `{product_id, quantity, size, color}` |
| Size/Color | ❌ | ✅ |
| Stock check | ❌ | ✅ Kiểm tra trước khi add/checkout |
| Order code | Auto ID (1, 2, 3...) | ORD-20250105-0001 |
| Shipping fee | ❌ | ✅ 30k (free nếu >= 500k) |
| Sold count | ❌ | ✅ Tự động update |
| Order detail view | ❌ | ✅ `/orders` và `/orders/detail?id=X` |
| IDOR protection | ❌ | ✅ Check user_id |

---

## 🔧 TROUBLESHOOTING

**❌ Lỗi: "function generate_order_code() does not exist"**
```bash
# Chạy lại SQL file
\i sql/complete_shop_schema.sql
```

**❌ Lỗi: "column 'order_code' does not exist"**
```bash
# Database cũ chưa có column này, phải import database MỚI
```

**❌ Cart không lưu size**
- Kiểm tra form có field `name="size"` chưa
- Kiểm tra CartController đã update chưa

**❌ Không thấy menu "Đơn hàng"**
- Chưa thêm link trong layout.php
- Chưa login

---

## ✅ CHECKLIST HOÀN THÀNH

- [x] Update CartController (size/color/stock)
- [x] Tạo OrderController
- [x] Update checkout flow (order_code, shipping_fee, sold_count)
- [ ] Tạo folder + views: `app/views/orders/index.php` và `detail.php`
- [ ] Update routes trong `public/index.php`
- [ ] Thêm menu "Đơn hàng" trong navbar
- [ ] Import database mới
- [ ] Test toàn bộ flow

**Còn 4 bước manual nữa là xong!** 🚀
