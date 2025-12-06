<?php ob_start(); ?>

<div class="container my-4">
  <h2 class="text-center text-danger mb-4">
    <i class="bi bi-cart3"></i> GIỎ HÀNG CỦA BẠN
  </h2>

  <!-- DEBUG INFO -->
  <?php if (isset($_GET['debug'])): ?>
  <div class="alert alert-warning">
    <strong>DEBUG MODE:</strong><br>
    Session cart count: <?= count($_SESSION['cart'] ?? []) ?><br>
    Cart items loaded: <?= count($cart) ?><br>
    User logged in: <?= is_logged_in() ? 'YES' : 'NO' ?><br>
    CSRF token exists: <?= isset($_SESSION['csrf_token']) ? 'YES' : 'NO' ?><br>
    <?php if (!empty($_SESSION['cart'])): ?>
      <pre style="max-height: 200px; overflow-y: auto;"><?php print_r($_SESSION['cart']); ?></pre>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (empty($cart)): ?>
    <div class="alert alert-info text-center">
      <i class="bi bi-cart-x fs-1 d-block mb-3"></i>
      <h5>Giỏ hàng trống</h5>
      <p class="mb-0">Bạn chưa có sản phẩm nào trong giỏ hàng.</p>
      <?php if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])): ?>
        <div class="alert alert-warning mt-3">
          <strong>Debug:</strong> Session cart có <?= count($_SESSION['cart']) ?> items nhưng không load được từ database.
          Các sản phẩm có thể không tồn tại hoặc không active.
        </div>
      <?php endif; ?>
      <a href="/products" class="btn btn-danger mt-3">
        <i class="bi bi-bag"></i> Mua sắm ngay
      </a>
    </div>
  <?php else: ?>
    <div class="row">
      <!-- Cart Items -->
      <div class="col-lg-8">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle">
                <thead class="table-danger">
                  <tr>
                    <th>Sản phẩm</th>
                    <th>Tên</th>
                    <th class="text-center">Số lượng</th>
                    <th class="text-end">Giá</th>
                    <th class="text-end">Tổng</th>
                    <th class="text-center">Xóa</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $total = 0;
                  foreach ($cart as $id => $item):
                    $subtotal = $item['price'] * $item['quantity'];
                    $total += $subtotal;
                  ?>
                  <tr data-product-id="<?= $id ?>">
                    <td>
                      <img src="/uploads/<?= e($item['image']) ?>"
                           class="img-thumbnail"
                           style="width: 80px; height: 80px; object-fit: cover;"
                           alt="<?= e($item['name']) ?>">
                    </td>
                    <td>
                      <strong><?= e($item['name']) ?></strong>
                      <?php if (!empty($item['size'])): ?>
                        <br>
                        <span class="badge bg-secondary">Size: <?= e($item['size']) ?></span>
                      <?php endif; ?>
                      <?php if (!empty($item['description'])): ?>
                        <br>
                        <small class="text-muted"><?= e($item['description']) ?></small>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <div class="input-group input-group-sm" style="max-width: 130px; margin: 0 auto;">
                        <button class="btn btn-outline-secondary btn-decrease" type="button" data-id="<?= $id ?>">
                          <i class="bi bi-dash"></i>
                        </button>
                        <input type="number"
                               class="form-control form-control-sm text-center quantity-input"
                               value="<?= $item['quantity'] ?>"
                               min="1"
                               max="<?= $item['stock_quantity'] ?? 99 ?>"
                               data-id="<?= $id ?>"
                               readonly>
                        <button class="btn btn-outline-secondary btn-increase" type="button" data-id="<?= $id ?>">
                          <i class="bi bi-plus"></i>
                        </button>
                      </div>
                      <?php if (isset($item['stock_quantity'])): ?>
                        <small class="text-muted d-block mt-1">Còn <?= $item['stock_quantity'] ?> sản phẩm</small>
                      <?php endif; ?>
                    </td>
                    <td class="text-end text-danger fw-bold">
                      <?= format_vnd($item['price']) ?>
                    </td>
                    <td class="text-end fw-bold subtotal">
                      <?= format_vnd($subtotal) ?>
                    </td>
                    <td class="text-center">
                      <a href="/cart/remove?id=<?= $id ?>"
                         class="btn btn-sm btn-outline-danger"
                         onclick="return confirm('Xóa sản phẩm này?')">
                        <i class="bi bi-trash"></i>
                      </a>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <!-- Continue Shopping -->
            <div class="mt-3">
              <a href="/products" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Tiếp tục mua sắm
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Order Summary -->
      <div class="col-lg-4">
        <div class="card shadow-sm sticky-top" style="top: 20px;">
          <div class="card-header bg-danger text-white">
            <h5 class="mb-0"><i class="bi bi-receipt"></i> Tóm tắt đơn hàng</h5>
          </div>
          <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
              <span>Tạm tính:</span>
              <span class="fw-bold" id="cart-subtotal"><?= format_vnd($total) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span>Phí vận chuyển:</span>
              <span class="text-success">Miễn phí</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between mb-3">
              <span class="fw-bold fs-5">Tổng cộng:</span>
              <span class="fw-bold text-danger fs-4" id="cart-total"><?= format_vnd($total) ?></span>
            </div>

            <div class="d-grid gap-2">
              <a href="/checkout-form" class="btn btn-danger btn-lg">
                <i class="bi bi-credit-card"></i> Thanh toán COD
              </a>
            </div>

            <div class="mt-3 text-center">
              <small class="text-muted">
                <i class="bi bi-truck"></i> Thanh toán khi nhận hàng (COD)
              </small>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Modal removed - now using /checkout-form page instead -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Get all increase/decrease buttons
    const increaseButtons = document.querySelectorAll('.btn-increase');
    const decreaseButtons = document.querySelectorAll('.btn-decrease');

    // Handle increase button click
    increaseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const input = document.querySelector(`.quantity-input[data-id="${id}"]`);
            const currentQty = parseInt(input.value);
            const maxStock = parseInt(input.max) || 99;

            if (currentQty < maxStock) {
                updateQuantity(id, currentQty + 1);
            } else {
                alert('Đã đạt số lượng tối đa trong kho');
            }
        });
    });

    // Handle decrease button click
    decreaseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const input = document.querySelector(`.quantity-input[data-id="${id}"]`);
            const currentQty = parseInt(input.value);

            if (currentQty > 1) {
                updateQuantity(id, currentQty - 1);
            }
        });
    });

    // AJAX update quantity function
    function updateQuantity(id, quantity) {
        const formData = new FormData();
        formData.append('id', id);
        formData.append('quantity', quantity);

        fetch('/cart/update', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the quantity input
                const input = document.querySelector(`.quantity-input[data-id="${id}"]`);
                input.value = quantity;

                // Update subtotal for this item
                const row = input.closest('tr');
                const subtotalCell = row.querySelector('.subtotal');
                subtotalCell.textContent = formatVND(data.subtotal);

                // Update cart total
                document.getElementById('cart-subtotal').textContent = formatVND(data.total);
                document.getElementById('cart-total').textContent = formatVND(data.total);

                console.log('Cart updated successfully');
            } else {
                alert(data.error || 'Không thể cập nhật số lượng');
                // Reload page to sync with server
                location.reload();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Lỗi khi cập nhật giỏ hàng');
            location.reload();
        });
    }

    // Format VND currency
    function formatVND(amount) {
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND'
        }).format(amount);
    }
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
