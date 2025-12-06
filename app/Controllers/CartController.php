<?php
class CartController
{
    // Hiển thị giỏ hàng
    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();

        $sessionCart = $_SESSION['cart'] ?? [];
        $cart = [];
        $invalidItems = [];

        if (!empty($sessionCart)) {
            require __DIR__ . '/../../config/database.php';
            require_once __DIR__ . '/../Models/ProductSize.php';
            $productSizeModel = new ProductSize();

            foreach ($sessionCart as $cartKey => $item) {
                $productId = is_array($item) ? $item['product_id'] : $cartKey;
                $size = is_array($item) ? ($item['size'] ?? null) : null;

                // Fetch product details from database
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = TRUE");
                $stmt->execute([$productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($product) {
                    // Get size-specific stock if size is specified
                    $stockQuantity = $product['stock_quantity'];
                    if ($size) {
                        $sizeStock = $productSizeModel->getStockBySize($productId, $size);
                        $stockQuantity = $sizeStock !== null ? $sizeStock : 0;
                    }

                    $cart[$cartKey] = [
                        'product_id' => $productId,
                        'name' => $product['name'],
                        'price' => $product['price'],
                        'image' => $product['image'],
                        'description' => $product['description'],
                        'quantity' => is_array($item) ? $item['quantity'] : 1,
                        'size' => $size,
                        'color' => is_array($item) ? ($item['color'] ?? null) : null,
                        'stock_quantity' => $stockQuantity
                    ];
                } else {
                    // Đánh dấu item không hợp lệ để xóa
                    $invalidItems[] = $cartKey;
                }
            }

            // Xóa các items không hợp lệ khỏi session
            if (!empty($invalidItems)) {
                foreach ($invalidItems as $key) {
                    unset($_SESSION['cart'][$key]);
                }
                $_SESSION['flash_error'] = 'Một số sản phẩm không còn tồn tại và đã được xóa khỏi giỏ hàng';
            }
        }

        include __DIR__ . '/../views/cart.php';
    }

    // Thêm sản phẩm vào giỏ
    public function add(): void
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();

        $id = $_GET['id'] ?? $_POST['id'] ?? null;
        $size = $_GET['size'] ?? $_POST['size'] ?? null;
        $color = $_GET['color'] ?? $_POST['color'] ?? null;
        $quantity = (int)($_GET['quantity'] ?? $_POST['quantity'] ?? 1);

        if (!$id || $quantity <= 0) {
            $_SESSION['flash_error'] = 'Dữ liệu không hợp lệ';
            header('Location: /products');
            exit;
        }

        require __DIR__ . '/../../config/database.php';

        // Check product exists and is active
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = TRUE");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $_SESSION['flash_error'] = 'Sản phẩm không tồn tại';
            header('Location: /products');
            exit;
        }

        // Check stock by size
        require_once __DIR__ . '/../Models/ProductSize.php';
        $productSizeModel = new ProductSize();

        if ($size) {
            $sizeStock = $productSizeModel->getStockBySize($id, $size);
            if ($sizeStock === null || $sizeStock < $quantity) {
                $_SESSION['flash_error'] = 'Size ' . $size . ' không đủ hàng trong kho (còn ' . ($sizeStock ?? 0) . ' sản phẩm)';
                header('Location: /products?action=detail&id=' . $id);
                exit;
            }
        } else {
            $_SESSION['flash_error'] = 'Vui lòng chọn size sản phẩm';
            header('Location: /products?action=detail&id=' . $id);
            exit;
        }

        // Initialize cart
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        // Create cart key (support size/color variants)
        $cartKey = $id;
        if ($size) $cartKey .= '_' . $size;
        if ($color) $cartKey .= '_' . $color;

        // Add or update quantity
        if (isset($_SESSION['cart'][$cartKey])) {
            $newQty = $_SESSION['cart'][$cartKey]['quantity'] + $quantity;
            $sizeStock = $productSizeModel->getStockBySize($id, $size);
            if ($newQty > $sizeStock) {
                $_SESSION['flash_error'] = 'Không thể thêm quá số lượng tồn kho size ' . $size;
                header('Location: /cart');
                exit;
            }
            $_SESSION['cart'][$cartKey]['quantity'] = $newQty;
        } else {
            $_SESSION['cart'][$cartKey] = [
                'product_id' => $id,
                'quantity' => $quantity,
                'size' => $size,
                'color' => $color
            ];
        }

        $_SESSION['cart_count'] = count($_SESSION['cart']);
        $_SESSION['flash_success'] = 'Đã thêm sản phẩm vào giỏ hàng';
        header('Location: /cart');
        exit;
    }

    // Xóa sản phẩm khỏi giỏ
    public function remove(): void
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();

        $id = $_GET['id'] ?? null;
        if ($id && isset($_SESSION['cart'][$id])) {
            unset($_SESSION['cart'][$id]);
        }

        header('Location: /cart');
        exit;
    }

    // Cập nhật số lượng (AJAX)
    public function updateQuantity(): void
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();

        header('Content-Type: application/json');

        try {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $cartKey = $_POST['id'] ?? null;
                $quantity = (int)($_POST['quantity'] ?? 1);

            if ($cartKey && isset($_SESSION['cart'][$cartKey]) && $quantity > 0) {
                require_once __DIR__ . '/../../config/database.php';
                $pdo = Database::getInstance();

                // Get product ID and size from cart
                $item = $_SESSION['cart'][$cartKey];
                $productId = is_array($item) ? $item['product_id'] : $cartKey;
                $size = is_array($item) ? ($item['size'] ?? null) : null;

                // Fetch product price from database
                $stmt = $pdo->prepare("SELECT price, stock_quantity FROM products WHERE id = ? AND is_active = TRUE");
                $stmt->execute([$productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($product) {
                    // Check stock by size
                    require_once __DIR__ . '/../Models/ProductSize.php';
                    $productSizeModel = new ProductSize();

                    if ($size) {
                        $sizeStock = $productSizeModel->getStockBySize($productId, $size);
                        if ($quantity > $sizeStock) {
                            echo json_encode([
                                'success' => false,
                                'error' => 'Size ' . $size . ' không đủ hàng trong kho (còn ' . $sizeStock . ')'
                            ]);
                            exit;
                        }
                    } else {
                        // Fallback to product stock if no size
                        if ($quantity > $product['stock_quantity']) {
                            echo json_encode([
                                'success' => false,
                                'error' => 'Không đủ hàng trong kho'
                            ]);
                            exit;
                        }
                    }

                    // Update quantity in session
                    $_SESSION['cart'][$cartKey]['quantity'] = $quantity;

                    // Calculate subtotal for this item
                    $subtotal = $product['price'] * $quantity;

                    // Calculate total for entire cart
                    $total = 0;
                    foreach ($_SESSION['cart'] as $key => $cartItem) {
                        $pid = is_array($cartItem) ? $cartItem['product_id'] : $key;
                        $qty = is_array($cartItem) ? $cartItem['quantity'] : 1;

                        $stmtPrice = $pdo->prepare("SELECT price FROM products WHERE id = ?");
                        $stmtPrice->execute([$pid]);
                        $productPrice = $stmtPrice->fetchColumn();

                        if ($productPrice) {
                            $total += $productPrice * $qty;
                        }
                    }

                    echo json_encode([
                        'success' => true,
                        'cart_count' => count($_SESSION['cart']),
                        'total' => $total,
                        'subtotal' => $subtotal
                    ]);
                    exit;
                }
            }
        }

        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit;

        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
            exit;
        }
    }

    // Thanh toán giỏ hàng
    public function checkout(): void
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();

        // DEBUG: Log checkout attempt
        error_log('=== CHECKOUT CALLED ===');
        error_log('Cart items: ' . count($_SESSION['cart'] ?? []));
        error_log('Method: ' . $_SERVER['REQUEST_METHOD']);
        error_log('POST data: ' . print_r($_POST, true));

        if (empty($_SESSION['cart'])) {
            error_log('ERROR: Cart is empty!');
            $_SESSION['flash_error'] = 'Giỏ hàng trống. Vui lòng thêm sản phẩm trước khi thanh toán.';
            header('Location: /cart');
            exit;
        }

        // Check nếu chưa login thì yêu cầu login
        if (!is_logged_in()) {
            $_SESSION['redirect_after_login'] = '/cart';
            header('Location: /auth/login');
            exit;
        }

        // Check if POST request
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            error_log('ERROR: Not a POST request');
            $_SESSION['flash_error'] = 'Yêu cầu không hợp lệ (không phải POST)';
            header('Location: /cart');
            exit;
        }

        if (!csrf_verify()) {
            error_log('ERROR: CSRF token invalid');
            error_log('Session CSRF: ' . ($_SESSION['csrf_token'] ?? 'NONE'));
            error_log('POST CSRF: ' . ($_POST['csrf_token'] ?? 'NONE'));
            $_SESSION['flash_error'] = 'Yêu cầu không hợp lệ (CSRF token không đúng)';
            header('Location: /cart');
            exit;
        }

        // Get customer info from form
        $customerName = trim($_POST['customer_name'] ?? '');
        $customerPhone = trim($_POST['customer_phone'] ?? '');
        $customerAddress = trim($_POST['customer_address'] ?? '');
        $customerNote = trim($_POST['customer_note'] ?? '');

        // Validate
        if (empty($customerName) || empty($customerPhone) || empty($customerAddress)) {
            $_SESSION['flash_error'] = 'Vui lòng điền đầy đủ thông tin bắt buộc';
            header('Location: /cart');
            exit;
        }

        if (!preg_match('/^[0-9]{10,11}$/', $customerPhone)) {
            $_SESSION['flash_error'] = 'Số điện thoại không hợp lệ (10-11 số)';
            header('Location: /cart');
            exit;
        }

        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        try {
            $pdo->beginTransaction();

            // Tính tổng tiền và load product details
            $subtotal = 0;
            $orderItems = [];
            $invalidItems = [];

            foreach ($_SESSION['cart'] as $cartKey => $item) {
                $productId = is_array($item) ? $item['product_id'] : $cartKey;
                $quantity = is_array($item) ? $item['quantity'] : 1;
                $size = is_array($item) ? ($item['size'] ?? null) : null;
                $color = is_array($item) ? ($item['color'] ?? null) : null;

                // Get fresh product data
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = TRUE");
                $stmt->execute([$productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    // Thêm vào danh sách xóa thay vì throw exception ngay
                    $invalidItems[] = $cartKey;
                    continue;
                }

                // Check stock
                if ($product['stock_quantity'] < $quantity) {
                    throw new Exception('Sản phẩm "' . $product['name'] . '" không đủ hàng');
                }

                $itemSubtotal = $product['price'] * $quantity;
                $subtotal += $itemSubtotal;

                $orderItems[] = [
                    'product_id' => $productId,
                    'product_name' => $product['name'],
                    'product_image' => $product['image'],
                    'product_price' => $product['price'],
                    'size' => $size,
                    'color' => $color,
                    'quantity' => $quantity,
                    'subtotal' => $itemSubtotal
                ];
            }

            // Nếu có sản phẩm không hợp lệ, xóa khỏi cart và thông báo
            if (!empty($invalidItems)) {
                $pdo->rollBack();
                foreach ($invalidItems as $key) {
                    unset($_SESSION['cart'][$key]);
                }
                $_SESSION['flash_error'] = 'Một số sản phẩm trong giỏ hàng không còn tồn tại. Vui lòng kiểm tra lại giỏ hàng.';
                header('Location: /cart');
                exit;
            }

            // Kiểm tra giỏ hàng có rỗng không sau khi xóa invalid items
            if (empty($orderItems)) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Giỏ hàng trống hoặc không có sản phẩm hợp lệ';
                header('Location: /cart');
                exit;
            }

            // Tính phí vận chuyển (miễn phí nếu >= 500k)
            $shippingFee = $subtotal >= 500000 ? 0 : 30000;
            $totalAmount = $subtotal + $shippingFee;

            // Lấy thông tin user
            $user = $_SESSION['user'];

            // Generate order code
            $stmt = $pdo->query("SELECT generate_order_code()");
            $orderCode = $stmt->fetchColumn();

            // Tạo đơn hàng với thông tin từ form
            $stmt = $pdo->prepare(
                "INSERT INTO orders (
                    order_code, user_id, customer_name, customer_email, customer_phone,
                    customer_address, customer_note, subtotal, shipping_fee, total_amount,
                    payment_method, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'COD', 'pending') RETURNING id"
            );
            $stmt->execute([
                $orderCode,
                $user['id'],
                $customerName,
                $user['email'],
                $customerPhone,
                $customerAddress,
                $customerNote,
                $subtotal,
                $shippingFee,
                $totalAmount
            ]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $orderId = $result['id'];

            // Thêm order items
            $stmt = $pdo->prepare(
                "INSERT INTO order_items (
                    order_id, product_id, product_name, product_image,
                    product_price, size, color, quantity, subtotal
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($orderItems as $item) {
                $stmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['product_name'],
                    $item['product_image'],
                    $item['product_price'],
                    $item['size'],
                    $item['color'],
                    $item['quantity'],
                    $item['subtotal']
                ]);

                // Update sold_count
                $stmtUpdate = $pdo->prepare(
                    "UPDATE products SET sold_count = sold_count + ? WHERE id = ?"
                );
                $stmtUpdate->execute([$item['quantity'], $item['product_id']]);
            }

            $pdo->commit();

            // Xóa giỏ hàng
            $_SESSION['cart'] = [];
            $_SESSION['cart_count'] = 0;

            // Toast thành công và redirect
            $_SESSION['flash_success'] = 'Đặt hàng thành công! Mã đơn: ' . $orderCode;
            header('Location: /orders');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Lỗi thanh toán: ' . $e->getMessage();
            header('Location: /cart');
            exit;
        }
    }

    // Trang checkout success
    public function checkoutSuccess(): void
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();

        $orderId = $_GET['order'] ?? null;

        include __DIR__ . '/../views/checkout_success.php';
    }
}
?>
