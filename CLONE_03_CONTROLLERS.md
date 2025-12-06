# 🎮 CLONE PROJECT - PHẦN 3: CONTROLLERS

> **File trước:** [CLONE_02_MODELS.md](CLONE_02_MODELS.md) - Models
> **File này:** Tạo 5 Controllers (Home, Product, Auth, Cart, Admin)
> **File sau:** CLONE_04_VIEWS.md - Views

---

## 🎯 Mục tiêu phần này

Tạo 5 Controllers để xử lý logic nghiệp vụ:
1. **HomeController** - Trang chủ
2. **ProductController** - Quản lý sản phẩm (User + Admin)
3. **AuthController** - Đăng nhập, Đăng ký
4. **CartController** - Giỏ hàng, Checkout
5. **AdminController** - Quản lý đơn hàng

---

## 📚 Controller là gì?

**Controller** trong MVC Pattern:
- Nhận **request** từ user (URL, form submit)
- Gọi **Model** để lấy/lưu dữ liệu
- Truyền dữ liệu cho **View** để hiển thị
- Xử lý **logic nghiệp vụ** (validate, authorization, etc.)

**Flow:**
```
User request
    ↓
Controller nhận request
    ↓
Controller gọi Model
    ↓
Model trả data
    ↓
Controller truyền data cho View
    ↓
View render HTML
    ↓
Response về User
```

---

# PHẦN 1: HOMECONTROLLER

## Bước 1.1: Tạo HomeController

### 📄 File: `app/Controllers/HomeController.php`

```php
<?php
/**
 * ============================================================================
 * HOME CONTROLLER
 * ============================================================================
 * Xử lý trang chủ và các trang tĩnh
 */

require_once __DIR__ . '/../Models/Product.php';

class HomeController
{
    /**
     * Hiển thị trang chủ
     * URL: GET /
     */
    public function index()
    {
        // Lấy 8 sản phẩm mới nhất
        $productModel = new Product();
        $latest = $productModel->latest(8);

        // Include view
        include __DIR__ . '/../views/home.php';
    }

    /**
     * Trang giới thiệu
     * URL: GET /about
     */
    public function about()
    {
        include __DIR__ . '/../views/about.php';
    }

    /**
     * Trang liên hệ
     * URL: GET /contact
     */
    public function contact()
    {
        // Nếu là POST request → Xử lý form submit
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $this->handleContactForm();
            return;
        }

        // GET request → Hiển thị form
        include __DIR__ . '/../views/contact.php';
    }

    /**
     * Xử lý form liên hệ
     * @return void
     */
    private function handleContactForm()
    {
        // Validate dữ liệu
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        // Validation đơn giản
        if (empty($name) || empty($email) || empty($message)) {
            $_SESSION['flash_error'] = 'Vui lòng điền đầy đủ thông tin';
            header('Location: /contact');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Email không hợp lệ';
            header('Location: /contact');
            exit;
        }

        // Lưu vào database
        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO contacts (name, email, subject, message)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([$name, $email, $subject, $message]);

            $_SESSION['flash_success'] = 'Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi sớm.';
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = 'Có lỗi xảy ra, vui lòng thử lại sau';
            error_log("Contact form error: " . $e->getMessage());
        }

        header('Location: /contact');
        exit;
    }
}
```

---

## 📖 Giải thích HomeController

### 1. **Method Naming Convention**

```php
public function index()    // Trang chính (/)
public function about()    // Trang giới thiệu (/about)
public function contact()  // Trang liên hệ (/contact)
```

**Convention:**
- `index()` = default action
- Method name = URL path
- CamelCase trong code, kebab-case trong URL

### 2. **RESTful Method Pattern**

```php
public function contact()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Xử lý form submit
        $this->handleContactForm();
        return;
    }

    // Hiển thị form
    include __DIR__ . '/../views/contact.php';
}
```

**Pattern:**
- GET request → Hiển thị form
- POST request → Xử lý data
- Cùng 1 URL, khác method HTTP

### 3. **Private Helper Methods**

```php
private function handleContactForm()
{
    // Logic phức tạp tách ra method riêng
}
```

**Tại sao dùng private?**
- Method này chỉ dùng nội bộ trong class
- Không được gọi từ router
- Giữ code clean, dễ test

### 4. **Filter Functions**

```php
filter_var($email, FILTER_VALIDATE_EMAIL)
```

**Một số filters hữu ích:**
```php
FILTER_VALIDATE_EMAIL   // Validate email
FILTER_VALIDATE_URL     // Validate URL
FILTER_VALIDATE_INT     // Validate integer
FILTER_SANITIZE_STRING  // Loại bỏ tags HTML
FILTER_SANITIZE_EMAIL   // Loại bỏ ký tự không hợp lệ trong email
```

---

# PHẦN 2: PRODUCTCONTROLLER

Đây là Controller phức tạp nhất vì xử lý cả user và admin!

## Bước 2.1: Tạo ProductController

### 📄 File: `app/Controllers/ProductController.php`

```php
<?php
/**
 * ============================================================================
 * PRODUCT CONTROLLER
 * ============================================================================
 * Xử lý:
 * - User: Xem danh sách, chi tiết sản phẩm
 * - Admin: CRUD sản phẩm với quản lý size
 */

require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/Category.php';
require_once __DIR__ . '/../Models/ProductSize.php';

class ProductController
{
    // ========================================================================
    // USER ACTIONS
    // ========================================================================

    /**
     * Hiển thị danh sách sản phẩm
     * URL: GET /products
     */
    public function index()
    {
        $productModel = new Product();

        // Lấy tham số tìm kiếm và lọc từ URL
        $params = [
            'search' => $_GET['search'] ?? '',
            'category_id' => $_GET['category'] ?? '',
            'min_price' => $_GET['min_price'] ?? '',
            'max_price' => $_GET['max_price'] ?? '',
            'sort' => $_GET['sort'] ?? 'newest'
        ];

        // Tìm kiếm/lọc sản phẩm
        $products = $productModel->search($params);

        // Lấy danh sách categories cho filter sidebar
        $categoryModel = new Category();
        $categories = $categoryModel->all();

        include __DIR__ . '/../views/products/list.php';
    }

    /**
     * Hiển thị chi tiết sản phẩm
     * URL: GET /products/{id}
     */
    public function detail()
    {
        // Validate ID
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
        $productSizeModel = new ProductSize();
        $sizeStocks = $productSizeModel->getSizesAsArray($product['id']);

        include __DIR__ . '/../views/products/detail.php';
    }

    // ========================================================================
    // ADMIN ACTIONS
    // ========================================================================

    /**
     * Danh sách sản phẩm (admin)
     * URL: GET /admin/products
     */
    public function adminList()
    {
        require_admin(); // Yêu cầu quyền admin

        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        // Pagination
        $page = max(1, intval($_GET['page'] ?? 1));
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        // Filters
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';

        // Build query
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
        $categoryModel = new Category();
        $categories = $categoryModel->all();

        include __DIR__ . '/../views/admin/admin_list.php';
    }

    /**
     * Form tạo sản phẩm mới
     * URL: GET /admin/products/create
     */
    public function create()
    {
        require_admin();

        // Lấy danh sách categories
        $categoryModel = new Category();
        $categories = $categoryModel->all();

        $error = null;
        $success = null;

        // Xử lý POST request
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $error = $this->handleCreateProduct();
            if (!$error) {
                // Success → redirect đã xử lý trong handleCreateProduct
                return;
            }
        }

        include __DIR__ . '/../views/products/admin_form.php';
    }

    /**
     * Xử lý tạo sản phẩm
     * @return string|null Error message hoặc null nếu thành công
     */
    private function handleCreateProduct()
    {
        // Lấy dữ liệu từ form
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
                return $uploadResult['error'];
            }
            $imageName = $uploadResult['filename'];
        }

        // Validate
        if (empty($name) || empty($price)) {
            return 'Vui lòng điền đầy đủ thông tin';
        }

        // Tạo slug từ name
        $baseSlug = $this->createSlug($name);
        $slug = $this->makeUniqueSlug($baseSlug);

        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        try {
            $pdo->beginTransaction();

            // 1. Insert product
            $stmt = $pdo->prepare(
                "INSERT INTO products (name, slug, description, price, stock_quantity, image, category_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 RETURNING id"
            );
            $stmt->execute([$name, $slug, $description, $price, $stock_quantity, $imageName, $category_id]);

            $result = $stmt->fetch();
            $productId = $result['id'];

            // 2. Save size stocks
            $productSizeModel = new ProductSize();
            $sizeStocks = $_POST['size_stock'] ?? [];
            $productSizeModel->updateProductSizes($productId, $sizeStocks);

            $pdo->commit();

            $_SESSION['flash_success'] = 'Thêm sản phẩm thành công!';
            header('Location: /admin/products');
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return 'Lỗi khi thêm sản phẩm: ' . $e->getMessage();
        }
    }

    /**
     * Form sửa sản phẩm
     * URL: GET /admin/products/edit?id=123
     */
    public function edit()
    {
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
        $categoryModel = new Category();
        $categories = $categoryModel->all();

        $error = null;

        // Xử lý POST request
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $error = $this->handleUpdateProduct($id, $product);
            if (!$error) {
                return; // Success → redirect đã xử lý
            }
        }

        include __DIR__ . '/../views/products/admin_form.php';
    }

    /**
     * Xử lý cập nhật sản phẩm
     * @param int $id Product ID
     * @param array $product Current product data
     * @return string|null Error message
     */
    private function handleUpdateProduct($id, $product)
    {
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
                return $uploadResult['error'];
            }
            // Xóa ảnh cũ
            delete_image($product['image']);
            $imageName = $uploadResult['filename'];
        }

        // Validate
        if (empty($name) || empty($price)) {
            return 'Vui lòng điền đầy đủ thông tin';
        }

        // Tạo slug mới (nếu name thay đổi)
        if ($name !== $product['name']) {
            $baseSlug = $this->createSlug($name);
            $slug = $this->makeUniqueSlug($baseSlug, $id);
        } else {
            $slug = $product['slug'];
        }

        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        try {
            $pdo->beginTransaction();

            // 1. Update product
            $stmt = $pdo->prepare(
                "UPDATE products
                 SET name = ?, slug = ?, description = ?, price = ?,
                     stock_quantity = ?, image = ?, category_id = ?
                 WHERE id = ?"
            );
            $stmt->execute([$name, $slug, $description, $price, $stock_quantity, $imageName, $category_id, $id]);

            // 2. Update size stocks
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
            return 'Lỗi khi cập nhật: ' . $e->getMessage();
        }
    }

    /**
     * Xóa sản phẩm
     * URL: GET /admin/products/delete?id=123
     */
    public function delete()
    {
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

            // Xóa size stocks
            $productSizeModel = new ProductSize();
            $productSizeModel->deleteSizesByProductId($id);

            // Soft delete product
            $productModel->delete($id);

            $_SESSION['flash_success'] = 'Xóa sản phẩm thành công!';
        }

        header('Location: /admin/products');
        exit;
    }

    // ========================================================================
    // HELPER METHODS
    // ========================================================================

    /**
     * Tạo slug từ string
     * @param string $str
     * @return string
     */
    private function createSlug($str)
    {
        // Chuyển về lowercase
        $str = mb_strtolower($str, 'UTF-8');

        // Bảng chuyển đổi tiếng Việt không dấu
        $vietnameseMap = [
            'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
            'đ' => 'd',
            'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        ];

        // Thay thế ký tự tiếng Việt
        $str = strtr($str, $vietnameseMap);

        // Thay thế ký tự đặc biệt bằng dấu gạch ngang
        $str = preg_replace('/[^a-z0-9]+/', '-', $str);

        // Loại bỏ dấu gạch ngang ở đầu/cuối
        $str = trim($str, '-');

        return $str;
    }

    /**
     * Tạo slug unique (không trùng trong DB)
     * @param string $baseSlug
     * @param int|null $excludeId ID cần exclude (khi update)
     * @return string
     */
    private function makeUniqueSlug($baseSlug, $excludeId = null)
    {
        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            // Check if slug exists
            if ($excludeId) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE slug = ? AND id != ?");
                $stmt->execute([$slug, $excludeId]);
            } else {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE slug = ?");
                $stmt->execute([$slug]);
            }

            $exists = $stmt->fetchColumn();

            if (!$exists) {
                return $slug; // Slug unique
            }

            // Thêm số vào cuối
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
    }
}
```

---

## 📖 Giải thích ProductController

### 1. **Separation of Concerns**

```php
public function create()
{
    // Controller chỉ điều phối
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $error = $this->handleCreateProduct(); // Logic riêng
    }
    include 'view.php';
}

private function handleCreateProduct()
{
    // Tất cả logic xử lý ở đây
}
```

**Tại sao tách riêng?**
- Controller method ngắn gọn, dễ đọc
- Logic phức tạp tách riêng, dễ test
- Tái sử dụng code

### 2. **Transaction với Multiple Operations**

```php
$pdo->beginTransaction();

// Operation 1: Insert product
$stmt->execute([...]);
$productId = $pdo->lastInsertId();

// Operation 2: Insert sizes
$productSizeModel->updateProductSizes($productId, $sizeStocks);

$pdo->commit();
```

**Tại sao cần transaction?**
```
Kịch bản: Tạo product với sizes
1. Insert product → Thành công
2. Insert sizes → Lỗi

Nếu không có transaction:
- Product đã được tạo
- Sizes không có
→ Dữ liệu không nhất quán!

Với transaction:
- Lỗi ở bất kỳ đâu → rollback tất cả
→ Hoặc thành công hoàn toàn, hoặc fail hoàn toàn
```

### 3. **Slug Generation (Vietnamese Support)**

```php
'à' => 'a', 'á' => 'a', 'ả' => 'a', ...
```

**Ví dụ:**
```php
$name = "Áo thun nữ cao cấp";
$slug = $this->createSlug($name);
// Result: "ao-thun-nu-cao-cap"
```

**Flow:**
```
"Áo thun nữ cao cấp"
    ↓ mb_strtolower
"áo thun nữ cao cấp"
    ↓ strtr (Vietnamese map)
"ao thun nu cao cap"
    ↓ preg_replace (special chars → -)
"ao-thun-nu-cao-cap"
```

### 4. **Unique Slug with Counter**

```php
while (true) {
    $exists = $stmt->fetchColumn();
    if (!$exists) return $slug;

    $slug = $baseSlug . '-' . $counter;
    $counter++;
}
```

**Ví dụ:**
```
1. Tạo product: "Áo thun" → slug: "ao-thun"
2. Tạo product: "Áo thun" → slug: "ao-thun-1"
3. Tạo product: "Áo thun" → slug: "ao-thun-2"
```

### 5. **Pagination Logic**

```php
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// SQL LIMIT ? OFFSET ?
```

**Ví dụ:**
```
Page 1: LIMIT 10 OFFSET 0   (items 1-10)
Page 2: LIMIT 10 OFFSET 10  (items 11-20)
Page 3: LIMIT 10 OFFSET 20  (items 21-30)
```

---

# PHẦN 3: AUTHCONTROLLER

## Bước 3.1: Tạo AuthController

### 📄 File: `app/Controllers/AuthController.php`

```php
<?php
/**
 * ============================================================================
 * AUTH CONTROLLER
 * ============================================================================
 * Xử lý đăng nhập, đăng ký, đăng xuất
 */

class AuthController
{
    /**
     * Hiển thị form đăng nhập
     * URL: GET /auth/login
     */
    public function login()
    {
        // Nếu đã login → redirect về trang chủ
        if (is_logged_in()) {
            header('Location: /');
            exit;
        }

        // Xử lý POST request
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $this->handleLogin();
            return;
        }

        // Hiển thị form
        include __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Xử lý đăng nhập
     */
    private function handleLogin()
    {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validate
        if (empty($email) || empty($password)) {
            $_SESSION['flash_error'] = 'Vui lòng nhập đầy đủ thông tin';
            header('Location: /auth/login');
            exit;
        }

        // Query user từ database
        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE email = ? AND is_active = TRUE"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Kiểm tra user tồn tại và password đúng
        if (!$user || !password_verify($password, $user['password'])) {
            $_SESSION['flash_error'] = 'Email hoặc mật khẩu không đúng';
            header('Location: /auth/login');
            exit;
        }

        // Đăng nhập thành công → Lưu vào session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        $_SESSION['flash_success'] = 'Đăng nhập thành công!';

        // Redirect về trang trước đó (nếu có) hoặc trang chủ
        $redirect = $_SESSION['redirect_after_login'] ?? '/';
        unset($_SESSION['redirect_after_login']);

        header('Location: ' . $redirect);
        exit;
    }

    /**
     * Hiển thị form đăng ký
     * URL: GET /auth/register
     */
    public function register()
    {
        // Nếu đã login → redirect
        if (is_logged_in()) {
            header('Location: /');
            exit;
        }

        // Xử lý POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $this->handleRegister();
            return;
        }

        // Hiển thị form
        include __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Xử lý đăng ký
     */
    private function handleRegister()
    {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Validate
        if (empty($name) || empty($email) || empty($password)) {
            $_SESSION['flash_error'] = 'Vui lòng điền đầy đủ thông tin';
            header('Location: /auth/register');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Email không hợp lệ';
            header('Location: /auth/register');
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['flash_error'] = 'Mật khẩu phải có ít nhất 6 ký tự';
            header('Location: /auth/register');
            exit;
        }

        if ($password !== $confirmPassword) {
            $_SESSION['flash_error'] = 'Mật khẩu xác nhận không khớp';
            header('Location: /auth/register');
            exit;
        }

        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        // Kiểm tra email đã tồn tại chưa
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $exists = $stmt->fetchColumn();

        if ($exists) {
            $_SESSION['flash_error'] = 'Email đã được sử dụng';
            header('Location: /auth/register');
            exit;
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password, role)
                 VALUES (?, ?, ?, 'customer')"
            );
            $stmt->execute([$name, $email, $hashedPassword]);

            $_SESSION['flash_success'] = 'Đăng ký thành công! Vui lòng đăng nhập.';
            header('Location: /auth/login');
            exit;

        } catch (PDOException $e) {
            $_SESSION['flash_error'] = 'Có lỗi xảy ra, vui lòng thử lại';
            error_log("Register error: " . $e->getMessage());
            header('Location: /auth/register');
            exit;
        }
    }

    /**
     * Đăng xuất
     * URL: GET /auth/logout
     */
    public function logout()
    {
        start_session();

        // Xóa tất cả session data
        $_SESSION = [];

        // Xóa session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }

        // Destroy session
        session_destroy();

        // Start lại session để lưu flash message
        session_start();
        $_SESSION['flash_success'] = 'Đã đăng xuất thành công';

        header('Location: /');
        exit;
    }
}
```

---

## 📖 Giải thích AuthController

### 1. **password_verify() & password_hash()**

```php
// Khi đăng ký
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
// Input: "admin123"
// Output: "$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi"

// Khi đăng nhập
$isValid = password_verify($password, $hashedPassword);
// password_verify("admin123", "$2y$10$92IXU...") → true
// password_verify("wrongpass", "$2y$10$92IXU...") → false
```

**Tại sao không dùng md5() hay sha1()?**
```php
// ❌ NGUY HIỂM - Dễ bị crack
$hash = md5($password);
$hash = sha1($password);

// ✅ AN TOÀN - Có salt, adaptive cost
$hash = password_hash($password, PASSWORD_DEFAULT);
```

**Password hash có:**
- **Salt**: Mỗi password có salt riêng → cùng password khác hash
- **Cost**: Số vòng lặp hash (tốn CPU) → chống brute-force
- **Algorithm**: Bcrypt (hiện tại), tự động upgrade khi PHP update

### 2. **Session Redirect Pattern**

```php
// User vào trang cần login
public function checkout()
{
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = '/checkout';
        header('Location: /auth/login');
        exit;
    }
}

// Sau khi login → redirect về trang cũ
private function handleLogin()
{
    // ... login success ...
    $redirect = $_SESSION['redirect_after_login'] ?? '/';
    unset($_SESSION['redirect_after_login']);
    header('Location: ' . $redirect);
}
```

**Flow:**
```
1. User vào /checkout (chưa login)
2. Lưu: redirect_after_login = "/checkout"
3. Redirect → /auth/login
4. User login thành công
5. Redirect về /checkout (trang ban đầu)
```

### 3. **Proper Logout**

```php
// Xóa session data
$_SESSION = [];

// Xóa session cookie
setcookie(session_name(), '', time() - 3600, '/');

// Destroy session
session_destroy();
```

**Tại sao cần cả 3 bước?**
- `$_SESSION = []`: Xóa data trong memory
- `setcookie()`: Xóa cookie trên browser
- `session_destroy()`: Xóa file session trên server

Thiếu bước nào → session vẫn còn tồn tại!

---

# PHẦN 4: CARTCONTROLLER

Controller phức tạp nhất! Xử lý giỏ hàng với size.

## Bước 4.1: Tạo CartController

### 📄 File: `app/Controllers/CartController.php`

```php
<?php
/**
 * ============================================================================
 * CART CONTROLLER
 * ============================================================================
 * Xử lý giỏ hàng: Add, Update, Remove, Checkout
 * Cart lưu trong session với format: cart[productId_size] = {product_id, size, quantity}
 */

require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/ProductSize.php';

class CartController
{
    /**
     * Hiển thị giỏ hàng
     * URL: GET /cart
     */
    public function index()
    {
        start_session();

        $sessionCart = $_SESSION['cart'] ?? [];
        $cart = [];
        $invalidItems = [];

        if (!empty($sessionCart)) {
            require __DIR__ . '/../../config/database.php';
            $pdo = Database::getInstance();
            $productSizeModel = new ProductSize();

            foreach ($sessionCart as $cartKey => $item) {
                $productId = $item['product_id'];
                $size = $item['size'] ?? null;

                // Fetch product details
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = TRUE");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();

                if ($product) {
                    // Get size-specific stock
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
                        'quantity' => $item['quantity'],
                        'size' => $size,
                        'stock_quantity' => $stockQuantity
                    ];
                } else {
                    // Product không tồn tại → xóa khỏi cart
                    $invalidItems[] = $cartKey;
                }
            }

            // Xóa invalid items
            if (!empty($invalidItems)) {
                foreach ($invalidItems as $key) {
                    unset($_SESSION['cart'][$key]);
                }
                $_SESSION['flash_error'] = 'Một số sản phẩm không còn tồn tại';
            }
        }

        include __DIR__ . '/../views/cart.php';
    }

    /**
     * Thêm sản phẩm vào giỏ
     * URL: GET /cart/add?id=123&size=M&quantity=1
     */
    public function add()
    {
        start_session();

        $id = $_GET['id'] ?? null;
        $size = $_GET['size'] ?? null;
        $quantity = (int)($_GET['quantity'] ?? 1);

        // Validate
        if (!$id || $quantity <= 0) {
            $_SESSION['flash_error'] = 'Dữ liệu không hợp lệ';
            header('Location: /products');
            exit;
        }

        require __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();

        // Check product exists
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = TRUE");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            $_SESSION['flash_error'] = 'Sản phẩm không tồn tại';
            header('Location: /products');
            exit;
        }

        // Check stock by size
        $productSizeModel = new ProductSize();

        if ($size) {
            $sizeStock = $productSizeModel->getStockBySize($id, $size);
            if ($sizeStock === null || $sizeStock < $quantity) {
                $_SESSION['flash_error'] = "Size {$size} không đủ hàng (còn " . ($sizeStock ?? 0) . ")";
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

        // Create cart key: productId_size
        $cartKey = $id . '_' . $size;

        // Add or update quantity
        if (isset($_SESSION['cart'][$cartKey])) {
            $newQty = $_SESSION['cart'][$cartKey]['quantity'] + $quantity;
            $sizeStock = $productSizeModel->getStockBySize($id, $size);

            if ($newQty > $sizeStock) {
                $_SESSION['flash_error'] = "Không thể thêm quá số lượng tồn kho size {$size}";
                header('Location: /cart');
                exit;
            }

            $_SESSION['cart'][$cartKey]['quantity'] = $newQty;
        } else {
            $_SESSION['cart'][$cartKey] = [
                'product_id' => $id,
                'quantity' => $quantity,
                'size' => $size
            ];
        }

        $_SESSION['cart_count'] = count($_SESSION['cart']);
        $_SESSION['flash_success'] = 'Đã thêm sản phẩm vào giỏ hàng';

        header('Location: /cart');
        exit;
    }

    /**
     * Xóa sản phẩm khỏi giỏ
     * URL: GET /cart/remove?id=123_M
     */
    public function remove()
    {
        start_session();

        $cartKey = $_GET['id'] ?? null;

        if ($cartKey && isset($_SESSION['cart'][$cartKey])) {
            unset($_SESSION['cart'][$cartKey]);
            $_SESSION['flash_success'] = 'Đã xóa sản phẩm khỏi giỏ hàng';
        }

        header('Location: /cart');
        exit;
    }

    /**
     * Cập nhật số lượng (AJAX)
     * URL: POST /cart/update
     */
    public function updateQuantity()
    {
        start_session();
        header('Content-Type: application/json');

        try {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $cartKey = $_POST['id'] ?? null;
                $quantity = (int)($_POST['quantity'] ?? 1);

                if ($cartKey && isset($_SESSION['cart'][$cartKey]) && $quantity > 0) {
                    require_once __DIR__ . '/../../config/database.php';
                    $pdo = Database::getInstance();

                    $item = $_SESSION['cart'][$cartKey];
                    $productId = $item['product_id'];
                    $size = $item['size'] ?? null;

                    // Get product price
                    $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
                    $stmt->execute([$productId]);
                    $product = $stmt->fetch();

                    if ($product) {
                        // Check stock by size
                        $productSizeModel = new ProductSize();

                        if ($size) {
                            $sizeStock = $productSizeModel->getStockBySize($productId, $size);
                            if ($quantity > $sizeStock) {
                                echo json_encode([
                                    'success' => false,
                                    'error' => "Size {$size} không đủ hàng (còn {$sizeStock})"
                                ]);
                                exit;
                            }
                        }

                        // Update quantity
                        $_SESSION['cart'][$cartKey]['quantity'] = $quantity;

                        // Calculate subtotal
                        $subtotal = $product['price'] * $quantity;

                        // Calculate total
                        $total = 0;
                        foreach ($_SESSION['cart'] as $key => $cartItem) {
                            $pid = $cartItem['product_id'];
                            $qty = $cartItem['quantity'];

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

    /**
     * Checkout - Tạo đơn hàng
     * URL: POST /cart/checkout
     */
    public function checkout()
    {
        start_session();

        if (empty($_SESSION['cart'])) {
            $_SESSION['flash_error'] = 'Giỏ hàng trống';
            header('Location: /cart');
            exit;
        }

        // Yêu cầu đăng nhập
        if (!is_logged_in()) {
            $_SESSION['redirect_after_login'] = '/cart';
            header('Location: /auth/login');
            exit;
        }

        // GET → Hiển thị form
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            include __DIR__ . '/../views/checkout_form.php';
            return;
        }

        // POST → Xử lý checkout
        if (!csrf_verify()) {
            $_SESSION['flash_error'] = 'Invalid CSRF token';
            header('Location: /cart');
            exit;
        }

        // Lấy thông tin từ form
        $customerName = trim($_POST['customer_name'] ?? '');
        $customerEmail = trim($_POST['customer_email'] ?? '');
        $customerPhone = trim($_POST['customer_phone'] ?? '');
        $customerAddress = trim($_POST['customer_address'] ?? '');
        $customerNote = trim($_POST['customer_note'] ?? '');

        // Validate
        if (empty($customerName) || empty($customerPhone) || empty($customerAddress)) {
            $_SESSION['flash_error'] = 'Vui lòng điền đầy đủ thông tin';
            header('Location: /cart');
            exit;
        }

        require_once __DIR__ . '/../../config/database.php';
        $pdo = Database::getInstance();
        $productSizeModel = new ProductSize();

        try {
            $pdo->beginTransaction();

            // Validate stock trước khi tạo order
            foreach ($_SESSION['cart'] as $cartKey => $item) {
                $productId = $item['product_id'];
                $size = $item['size'];
                $quantity = $item['quantity'];

                $sizeStock = $productSizeModel->getStockBySize($productId, $size);
                if ($quantity > $sizeStock) {
                    $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
                    $stmt->execute([$productId]);
                    $product = $stmt->fetch();

                    throw new Exception("Sản phẩm '{$product['name']}' size {$size} không đủ hàng");
                }
            }

            // Tạo order code
            $orderCode = 'ORD' . date('YmdHis') . rand(100, 999);

            // Calculate total
            $subtotal = 0;
            foreach ($_SESSION['cart'] as $item) {
                $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
                $stmt->execute([$item['product_id']]);
                $price = $stmt->fetchColumn();
                $subtotal += $price * $item['quantity'];
            }

            $user = current_user();

            // Insert order
            $stmt = $pdo->prepare(
                "INSERT INTO orders (order_code, user_id, customer_name, customer_email,
                                     customer_phone, customer_address, customer_note,
                                     subtotal, total_amount, payment_method, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'cod', 'pending')
                 RETURNING id"
            );
            $stmt->execute([
                $orderCode,
                $user['id'],
                $customerName,
                $customerEmail,
                $customerPhone,
                $customerAddress,
                $customerNote,
                $subtotal,
                $subtotal
            ]);

            $result = $stmt->fetch();
            $orderId = $result['id'];

            // Insert order items
            foreach ($_SESSION['cart'] as $item) {
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                $stmt->execute([$item['product_id']]);
                $product = $stmt->fetch();

                $stmt = $pdo->prepare(
                    "INSERT INTO order_items (order_id, product_id, product_name,
                                              product_price, size, quantity, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $orderId,
                    $product['id'],
                    $product['name'],
                    $product['price'],
                    $item['size'],
                    $item['quantity'],
                    $product['price'] * $item['quantity']
                ]);
            }

            $pdo->commit();

            // Clear cart
            $_SESSION['cart'] = [];
            $_SESSION['cart_count'] = 0;

            $_SESSION['flash_success'] = 'Đặt hàng thành công! Mã đơn hàng: ' . $orderCode;
            header('Location: /checkout/success?order_code=' . $orderCode);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Lỗi: ' . $e->getMessage();
            header('Location: /cart');
            exit;
        }
    }

    /**
     * Trang đặt hàng thành công
     * URL: GET /checkout/success?order_code=ORD123
     */
    public function checkoutSuccess()
    {
        $orderCode = $_GET['order_code'] ?? null;
        include __DIR__ . '/../views/checkout_success.php';
    }
}
```

---

## 📖 Giải thích CartController

### 1. **Cart Key Format**

```php
$cartKey = $productId . '_' . $size;
// Product 123, Size M → "123_M"
// Product 123, Size L → "123_L"
```

**Tại sao không dùng chỉ productId?**
```php
// ❌ Nếu dùng productId làm key
$_SESSION['cart'][123] = ['quantity' => 2, 'size' => 'M'];
// User thêm size L → Ghi đè size M!

// ✅ Dùng productId_size
$_SESSION['cart']['123_M'] = ['quantity' => 2, 'size' => 'M'];
$_SESSION['cart']['123_L'] = ['quantity' => 1, 'size' => 'L'];
// Hai size riêng biệt!
```

### 2. **AJAX Update Pattern**

```php
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'total' => $total,
    'subtotal' => $subtotal
]);
```

**Frontend JavaScript sẽ call:**
```javascript
fetch('/cart/update', {
    method: 'POST',
    body: formData
})
.then(res => res.json())
.then(data => {
    if (data.success) {
        updateUI(data.total, data.subtotal);
    }
});
```

### 3. **Order Code Generation**

```php
$orderCode = 'ORD' . date('YmdHis') . rand(100, 999);
// ORD20251206143025784
```

**Format:**
- `ORD`: Prefix
- `20251206143025`: YmdHis (Year Month Day Hour Minute Second)
- `784`: Random 3 digits

**Tại sao cần random?**
- Nếu 2 orders cùng 1 giây → code trùng
- Random → unique

---

# PHẦN 5: ADMINCONTROLLER

## Bước 5.1: Tạo AdminController

### 📄 File: `app/Controllers/AdminController.php`

```php
<?php
/**
 * ============================================================================
 * ADMIN CONTROLLER
 * ============================================================================
 * Quản lý đơn hàng: Xem danh sách, chi tiết, cập nhật trạng thái
 */

class AdminController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../config/database.php';
        $this->pdo = Database::getInstance();
    }

    /**
     * Danh sách đơn hàng
     * URL: GET /admin/orders
     */
    public function orders()
    {
        require_admin();

        // Filters
        $status = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';

        // Build query
        $where = [];
        $params = [];

        if ($status) {
            $where[] = "status = ?";
            $params[] = $status;
        }

        if ($search) {
            $where[] = "(order_code ILIKE ? OR customer_name ILIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Get orders
        $sql = "SELECT * FROM orders $whereClause ORDER BY created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        include __DIR__ . '/../views/admin/orders.php';
    }

    /**
     * Chi tiết đơn hàng
     * URL: GET /admin/orders/detail?id=123
     */
    public function orderDetail()
    {
        require_admin();

        $orderId = $_GET['id'] ?? null;
        if (!$orderId) {
            die('Missing order ID');
        }

        // Get order
        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            die('Order not found');
        }

        // Get order items
        $stmt = $this->pdo->prepare(
            "SELECT * FROM order_items WHERE order_id = ? ORDER BY id"
        );
        $stmt->execute([$orderId]);
        $orderItems = $stmt->fetchAll();

        include __DIR__ . '/../views/admin/order_detail.php';
    }

    /**
     * Cập nhật trạng thái đơn hàng
     * URL: POST /admin/orders/update-status
     */
    public function updateOrderStatus()
    {
        require_admin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
            $orderId = $_POST['order_id'] ?? null;
            $newStatus = $_POST['status'] ?? null;

            if ($orderId && $newStatus) {
                try {
                    $this->pdo->beginTransaction();

                    // Get current status
                    $stmt = $this->pdo->prepare("SELECT status FROM orders WHERE id = ?");
                    $stmt->execute([$orderId]);
                    $order = $stmt->fetch();
                    $currentStatus = $order['status'];

                    // Ngăn cập nhật nếu đã hoàn thành/hủy
                    if (in_array($currentStatus, ['completed', 'cancelled'])) {
                        $_SESSION['flash_error'] = 'Không thể cập nhật đơn hàng đã hoàn thành/hủy';
                        $this->pdo->rollBack();
                        header('Location: /admin/orders');
                        exit;
                    }

                    // Update status
                    $updateFields = ['status = ?'];
                    $updateParams = [$newStatus];

                    if ($newStatus === 'confirmed' && $currentStatus !== 'confirmed') {
                        $updateFields[] = 'confirmed_at = CURRENT_TIMESTAMP';
                    }

                    $sql = "UPDATE orders SET " . implode(', ', $updateFields) . " WHERE id = ?";
                    $updateParams[] = $orderId;
                    $stmt = $this->pdo->prepare($sql);
                    $stmt->execute($updateParams);

                    // Trừ kho khi xác nhận
                    if ($newStatus === 'confirmed' && $currentStatus !== 'confirmed') {
                        $this->deductStockOnConfirm($orderId);
                    }

                    $this->pdo->commit();
                    $_SESSION['flash_success'] = 'Cập nhật trạng thái thành công';

                } catch (Exception $e) {
                    $this->pdo->rollBack();
                    $_SESSION['flash_error'] = 'Lỗi: ' . $e->getMessage();
                }
            }
        }

        header('Location: /admin/orders');
        exit;
    }

    /**
     * Trừ kho khi xác nhận đơn
     * @param int $orderId
     * @throws Exception
     */
    private function deductStockOnConfirm($orderId)
    {
        // Get order items với size
        $stmt = $this->pdo->prepare(
            "SELECT product_id, product_name, size, quantity
             FROM order_items
             WHERE order_id = ?"
        );
        $stmt->execute([$orderId]);
        $orderItems = $stmt->fetchAll();

        require_once __DIR__ . '/../Models/ProductSize.php';
        $productSizeModel = new ProductSize();

        // Trừ stock theo size
        foreach ($orderItems as $item) {
            if (!empty($item['size'])) {
                // Trừ theo size
                try {
                    $productSizeModel->deductStock(
                        $item['product_id'],
                        $item['size'],
                        $item['quantity']
                    );
                } catch (Exception $e) {
                    throw new Exception('Sản phẩm "' . $item['product_name'] . '" ' . $e->getMessage());
                }

                // Cập nhật tổng stock
                $totalStock = $productSizeModel->getTotalStock($item['product_id']);
                $stmt = $this->pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
                $stmt->execute([$totalStock, $item['product_id']]);

            } else {
                // Fallback: Trừ stock tổng (backward compatibility)
                $stmt = $this->pdo->prepare(
                    "UPDATE products
                     SET stock_quantity = stock_quantity - ?
                     WHERE id = ? AND stock_quantity >= ?"
                );
                $stmt->execute([$item['quantity'], $item['product_id'], $item['quantity']]);

                if ($stmt->rowCount() === 0) {
                    $stmtProduct = $this->pdo->prepare("SELECT name, stock_quantity FROM products WHERE id = ?");
                    $stmtProduct->execute([$item['product_id']]);
                    $product = $stmtProduct->fetch();
                    throw new Exception('Sản phẩm "' . $product['name'] . '" không đủ hàng (còn ' . $product['stock_quantity'] . ')');
                }
            }
        }
    }
}
```

---

## ✅ HOÀN THÀNH PHẦN 3

Bạn đã có đầy đủ 5 Controllers!

### 📂 Cấu trúc hiện tại:

```
fashion-shop/
├── app/
│   ├── Controllers/
│   │   ├── HomeController.php ✅
│   │   ├── ProductController.php ✅
│   │   ├── AuthController.php ✅
│   │   ├── CartController.php ✅
│   │   └── AdminController.php ✅
│   ├── Models/
│   │   ├── Category.php ✅
│   │   ├── Product.php ✅
│   │   └── ProductSize.php ✅
│   └── helpers.php ✅
└── config/
    └── database.php ✅
```

---

## 🎓 TÓM TẮT PHẦN 3

### Controllers đã tạo:

1. **HomeController** - Trang chủ, about, contact
2. **ProductController** - CRUD sản phẩm với size, slug Vietnamese
3. **AuthController** - Login, register, logout với password hashing
4. **CartController** - Cart với size, AJAX update, checkout
5. **AdminController** - Quản lý orders, trừ kho theo size

### Concepts đã học:

1. **MVC Pattern** - Controller điều phối Model & View
2. **Password Hashing** - password_hash() & password_verify()
3. **Session Redirect** - Redirect về trang cũ sau login
4. **Cart Management** - Session-based với cart key = productId_size
5. **AJAX Responses** - JSON API cho update cart
6. **Transaction Safety** - Rollback khi lỗi
7. **Stock Deduction** - Trừ kho theo size cụ thể
8. **Order Flow** - pending → confirmed (trừ kho) → completed

---

**⏭️ Tiếp theo: CLONE_04_VIEWS.md & CLONE_05_ROUTING.md**

File tiếp theo sẽ hướng dẫn:
- Tạo Views (Layout, Home, Products, Cart, Admin)
- Tạo Routing (public/index.php)

Bạn đã có nền tảng vững chắc! 🎉