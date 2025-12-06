<?php
require_once __DIR__ . '/../Models/Product.php';

class ProductController {
    // Hiển thị danh sách sản phẩm
    public function index(): void {
        $productModel = new Product();

        // Lấy tham số tìm kiếm và lọc từ URL
        $params = [
            'search' => $_GET['search'] ?? '',
            'category_id' => $_GET['category'] ?? '',
            'min_price' => $_GET['min_price'] ?? '',
            'max_price' => $_GET['max_price'] ?? '',
            'sort' => $_GET['sort'] ?? 'newest'
        ];

        // Sử dụng phương thức search nếu có bất kỳ filter nào
        if (!empty($params['search']) || !empty($params['category_id']) ||
            !empty($params['min_price']) || !empty($params['max_price'])) {
            $products = $productModel->search($params);
        } else {
            // Nếu không có filter, vẫn dùng search để có sort
            $products = $productModel->search($params);
        }

        // Lấy danh sách categories cho filter
        require_once __DIR__ . '/../Models/Category.php';
        $categoryModel = new Category();
        $categories = $categoryModel->all();

        include __DIR__ . '/../views/products/list.php';
    }

    // Hiển thị chi tiết sản phẩm
    public function detail(): void {
        if (!isset($_GET['id'])) {
            die('Thiếu ID sản phẩm');
        }

        $productModel = new Product();
        $product = $productModel->find($_GET['id']);

        if (!$product) {
            http_response_code(404);
            die('Sản phẩm không tồn tại');
        }

        // Load size stocks
        require_once __DIR__ . '/../Models/ProductSize.php';
        $productSizeModel = new ProductSize();
        $sizeStocks = $productSizeModel->getSizesAsArray($product['id']);

        include __DIR__ . '/../views/products/detail.php';
    }

    // Xử lý tìm kiếm từ search box header
    public function search(): void {
        $query = $_GET['q'] ?? '';

        // Redirect đến trang products với tham số search
        header('Location: /products?search=' . urlencode($query));
        exit;
    }

    // Trang quản trị sản phẩm (chỉ admin)
    public function adminlist(): void {
        require_admin(); // Check quyền admin

        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        // Get filter parameters
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        // Build query with filters
        $where = ['p.is_active = TRUE'];
        $params = [];

        if ($search) {
            $where[] = "(p.name ILIKE ? OR p.description ILIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($category) {
            $where[] = "p.category_id = ?";
            $params[] = $category;
        }

        $whereClause = implode(' AND ', $where);

        // Get total count
        $countSql = "SELECT COUNT(*) FROM products p WHERE $whereClause";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalProducts = $stmt->fetchColumn();
        $totalPages = ceil($totalProducts / $perPage);

        // Get products with pagination
        $sql = "SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE $whereClause
                ORDER BY p.created_at DESC
                LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get categories for filter
        require_once __DIR__ . '/../Models/Category.php';
        $categoryModel = new Category();
        $categories = $categoryModel->all();

        // Get all products for statistics
        $allProductsStmt = $pdo->query("SELECT price FROM products WHERE is_active = TRUE");
        $allProducts = $allProductsStmt->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../views/admin/admin_list.php';
    }

    // Tạo sản phẩm mới
    public function create(): void {
        require_admin();

        // Lấy danh sách categories
        require_once __DIR__ . '/../Models/Category.php';
        $categoryModel = new Category();
        $categories = $categoryModel->all();

        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $price = $_POST['price'] ?? 0;
            $stock_quantity = $_POST['stock_quantity'] ?? 0;
            $category_id = $_POST['category_id'] ?? null;

            // Upload ảnh
            $imageName = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = upload_image($_FILES['image']);
                if (isset($uploadResult['error'])) {
                    $error = $uploadResult['error'];
                } else {
                    $imageName = $uploadResult['filename'];
                }
            }

            if (!$error && $name && $price) {
                if (session_status() === PHP_SESSION_NONE)
                    session_start();

                require_once __DIR__ . '/../../config/database.php';
                $pdo = Database::getInstance();

                // Tạo slug từ name
                $baseSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
                $slug = $baseSlug;

                // Check if slug exists and make it unique
                $counter = 1;
                while (true) {
                    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE slug = ?");
                    $checkStmt->execute([$slug]);
                    $exists = $checkStmt->fetchColumn();

                    if (!$exists) {
                        break; // Slug is unique
                    }

                    // Add counter to make it unique
                    $slug = $baseSlug . '-' . $counter;
                    $counter++;
                }

                try {
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare("INSERT INTO products (name, slug, description, price, stock_quantity, image, category_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $slug, $description, $price, $stock_quantity, $imageName, $category_id]);

                    $productId = $pdo->lastInsertId();

                    // Save size stocks
                    require_once __DIR__ . '/../Models/ProductSize.php';
                    $productSizeModel = new ProductSize();
                    $sizeStocks = $_POST['size_stock'] ?? [];
                    $productSizeModel->updateProductSizes($productId, $sizeStocks);

                    $pdo->commit();

                    $_SESSION['flash_success'] = 'Thêm sản phẩm thành công! Đang chuyển đến danh sách...';
                    header('Location: /admin/products');
                    exit;
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'Lỗi khi thêm sản phẩm: ' . $e->getMessage();
                }
            }
        }

        include __DIR__ . '/../views/products/admin_form.php';
    }

    // Sửa sản phẩm
    public function edit(): void {
        require_admin();

        $id = $_GET['id'] ?? null;
        if (!$id) {
            die('Missing product ID');
        }

        $productModel = new Product();
        $product = $productModel->find($id);

        if (!$product) {
            die('Product not found');
        }

        // Lấy danh sách categories
        require_once __DIR__ . '/../Models/Category.php';
        $categoryModel = new Category();
        $categories = $categoryModel->all();

        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $price = $_POST['price'] ?? 0;
            $stock_quantity = $_POST['stock_quantity'] ?? 0;
            $category_id = $_POST['category_id'] ?? null;
            $imageName = $product['image']; // Giữ ảnh cũ

            // Upload ảnh mới nếu có
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = upload_image($_FILES['image']);
                if (isset($uploadResult['error'])) {
                    $error = $uploadResult['error'];
                } else {
                    // Xóa ảnh cũ
                    delete_image($product['image']);
                    $imageName = $uploadResult['filename'];
                }
            }

            if (!$error && $name && $price) {
                if (session_status() === PHP_SESSION_NONE)
                    session_start();

                require_once __DIR__ . '/../../config/database.php';
                $pdo = Database::getInstance();

                // Tạo slug từ name
                $baseSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
                $slug = $baseSlug;

                // Check if slug exists (excluding current product)
                $counter = 1;
                while (true) {
                    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE slug = ? AND id != ?");
                    $checkStmt->execute([$slug, $id]);
                    $exists = $checkStmt->fetchColumn();

                    if (!$exists) {
                        break; // Slug is unique
                    }

                    // Add counter to make it unique
                    $slug = $baseSlug . '-' . $counter;
                    $counter++;
                }

                try {
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare("UPDATE products SET name = ?, slug = ?, description = ?, price = ?, stock_quantity = ?, image = ?, category_id = ? WHERE id = ?");
                    $stmt->execute([$name, $slug, $description, $price, $stock_quantity, $imageName, $category_id, $id]);

                    // Update size stocks
                    require_once __DIR__ . '/../Models/ProductSize.php';
                    $productSizeModel = new ProductSize();
                    $sizeStocks = $_POST['size_stock'] ?? [];
                    $productSizeModel->updateProductSizes($id, $sizeStocks);

                    $pdo->commit();

                    $_SESSION['flash_success'] = 'Cập nhật sản phẩm thành công!';
                    header('Location: /admin/products');
                    exit;
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'Lỗi khi cập nhật sản phẩm: ' . $e->getMessage();
                }
            }
        }

        include __DIR__ . '/../views/products/admin_form.php';
    }

    // Xóa sản phẩm
    public function delete(): void {
        require_admin();

        $id = $_GET['id'] ?? null;
        if (!$id) {
            die('Missing product ID');
        }

        $productModel = new Product();
        $product = $productModel->find($id);

        if ($product) {
            // Xóa ảnh
            delete_image($product['image']);

            // Xóa size stocks (CASCADE sẽ tự động xóa nhưng explicit tốt hơn)
            require_once __DIR__ . '/../Models/ProductSize.php';
            $productSizeModel = new ProductSize();
            $productSizeModel->deleteSizesByProductId($id);

            // Xóa record
            require __DIR__ . '/../../config/database.php';
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
        }

        header('Location: /admin/products');
        exit;
    }
}
