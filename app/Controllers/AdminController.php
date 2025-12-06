<?php
class AdminController {
    private $pdo;

    public function __construct() {
        require_once __DIR__ . '/../../config/database.php';
        $this->pdo = Database::getInstance();
    }

    // Dashboard admin
    public function index() {
        require_admin();
        include __DIR__ . '/../views/admin_list.php';
    }

    // Quản lý đơn hàng
    public function orders() {
        require_admin();

        // Lấy tất cả đơn hàng, join với users
        $sql = "SELECT o.*, u.name as user_name, u.email as user_email
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC";
        $stmt = $this->pdo->query($sql);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../views/admin/orders.php';
    }

    // Chi tiết đơn hàng
    public function orderDetail() {
        require_admin();

        $orderId = $_GET['id'] ?? null;
        if (!$orderId) {
            die('Missing order ID');
        }

        // Lấy thông tin đơn hàng
        $stmt = $this->pdo->prepare(
            "SELECT o.*, u.name as user_name, u.email as user_email
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.id
             WHERE o.id = ?"
        );
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            die('Order not found');
        }

        // Lấy các items trong đơn hàng
        $stmt = $this->pdo->prepare(
            "SELECT oi.*, p.image as product_image
             FROM order_items oi
             LEFT JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?"
        );
        $stmt->execute([$orderId]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../views/admin/order_detail.php';
    }

    // Cập nhật trạng thái đơn hàng
    public function updateOrderStatus() {
        require_admin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $orderId = $_POST['order_id'] ?? null;
            $newStatus = $_POST['status'] ?? 'pending';

            if ($orderId) {
                if (session_status() === PHP_SESSION_NONE)
                    session_start();

                try {
                    $this->pdo->beginTransaction();

                    // Lấy thông tin đơn hàng hiện tại
                    $stmt = $this->pdo->prepare("SELECT status FROM orders WHERE id = ?");
                    $stmt->execute([$orderId]);
                    $order = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$order) {
                        throw new Exception('Đơn hàng không tồn tại');
                    }

                    $currentStatus = $order['status'];

                    // Ngăn cập nhật nếu đơn hàng đã hoàn thành hoặc đã hủy
                    if (in_array($currentStatus, ['completed', 'cancelled'])) {
                        $_SESSION['flash_error'] = 'Không thể cập nhật trạng thái đơn hàng đã hoàn thành hoặc đã hủy';
                        $this->pdo->rollBack();
                        header('Location: /admin/orders');
                        exit;
                    }

                    // Cập nhật trạng thái đơn hàng
                    $updateFields = ['status = ?'];
                    $updateParams = [$newStatus];

                    // Thêm confirmed_at nếu chuyển sang trạng thái confirmed
                    if ($newStatus === 'confirmed' && $currentStatus !== 'confirmed') {
                        $updateFields[] = 'confirmed_at = CURRENT_TIMESTAMP';
                    }

                    $sql = "UPDATE orders SET " . implode(', ', $updateFields) . " WHERE id = ?";
                    $updateParams[] = $orderId;
                    $stmt = $this->pdo->prepare($sql);
                    $stmt->execute($updateParams);

                    // Trừ số lượng kho khi chuyển sang trạng thái "Đã xác nhận"
                    if ($newStatus === 'confirmed' && $currentStatus !== 'confirmed') {
                        // Lấy tất cả items trong đơn hàng với size info
                        $stmt = $this->pdo->prepare("SELECT product_id, product_name, size, quantity FROM order_items WHERE order_id = ?");
                        $stmt->execute([$orderId]);
                        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        require_once __DIR__ . '/../Models/ProductSize.php';
                        $productSizeModel = new ProductSize();

                        // Trừ stock_quantity theo size cho từng sản phẩm
                        foreach ($orderItems as $item) {
                            if (!empty($item['size'])) {
                                // Trừ theo size cụ thể
                                try {
                                    $productSizeModel->deductStock($item['product_id'], $item['size'], $item['quantity']);
                                } catch (Exception $e) {
                                    throw new Exception('Sản phẩm "' . $item['product_name'] . '" ' . $e->getMessage());
                                }

                                // Cập nhật lại tổng stock của product
                                $totalStock = $productSizeModel->getTotalStock($item['product_id']);
                                $stmt = $this->pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
                                $stmt->execute([$totalStock, $item['product_id']]);

                            } else {
                                // Fallback: Trừ stock tổng nếu không có size (backward compatibility)
                                $stmt = $this->pdo->prepare(
                                    "UPDATE products
                                     SET stock_quantity = stock_quantity - ?
                                     WHERE id = ? AND stock_quantity >= ?"
                                );
                                $stmt->execute([$item['quantity'], $item['product_id'], $item['quantity']]);

                                if ($stmt->rowCount() === 0) {
                                    $stmtProduct = $this->pdo->prepare("SELECT name, stock_quantity FROM products WHERE id = ?");
                                    $stmtProduct->execute([$item['product_id']]);
                                    $product = $stmtProduct->fetch(PDO::FETCH_ASSOC);
                                    throw new Exception('Sản phẩm "' . $product['name'] . '" không đủ hàng trong kho (còn ' . $product['stock_quantity'] . ' sản phẩm)');
                                }
                            }
                        }
                    }

                    $this->pdo->commit();
                    $_SESSION['flash_success'] = 'Cập nhật trạng thái đơn hàng thành công';

                } catch (Exception $e) {
                    $this->pdo->rollBack();
                    $_SESSION['flash_error'] = 'Lỗi: ' . $e->getMessage();
                }
            }
        }

        header('Location: /admin/orders');
        exit;
    }
}
?>
