<?php ob_start(); ?>

<div class="container my-4">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow">
        <div class="card-header bg-danger text-white">
          <h4 class="mb-0">
            <i class="bi bi-<?= isset($product) ? 'pencil' : 'plus-circle' ?>"></i>
            <?= isset($product) ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới' ?>
          </h4>
        </div>
        <div class="card-body p-4">
          <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
              <i class="bi bi-exclamation-triangle"></i> <?= e($error) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>

          <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
              <i class="bi bi-check-circle"></i> <?= e($success) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>

          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

            <div class="mb-3">
              <label class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control"
                     value="<?= e($product['name'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Danh mục</label>
              <select name="category_id" class="form-select">
                <option value="">-- Chọn danh mục --</option>
                <?php if (isset($categories) && is_array($categories)): ?>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"
                            <?= (isset($product['category_id']) && $product['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                      <?= e($cat['name']) ?>
                    </option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label">Mô tả</label>
              <textarea name="description" class="form-control" rows="4"><?= e($product['description'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
              <label class="form-label">Giá (VNĐ) <span class="text-danger">*</span></label>
              <input type="number" name="price" class="form-control"
                     value="<?= e($product['price'] ?? '') ?>" min="0" step="1000" required>
            </div>

            <!-- Số lượng theo size -->
            <div class="mb-3">
              <label class="form-label">Số lượng trong kho theo size <span class="text-danger">*</span></label>
              <div class="card">
                <div class="card-body">
                  <div class="row g-3">
                    <?php
                    $sizes = ['S', 'M', 'L', 'XL', 'XXL'];
                    $sizeStocks = [];

                    // Load existing size stocks if editing
                    if (isset($product['id'])) {
                      require_once __DIR__ . '/../../Models/ProductSize.php';
                      $productSizeModel = new ProductSize();
                      $sizeStocks = $productSizeModel->getSizesAsArray($product['id']);
                    }

                    foreach ($sizes as $size):
                      $stockValue = isset($sizeStocks[$size]) ? $sizeStocks[$size] : 0;
                    ?>
                    <div class="col-md-4 col-6">
                      <label class="form-label fw-bold">Size <?= $size ?></label>
                      <input type="number"
                             name="size_stock[<?= $size ?>]"
                             class="form-control size-stock-input"
                             value="<?= $stockValue ?>"
                             min="0"
                             placeholder="0">
                    </div>
                    <?php endforeach; ?>
                  </div>
                  <hr class="my-3">
                  <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                      <i class="bi bi-info-circle"></i> Nhập số lượng có sẵn trong kho cho từng size
                    </small>
                    <div>
                      <strong>Tổng kho:</strong>
                      <span id="total-stock" class="badge bg-primary fs-6">0</span>
                    </div>
                  </div>
                </div>
              </div>
              <input type="hidden" name="stock_quantity" id="stock_quantity_hidden" value="0">
            </div>

            <div class="mb-3">
              <label class="form-label">Ảnh sản phẩm</label>
              <?php if (isset($product['image']) && $product['image']): ?>
                <div class="mb-2">
                  <img src="/uploads/<?= e($product['image']) ?>"
                       class="img-thumbnail"
                       style="max-width: 200px; border-radius: 5px;">
                </div>
              <?php endif; ?>
              <input type="file" name="image" class="form-control" accept="image/*">
              <small class="text-muted">JPG, PNG, GIF, WEBP (tối đa 5MB)</small>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-danger">
                <i class="bi bi-save"></i> Lưu
              </button>
              <a href="/admin/products" class="btn btn-secondary">
                <i class="bi bi-x-circle"></i> Hủy
              </a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Auto-calculate total stock from all sizes
document.addEventListener('DOMContentLoaded', function() {
  const sizeInputs = document.querySelectorAll('.size-stock-input');
  const totalStockDisplay = document.getElementById('total-stock');
  const hiddenStockInput = document.getElementById('stock_quantity_hidden');

  function updateTotalStock() {
    let total = 0;
    sizeInputs.forEach(input => {
      const value = parseInt(input.value) || 0;
      total += value;
    });
    totalStockDisplay.textContent = total;
    hiddenStockInput.value = total;
  }

  sizeInputs.forEach(input => {
    input.addEventListener('input', updateTotalStock);
  });

  // Initial calculation
  updateTotalStock();
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>
