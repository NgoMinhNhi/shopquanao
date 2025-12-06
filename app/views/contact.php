<?php ob_start(); ?>

<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <h2 class="text-center text-danger mb-4">
        <i class="bi bi-envelope-heart"></i> LIÊN HỆ VỚI CHÚNG TÔI
      </h2>

      <div class="card shadow">
        <div class="card-body p-4">
          <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
              <i class="bi bi-check-circle-fill"></i> <?= e($success) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>

          <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
              <i class="bi bi-exclamation-triangle"></i> <?= e($error) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>

          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

            <div class="mb-3">
              <label class="form-label">
                <i class="bi bi-person"></i> Họ tên <span class="text-danger">*</span>
              </label>
              <input type="text" name="name" class="form-control"
                     value="<?= e($_POST['name'] ?? '') ?>"
                     placeholder="Nhập họ tên của bạn"
                     required>
            </div>

            <div class="mb-3">
              <label class="form-label">
                <i class="bi bi-envelope"></i> Email <span class="text-danger">*</span>
              </label>
              <input type="email" name="email" class="form-control"
                     value="<?= e($_POST['email'] ?? '') ?>"
                     placeholder="example@email.com"
                     required>
            </div>

            <div class="mb-3">
              <label class="form-label">
                <i class="bi bi-chat-dots"></i> Nội dung <span class="text-danger">*</span>
              </label>
              <textarea name="message" class="form-control" rows="6"
                        placeholder="Nhập nội dung bạn muốn gửi..."
                        required><?= e($_POST['message'] ?? '') ?></textarea>
              <small class="text-muted">Tối thiểu 10 ký tự</small>
            </div>

            <div class="d-grid">
              <button type="submit" class="btn btn-danger btn-lg">
                <i class="bi bi-send"></i> Gửi tin nhắn
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Contact Info -->
      <div class="row mt-5">
        <div class="col-md-4 text-center mb-3">
          <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
              <i class="bi bi-geo-alt-fill text-danger" style="font-size: 2.5rem;"></i>
              <h5 class="mt-3">Địa chỉ</h5>
              <p class="text-muted mb-0">
                123 Đường ABC<br>
                Quận 1, TP.HCM
              </p>
            </div>
          </div>
        </div>

        <div class="col-md-4 text-center mb-3">
          <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
              <i class="bi bi-telephone-fill text-danger" style="font-size: 2.5rem;"></i>
              <h5 class="mt-3">Điện thoại</h5>
              <p class="text-muted mb-0">
                Hotline: 0123 456 789<br>
                Hỗ trợ: 0987 654 321
              </p>
            </div>
          </div>
        </div>

        <div class="col-md-4 text-center mb-3">
          <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
              <i class="bi bi-clock-fill text-danger" style="font-size: 2.5rem;"></i>
              <h5 class="mt-3">Giờ làm việc</h5>
              <p class="text-muted mb-0">
                T2 - T6: 8:00 - 18:00<br>
                T7 - CN: 9:00 - 17:00
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
