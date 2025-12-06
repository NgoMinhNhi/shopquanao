<!DOCTYPE html>
<html>
<head>
    <title>Test Checkout Form</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Test Checkout Form (No Modal)</h2>

        <?php
        session_start();
        require_once 'app/helpers.php';

        // Display flash messages
        if (isset($_SESSION['flash_error'])) {
            echo '<div class="alert alert-danger">' . $_SESSION['flash_error'] . '</div>';
            unset($_SESSION['flash_error']);
        }
        if (isset($_SESSION['flash_success'])) {
            echo '<div class="alert alert-success">' . $_SESSION['flash_success'] . '</div>';
            unset($_SESSION['flash_success']);
        }

        // Display cart info
        echo '<div class="alert alert-info">';
        echo 'Session cart count: ' . count($_SESSION['cart'] ?? []) . '<br>';
        echo 'User logged in: ' . (is_logged_in() ? 'YES' : 'NO') . '<br>';
        if (isset($_SESSION['user'])) {
            echo 'User: ' . $_SESSION['user']['name'] . '<br>';
        }
        echo '</div>';

        // Display cart items
        if (!empty($_SESSION['cart'])) {
            echo '<h4>Cart items:</h4><pre>';
            print_r($_SESSION['cart']);
            echo '</pre>';
        }
        ?>

        <div class="card">
            <div class="card-header">
                Checkout Form Test
            </div>
            <div class="card-body">
                <form method="POST" action="/cart/checkout">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <div class="mb-3">
                        <label>Họ và tên *</label>
                        <input type="text" class="form-control" name="customer_name"
                               value="<?= e($_SESSION['user']['name'] ?? 'Test User') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label>Số điện thoại *</label>
                        <input type="text" class="form-control" name="customer_phone"
                               value="0123456789" required>
                    </div>

                    <div class="mb-3">
                        <label>Địa chỉ *</label>
                        <textarea class="form-control" name="customer_address" required>123 Test Street</textarea>
                    </div>

                    <div class="mb-3">
                        <label>Ghi chú</label>
                        <textarea class="form-control" name="customer_note">Test order</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Submit Checkout</button>
                    <a href="/cart" class="btn btn-secondary">Back to Cart</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
