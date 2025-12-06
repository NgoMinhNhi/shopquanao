<?php
class ContactController {
    public function index(): void {
        $success = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $message = trim($_POST['message'] ?? '');

            if (empty($name) || empty($email) || empty($message)) {
                $error = 'Vui lòng điền đầy đủ thông tin';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Email không hợp lệ';
            } else {
                require_once __DIR__ . '/../../config/database.php';
                $pdo = Database::getInstance();

                try {
                    $stmt = $pdo->prepare("INSERT INTO contacts (name, email, message) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $email, $message]);
                    $success = 'Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi sớm nhất.';

                    // Clear form
                    $_POST = [];
                } catch (Exception $e) {
                    $error = 'Có lỗi xảy ra. Vui lòng thử lại sau.';
                }
            }
        }

        include __DIR__ . '/../views/contact.php';
    }
}
