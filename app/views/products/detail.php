<?php ob_start(); ?>

<div class="container my-4">
    <?php if (!empty($product)): ?>
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/"><i class="bi bi-house-door"></i> Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="/products">Sản phẩm</a></li>
                <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- Product Image -->
            <div class="col-md-5">
                <div class="card border-0 shadow-sm">
                    <div class="product-image-wrapper">
                        <img src="/uploads/<?= e($product['image']) ?>"
                             class="card-img-top"
                             alt="<?= e($product['name']) ?>"
                             onerror="this.src='https://via.placeholder.com/500x500?text=No+Image'">
                    </div>
                </div>
            </div>

            <!-- Product Info -->
            <div class="col-md-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="card-title fw-bold text-danger mb-3">
                            <?= e($product['name']) ?>
                        </h2>

                        <div class="mb-4">
                            <h3 class="text-danger fw-bold mb-0">
                                <?= format_vnd($product['price']) ?>
                            </h3>
                            <small class="text-muted">Giá đã bao gồm VAT</small>
                        </div>

                        <div class="mb-4">
                            <p class="mb-2">
                                <strong><i class="bi bi-box-seam"></i> Tình trạng:</strong>
                                <?php
                                $totalStock = ($product['stock_quantity'] ?? 0);
                                $hasStock = $totalStock > 0;
                                ?>
                                <?php if ($hasStock): ?>
                                    <span class="badge bg-success">Còn hàng (<?= $totalStock ?> sản phẩm)</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Hết hàng</span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="mb-4">
                            <h5 class="fw-bold"><i class="bi bi-file-text"></i> Mô tả sản phẩm</h5>
                            <p class="text-muted">
                                <?= nl2br(e($product['description'])) ?>
                            </p>
                        </div>

                        <hr>

                        <!-- Add to Cart Form -->
                        <?php if ($hasStock): ?>
                            <form method="GET" action="/cart/add" class="mt-4">
                                <input type="hidden" name="id" value="<?= $product['id'] ?>">

                                <div class="mb-3">
                                    <label for="size" class="form-label fw-bold">
                                        <i class="bi bi-rulers"></i> Chọn size:
                                    </label>
                                    <select name="size" id="size" class="form-select" required>
                                        <option value="">-- Chọn size --</option>
                                        <?php
                                        $sizes = ['S' => 'Size S', 'M' => 'Size M', 'L' => 'Size L', 'XL' => 'Size XL', 'XXL' => 'Size XXL'];
                                        foreach ($sizes as $sizeCode => $sizeName):
                                            $sizeStock = $sizeStocks[$sizeCode] ?? 0;
                                            $disabled = $sizeStock <= 0 ? 'disabled' : '';
                                            $stockInfo = $sizeStock > 0 ? " (Còn {$sizeStock})" : " (Hết hàng)";
                                        ?>
                                            <option value="<?= $sizeCode ?>" <?= $disabled ?>>
                                                <?= $sizeName ?><?= $stockInfo ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle"></i> Size hết hàng sẽ không thể chọn
                                    </small>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-danger btn-lg">
                                        <i class="bi bi-cart-plus-fill"></i> Thêm vào giỏ hàng
                                    </button>
                                    <a href="/products" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-left"></i> Quay lại danh sách
                                    </a>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i> Tất cả các size hiện tại đã hết hàng
                            </div>
                            <div class="d-grid gap-2">
                                <a href="/products" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-left"></i> Quay lại danh sách
                                </a>
                            </div>
                        <?php endif; ?>

                        <!-- Product Features -->
                        <div class="mt-4">
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="p-2 border rounded">
                                        <i class="bi bi-truck text-success fs-4"></i>
                                        <p class="small mb-0 mt-1">Giao hàng nhanh</p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 border rounded">
                                        <i class="bi bi-shield-check text-primary fs-4"></i>
                                        <p class="small mb-0 mt-1">Hàng chính hãng</p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 border rounded">
                                        <i class="bi bi-arrow-repeat text-warning fs-4"></i>
                                        <p class="small mb-0 mt-1">Đổi trả 7 ngày</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="alert alert-warning text-center">
            <i class="bi bi-exclamation-triangle"></i> Không tìm thấy sản phẩm.
            <br>
            <a href="/products" class="btn btn-danger mt-2">
                <i class="bi bi-arrow-left"></i> Quay lại danh sách
            </a>
        </div>
    <?php endif; ?>
</div>

<style>
.product-image-wrapper {
    position: relative;
    overflow: hidden;
    background: #f8f9fa;
    border-radius: 8px;
}

.product-image-wrapper img {
    width: 100%;
    height: auto;
    max-height: 500px;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.product-image-wrapper:hover img {
    transform: scale(1.05);
}

.breadcrumb-item a {
    text-decoration: none;
    color: #6c757d;
}

.breadcrumb-item a:hover {
    color: #dc3545;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .product-image-wrapper img {
        max-height: 350px;
    }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>