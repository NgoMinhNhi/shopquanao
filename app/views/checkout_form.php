<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check login
if (!is_logged_in()) {
    $_SESSION['redirect_after_login'] = '/checkout-form';
    header('Location: /auth/login');
    exit;
}

// Check cart
if (empty($_SESSION['cart'])) {
    $_SESSION['flash_error'] = 'Giỏ hàng trống';
    header('Location: /cart');
    exit;
}

ob_start();
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0"><i class="bi bi-clipboard-check"></i> Thông tin nhận hàng</h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="/cart/checkout">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                        <div class="mb-3">
                            <label for="customer_name" class="form-label">
                                Họ và tên <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="customer_name"
                                   name="customer_name"
                                   value="<?= htmlspecialchars($_SESSION['user']['name'] ?? '', ENT_QUOTES) ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="customer_phone" class="form-label">
                                Số điện thoại <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="customer_phone"
                                   name="customer_phone"
                                   value=""
                                   placeholder="0123456789"
                                   required>
                            <small class="text-muted">Nhập 10-11 chữ số</small>
                        </div>

                        <div class="mb-3">
                            <label for="customer_address" class="form-label">
                                Địa chỉ nhận hàng <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control"
                                      id="customer_address"
                                      name="customer_address"
                                      rows="3"
                                      required></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="customer_note" class="form-label">Ghi chú (tùy chọn)</label>
                            <textarea class="form-control"
                                      id="customer_note"
                                      name="customer_note"
                                      rows="2"
                                      placeholder="Ví dụ: Giao giờ hành chính..."></textarea>
                        </div>

                        <div class="alert alert-info">
                            <h6><i class="bi bi-info-circle"></i> Thông tin đơn hàng</h6>
                            <p class="mb-1">Số sản phẩm: <strong><?= count($_SESSION['cart']) ?> items</strong></p>
                            <p class="mb-0">Phương thức: <strong>Thanh toán khi nhận hàng (COD)</strong></p>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-danger btn-lg">
                                <i class="bi bi-check-circle"></i> Xác nhận đặt hàng
                            </button>
                            <a href="/cart" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Quay lại giỏ hàng
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
