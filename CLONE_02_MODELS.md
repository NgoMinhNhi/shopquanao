# 📦 CLONE PROJECT - PHẦN 2: MODELS

> **File trước:** [CLONE_01_SETUP.md](CLONE_PROJECT_STEP_BY_STEP.md) - Setup, Config, Helpers
> **File này:** Tạo 3 Models (Category, Product, ProductSize)
> **File sau:** CLONE_03_CONTROLLERS.md - Tạo Controllers

---

## 🎯 Mục tiêu phần này

Tạo 3 Models để tương tác với database:
1. **Category Model** - Quản lý danh mục sản phẩm
2. **Product Model** - Quản lý sản phẩm
3. **ProductSize Model** - Quản lý tồn kho theo size

---

## 📚 Model là gì?

**Model** trong MVC Pattern:
- Chịu trách nhiệm tương tác với **database**
- Thực hiện các thao tác **CRUD** (Create, Read, Update, Delete)
- **Không** chứa logic hiển thị (UI)
- **Không** xử lý request/response (Controller làm)

**Ví dụ:**
```
Controller                Model                  Database
    |                       |                       |
    | find(123)             |                       |
    |---------------------->| SELECT * FROM users   |
    |                       |---------------------->|
    |                       |      User data        |
    |      User object      |<----------------------|
    |<----------------------|                       |
```

---

# PHẦN 1: CATEGORY MODEL

## Bước 1.1: Tạo file Category Model

### 📄 File: `app/Models/Category.php`

```php
<?php
/**
 * ============================================================================
 * CATEGORY MODEL
 * ============================================================================
 * Quản lý danh mục sản phẩm (categories table)
 *
 * Cấu trúc bảng categories:
 * - id (SERIAL PRIMARY KEY)
 * - name (VARCHAR) - Tên danh mục
 * - slug (VARCHAR UNIQUE) - URL-friendly name
 * - description (TEXT) - Mô tả
 * - is_active (BOOLEAN) - Đang hoạt động?
 * - created_at, updated_at (TIMESTAMP)
 */

// Load database connection
require_once __DIR__ . '/../../config/database.php';

class Category
{
    /**
     * PDO instance để query database
     */
    private $pdo;

    /**
     * Constructor - Khởi tạo kết nối database
     */
    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Lấy tất cả danh mục
     *
     * @return array Mảng các categories
     */
    public function all()
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM categories
             WHERE is_active = TRUE
             ORDER BY name ASC"
        );

        return $stmt->fetchAll();
    }

    /**
     * Tìm category theo ID
     *
     * @param int $id Category ID
     * @return array|false Category data hoặc false nếu không tìm thấy
     */
    public function find($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM categories WHERE id = ?"
        );

        $stmt->execute([$id]);

        return $stmt->fetch();
    }

    /**
     * Tìm category theo slug
     *
     * @param string $slug Category slug
     * @return array|false
     */
    public function findBySlug($slug)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM categories WHERE slug = ?"
        );

        $stmt->execute([$slug]);

        return $stmt->fetch();
    }

    /**
     * Tạo category mới
     *
     * @param array $data ['name', 'slug', 'description']
     * @return int ID của category vừa tạo
     */
    public function create($data)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO categories (name, slug, description, is_active)
             VALUES (?, ?, ?, TRUE)
             RETURNING id"
        );

        $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'] ?? null
        ]);

        // RETURNING id = PostgreSQL trả về ID vừa tạo
        $result = $stmt->fetch();
        return $result['id'];
    }

    /**
     * Cập nhật category
     *
     * @param int $id Category ID
     * @param array $data Dữ liệu cần update
     * @return bool Thành công hay không
     */
    public function update($id, $data)
    {
        $stmt = $this->pdo->prepare(
            "UPDATE categories
             SET name = ?,
                 slug = ?,
                 description = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );

        return $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'] ?? null,
            $id
        ]);
    }

    /**
     * Xóa category (soft delete)
     *
     * @param int $id Category ID
     * @return bool
     */
    public function delete($id)
    {
        // Soft delete: Set is_active = FALSE thay vì DELETE
        $stmt = $this->pdo->prepare(
            "UPDATE categories SET is_active = FALSE WHERE id = ?"
        );

        return $stmt->execute([$id]);
    }

    /**
     * Đếm số sản phẩm trong category
     *
     * @param int $categoryId
     * @return int Số lượng sản phẩm
     */
    public function countProducts($categoryId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM products
             WHERE category_id = ? AND is_active = TRUE"
        );

        $stmt->execute([$categoryId]);

        return (int) $stmt->fetchColumn();
    }
}
```

---

## 📖 Giải thích chi tiết Category Model

### 1. **Constructor Pattern**

```php
private $pdo;

public function __construct()
{
    $this->pdo = Database::getInstance();
}
```

**Tại sao dùng constructor?**
- Khi tạo object Category, tự động kết nối database
- `$this->pdo` = instance variable, dùng trong tất cả methods
- Ví dụ sử dụng:
```php
$categoryModel = new Category(); // Constructor tự chạy
$categories = $categoryModel->all(); // Dùng $this->pdo
```

### 2. **Prepared Statements**

```php
$stmt = $this->pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$id]);
```

**Tại sao không dùng string concatenation?**
```php
// ❌ NGUY HIỂM - Dễ bị SQL Injection
$stmt = $this->pdo->query("SELECT * FROM categories WHERE id = $id");

// Nếu $id = "1 OR 1=1" → Lấy tất cả categories
// Nếu $id = "1; DROP TABLE categories" → Xóa bảng!

// ✅ AN TOÀN - Prepared Statement
$stmt = $this->pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$id]);
// PDO tự động escape, $id luôn được coi là giá trị, không phải SQL code
```

### 3. **Soft Delete vs Hard Delete**

```php
// Soft delete
public function delete($id)
{
    $stmt = $this->pdo->prepare(
        "UPDATE categories SET is_active = FALSE WHERE id = ?"
    );
    return $stmt->execute([$id]);
}

// Hard delete (không dùng)
public function hardDelete($id)
{
    $stmt = $this->pdo->prepare("DELETE FROM categories WHERE id = ?");
    return $stmt->execute([$id]);
}
```

**Ưu điểm Soft Delete:**
- Dữ liệu vẫn còn, có thể khôi phục
- Báo cáo, thống kê vẫn chính xác
- Tránh lỗi foreign key constraint

**Khi nào dùng Hard Delete:**
- Dữ liệu vi phạm GDPR (phải xóa hoàn toàn)
- Test/development environment

### 4. **RETURNING Clause (PostgreSQL)**

```php
"INSERT INTO categories (...) VALUES (...) RETURNING id"
```

**Tại sao cần RETURNING?**
```php
// Cách cũ (2 queries):
$pdo->exec("INSERT INTO categories ...");
$id = $pdo->lastInsertId(); // Query thứ 2

// Cách mới (1 query):
$stmt->execute([...]);
$result = $stmt->fetch();
$id = $result['id']; // PostgreSQL trả luôn trong 1 query
```

---

# PHẦN 2: PRODUCT MODEL

## Bước 2.1: Tạo file Product Model

### 📄 File: `app/Models/Product.php`

```php
<?php
/**
 * ============================================================================
 * PRODUCT MODEL
 * ============================================================================
 * Quản lý sản phẩm (products table)
 */

require_once __DIR__ . '/../../config/database.php';

class Product
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Lấy tất cả sản phẩm
     *
     * @return array
     */
    public function all()
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM products
             WHERE is_active = TRUE
             ORDER BY created_at DESC"
        );

        return $stmt->fetchAll();
    }

    /**
     * Tìm sản phẩm theo ID
     *
     * @param int $id
     * @return array|false
     */
    public function find($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM products WHERE id = ?"
        );

        $stmt->execute([$id]);

        return $stmt->fetch();
    }

    /**
     * Lấy N sản phẩm mới nhất
     *
     * @param int $limit Số lượng sản phẩm
     * @return array
     */
    public function latest($limit = 8)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM products
             WHERE is_active = TRUE
             ORDER BY created_at DESC
             LIMIT ?"
        );

        // bindValue với PDO::PARAM_INT để LIMIT nhận integer
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Tìm kiếm và lọc sản phẩm
     *
     * @param array $params Mảng tham số:
     *   - search: Tìm theo tên/mô tả
     *   - category_id: Lọc theo danh mục
     *   - min_price: Giá tối thiểu
     *   - max_price: Giá tối đa
     *   - sort: Sắp xếp (newest, oldest, price_asc, price_desc)
     * @return array
     */
    public function search($params = [])
    {
        // Build SQL động
        $sql = "SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.is_active = TRUE";

        $bindings = []; // Mảng chứa giá trị bind

        // Tìm kiếm theo tên/mô tả
        if (!empty($params['search'])) {
            $sql .= " AND (p.name ILIKE ? OR p.description ILIKE ?)";
            $searchTerm = '%' . $params['search'] . '%';
            $bindings[] = $searchTerm;
            $bindings[] = $searchTerm;
        }

        // Lọc theo category
        if (!empty($params['category_id'])) {
            $sql .= " AND p.category_id = ?";
            $bindings[] = $params['category_id'];
        }

        // Lọc theo giá min
        if (!empty($params['min_price']) && is_numeric($params['min_price'])) {
            $sql .= " AND p.price >= ?";
            $bindings[] = $params['min_price'];
        }

        // Lọc theo giá max
        if (!empty($params['max_price']) && is_numeric($params['max_price'])) {
            $sql .= " AND p.price <= ?";
            $bindings[] = $params['max_price'];
        }

        // Sắp xếp
        $sort = $params['sort'] ?? 'newest';
        switch ($sort) {
            case 'oldest':
                $sql .= " ORDER BY p.created_at ASC";
                break;
            case 'price_asc':
                $sql .= " ORDER BY p.price ASC";
                break;
            case 'price_desc':
                $sql .= " ORDER BY p.price DESC";
                break;
            case 'newest':
            default:
                $sql .= " ORDER BY p.created_at DESC";
                break;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);

        return $stmt->fetchAll();
    }

    /**
     * Tạo sản phẩm mới
     *
     * @param array $data
     * @return int Product ID
     */
    public function create($data)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO products (name, slug, description, price, stock_quantity, image, category_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             RETURNING id"
        );

        $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'] ?? null,
            $data['price'],
            $data['stock_quantity'] ?? 0,
            $data['image'] ?? null,
            $data['category_id'] ?? null
        ]);

        $result = $stmt->fetch();
        return $result['id'];
    }

    /**
     * Cập nhật sản phẩm
     *
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data)
    {
        $stmt = $this->pdo->prepare(
            "UPDATE products
             SET name = ?,
                 slug = ?,
                 description = ?,
                 price = ?,
                 stock_quantity = ?,
                 image = ?,
                 category_id = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );

        return $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'] ?? null,
            $data['price'],
            $data['stock_quantity'] ?? 0,
            $data['image'] ?? null,
            $data['category_id'] ?? null,
            $id
        ]);
    }

    /**
     * Xóa sản phẩm (soft delete)
     *
     * @param int $id
     * @return bool
     */
    public function delete($id)
    {
        $stmt = $this->pdo->prepare(
            "UPDATE products SET is_active = FALSE WHERE id = ?"
        );

        return $stmt->execute([$id]);
    }
}
```

---

## 📖 Giải thích chi tiết Product Model

### 1. **Dynamic SQL Building**

```php
public function search($params = [])
{
    $sql = "SELECT * FROM products WHERE is_active = TRUE";
    $bindings = [];

    if (!empty($params['search'])) {
        $sql .= " AND name ILIKE ?";
        $bindings[] = '%' . $params['search'] . '%';
    }

    if (!empty($params['category_id'])) {
        $sql .= " AND category_id = ?";
        $bindings[] = $params['category_id'];
    }

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($bindings);
}
```

**Ví dụ kịch bản:**

**Case 1:** User tìm "áo thun"
```sql
SELECT * FROM products WHERE is_active = TRUE AND name ILIKE '%áo thun%'
-- Bindings: ['%áo thun%']
```

**Case 2:** User lọc category=1, price>100000
```sql
SELECT * FROM products
WHERE is_active = TRUE
  AND category_id = ?
  AND price >= ?
-- Bindings: [1, 100000]
```

### 2. **ILIKE vs LIKE (PostgreSQL)**

```php
// LIKE = Case-sensitive
name LIKE '%Áo%' → Tìm: "Áo thun", không tìm: "áo thun"

// ILIKE = Case-insensitive (PostgreSQL only)
name ILIKE '%áo%' → Tìm: "Áo thun", "áo thun", "ÁO THUN"
```

MySQL không có ILIKE, dùng:
```sql
name LIKE '%áo%' COLLATE utf8mb4_unicode_ci
```

### 3. **bindValue vs execute([...])**

```php
// Cách 1: execute với array
$stmt = $this->pdo->prepare("SELECT * FROM products LIMIT ?");
$stmt->execute([10]); // ❌ Lỗi: "10" là string, LIMIT cần integer

// Cách 2: bindValue với type
$stmt->bindValue(1, 10, PDO::PARAM_INT); // ✅ Ép kiểu integer
$stmt->execute();
```

**Khi nào dùng bindValue?**
- LIMIT, OFFSET cần integer
- Boolean columns cần PDO::PARAM_BOOL
- Còn lại dùng execute([...]) cho gọn

---

# PHẦN 3: PRODUCTSIZE MODEL

## Bước 3.1: Tạo file ProductSize Model

Đây là Model phức tạp nhất vì quản lý tồn kho theo size!

### 📄 File: `app/Models/ProductSize.php`

```php
<?php
/**
 * ============================================================================
 * PRODUCTSIZE MODEL
 * ============================================================================
 * Quản lý tồn kho theo size (product_sizes table)
 *
 * Bảng product_sizes:
 * - id (SERIAL PRIMARY KEY)
 * - product_id (INTEGER FK → products)
 * - size (VARCHAR) - S, M, L, XL, XXL
 * - stock_quantity (INTEGER) - Số lượng tồn kho của size này
 * - created_at, updated_at (TIMESTAMP)
 * - UNIQUE(product_id, size) - 1 product chỉ có 1 record mỗi size
 */

require_once __DIR__ . '/../../config/database.php';

class ProductSize
{
    private $pdo;

    /**
     * Danh sách sizes hợp lệ
     */
    const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Lấy tất cả sizes của 1 sản phẩm
     *
     * @param int $productId
     * @return array Mảng sizes được sắp xếp S → XXL
     */
    public function getSizesByProductId($productId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, size, stock_quantity, created_at, updated_at
             FROM product_sizes
             WHERE product_id = ?
             ORDER BY CASE size
                 WHEN 'S' THEN 1
                 WHEN 'M' THEN 2
                 WHEN 'L' THEN 3
                 WHEN 'XL' THEN 4
                 WHEN 'XXL' THEN 5
                 ELSE 6
             END"
        );

        $stmt->execute([$productId]);

        return $stmt->fetchAll();
    }

    /**
     * Lấy stock của 1 size cụ thể
     *
     * @param int $productId
     * @param string $size (S, M, L, XL, XXL)
     * @return int|null Stock quantity, hoặc null nếu không tồn tại
     */
    public function getStockBySize($productId, $size)
    {
        $stmt = $this->pdo->prepare(
            "SELECT stock_quantity
             FROM product_sizes
             WHERE product_id = ? AND size = ?"
        );

        $stmt->execute([$productId, $size]);

        $result = $stmt->fetch();

        return $result ? (int)$result['stock_quantity'] : null;
    }

    /**
     * Insert hoặc Update stock cho 1 size
     * (Upsert = Update nếu tồn tại, Insert nếu chưa có)
     *
     * @param int $productId
     * @param string $size
     * @param int $stockQuantity
     * @return bool
     */
    public function upsertSizeStock($productId, $size, $stockQuantity)
    {
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO product_sizes (product_id, size, stock_quantity)
                 VALUES (?, ?, ?)
                 ON CONFLICT (product_id, size)
                 DO UPDATE SET
                     stock_quantity = EXCLUDED.stock_quantity,
                     updated_at = CURRENT_TIMESTAMP"
            );

            return $stmt->execute([$productId, $size, $stockQuantity]);
        } catch (PDOException $e) {
            error_log("ProductSize upsert error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cập nhật stock cho TẤT CẢ sizes của 1 product
     *
     * @param int $productId
     * @param array $sizeStocks ['S' => 10, 'M' => 20, 'L' => 15, ...]
     * @return bool
     */
    public function updateProductSizes($productId, $sizeStocks)
    {
        try {
            // KHÔNG tự tạo transaction - sử dụng transaction từ parent
            // (Vì method này được gọi từ ProductController đã có transaction)

            foreach (self::SIZES as $size) {
                $stock = isset($sizeStocks[$size]) ? (int)$sizeStocks[$size] : 0;
                $this->upsertSizeStock($productId, $size, $stock);
            }

            return true;
        } catch (Exception $e) {
            error_log("ProductSize update error: " . $e->getMessage());
            throw $e; // Re-throw để parent xử lý rollback
        }
    }

    /**
     * Xóa tất cả sizes của 1 product
     *
     * @param int $productId
     * @return bool
     */
    public function deleteSizesByProductId($productId)
    {
        try {
            $stmt = $this->pdo->prepare(
                "DELETE FROM product_sizes WHERE product_id = ?"
            );

            return $stmt->execute([$productId]);
        } catch (PDOException $e) {
            error_log("ProductSize delete error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Tính tổng stock của tất cả sizes
     *
     * @param int $productId
     * @return int Tổng số lượng
     */
    public function getTotalStock($productId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(stock_quantity), 0) as total
             FROM product_sizes
             WHERE product_id = ?"
        );

        $stmt->execute([$productId]);

        $result = $stmt->fetch();

        return (int)$result['total'];
    }

    /**
     * Kiểm tra tất cả sizes có hết hàng không
     *
     * @param int $productId
     * @return bool True nếu tất cả sizes đều hết hàng
     */
    public function isAllSizesOutOfStock($productId)
    {
        return $this->getTotalStock($productId) === 0;
    }

    /**
     * Trừ stock khi xác nhận đơn hàng
     *
     * @param int $productId
     * @param string $size
     * @param int $quantity Số lượng cần trừ
     * @return bool
     * @throws Exception Nếu không đủ hàng
     */
    public function deductStock($productId, $size, $quantity)
    {
        try {
            // Update stock với điều kiện: stock_quantity >= quantity
            $stmt = $this->pdo->prepare(
                "UPDATE product_sizes
                 SET stock_quantity = stock_quantity - ?,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE product_id = ?
                   AND size = ?
                   AND stock_quantity >= ?"
            );

            $stmt->execute([$quantity, $productId, $size, $quantity]);

            // Nếu rowCount = 0 → Không update được → Không đủ hàng
            if ($stmt->rowCount() === 0) {
                $currentStock = $this->getStockBySize($productId, $size);
                throw new Exception(
                    "Không đủ hàng size {$size} (còn {$currentStock} sản phẩm)"
                );
            }

            return true;
        } catch (PDOException $e) {
            error_log("ProductSize deduct error: " . $e->getMessage());
            throw new Exception("Lỗi khi trừ kho: " . $e->getMessage());
        }
    }

    /**
     * Lấy danh sách sizes còn hàng
     *
     * @param int $productId
     * @return array [['size' => 'M', 'stock_quantity' => 20], ...]
     */
    public function getAvailableSizes($productId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT size, stock_quantity
             FROM product_sizes
             WHERE product_id = ? AND stock_quantity > 0
             ORDER BY CASE size
                 WHEN 'S' THEN 1
                 WHEN 'M' THEN 2
                 WHEN 'L' THEN 3
                 WHEN 'XL' THEN 4
                 WHEN 'XXL' THEN 5
                 ELSE 6
             END"
        );

        $stmt->execute([$productId]);

        return $stmt->fetchAll();
    }

    /**
     * Lấy sizes dạng associative array
     *
     * @param int $productId
     * @return array ['S' => 10, 'M' => 20, 'L' => 0, ...]
     */
    public function getSizesAsArray($productId)
    {
        $sizes = $this->getSizesByProductId($productId);
        $result = [];

        foreach ($sizes as $sizeData) {
            $result[$sizeData['size']] = (int)$sizeData['stock_quantity'];
        }

        // Đảm bảo tất cả sizes đều có trong array (default = 0)
        foreach (self::SIZES as $size) {
            if (!isset($result[$size])) {
                $result[$size] = 0;
            }
        }

        return $result;
    }
}
```

---

## 📖 Giải thích chi tiết ProductSize Model

### 1. **Class Constants**

```php
const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

// Sử dụng:
foreach (ProductSize::SIZES as $size) {
    // ...
}

// Hoặc trong class:
foreach (self::SIZES as $size) {
    // ...
}
```

**Tại sao dùng constant?**
- Tránh hardcode nhiều nơi
- Dễ maintain: Thêm size XXL chỉ sửa 1 chỗ
- Convention: Constant viết HOA

### 2. **UPSERT (Insert + Update)**

```php
INSERT INTO product_sizes (product_id, size, stock_quantity)
VALUES (?, ?, ?)
ON CONFLICT (product_id, size)
DO UPDATE SET stock_quantity = EXCLUDED.stock_quantity
```

**Flow:**
```
1. Try INSERT (product_id=1, size='M', stock=20)
2. Nếu (1, 'M') đã tồn tại → CONFLICT
3. Thực hiện UPDATE thay vì lỗi
4. EXCLUDED.stock_quantity = giá trị mới (20)
```

**Tại sao không dùng 2 queries riêng?**
```php
// ❌ Cách cũ: 2 queries
$existing = $this->getStockBySize($productId, $size);
if ($existing) {
    $this->update(...);
} else {
    $this->insert(...);
}

// ✅ Cách mới: 1 query
$this->upsertSizeStock($productId, $size, $stock);
```

### 3. **COALESCE Function**

```php
SELECT COALESCE(SUM(stock_quantity), 0) as total
FROM product_sizes
WHERE product_id = ?
```

**COALESCE làm gì?**
```sql
-- Nếu không có record nào → SUM = NULL
SELECT SUM(stock_quantity) FROM product_sizes WHERE product_id = 999;
-- Result: NULL

-- COALESCE(NULL, 0) = 0
SELECT COALESCE(SUM(stock_quantity), 0) FROM product_sizes WHERE product_id = 999;
-- Result: 0
```

### 4. **rowCount() để kiểm tra UPDATE thành công**

```php
$stmt->execute([$quantity, $productId, $size, $quantity]);

if ($stmt->rowCount() === 0) {
    throw new Exception("Không đủ hàng");
}
```

**Kịch bản:**
```sql
-- Product 1, Size M, Stock = 5
-- User mua 10 cái

UPDATE product_sizes
SET stock_quantity = stock_quantity - 10
WHERE product_id = 1
  AND size = 'M'
  AND stock_quantity >= 10  -- 5 >= 10 = FALSE

-- Query chạy, KHÔNG có row nào bị update
-- rowCount() = 0 → Throw exception
```

### 5. **Transaction Management**

```php
public function updateProductSizes($productId, $sizeStocks)
{
    // KHÔNG tự tạo transaction
    // $this->pdo->beginTransaction(); ← KHÔNG DÙNG

    foreach (self::SIZES as $size) {
        $this->upsertSizeStock($productId, $size, $stock);
    }

    // $this->pdo->commit(); ← KHÔNG DÙNG
}
```

**Tại sao không tự tạo transaction?**

Method này được gọi từ ProductController:
```php
// ProductController
public function create()
{
    $pdo->beginTransaction(); // Transaction ở đây

    // 1. Insert product
    $stmt->execute([...]);
    $productId = $pdo->lastInsertId();

    // 2. Insert sizes
    $productSizeModel->updateProductSizes($productId, $sizeStocks);
    // Nếu method này tạo transaction riêng → Nested transaction → Lỗi!

    $pdo->commit(); // Commit ở đây
}
```

**Rule:** Method con KHÔNG tự tạo transaction, dùng transaction của parent.

---

## ✅ HOÀN THÀNH PHẦN 2

Bạn đã tạo xong 3 Models!

### 📂 Cấu trúc hiện tại:

```
fashion-shop/
├── app/
│   ├── Models/
│   │   ├── Category.php ✅ (150 dòng)
│   │   ├── Product.php ✅ (200 dòng)
│   │   └── ProductSize.php ✅ (300 dòng)
│   └── helpers.php ✅
├── config/
│   └── database.php ✅
└── sql/
    └── init_database.sql ✅
```

### 🔍 Test Models:

Tạo file `test_models.php`:
```php
<?php
require_once 'app/helpers.php';
require_once 'config/database.php';
require_once 'app/Models/Category.php';
require_once 'app/Models/Product.php';
require_once 'app/Models/ProductSize.php';

// Test Category
$categoryModel = new Category();
$categories = $categoryModel->all();
echo "📌 Categories: " . count($categories) . "\n";

// Test Product
$productModel = new Product();
$latest = $productModel->latest(3);
echo "📌 Latest products: " . count($latest) . "\n";

// Test ProductSize
$productSizeModel = new ProductSize();
$sizes = $productSizeModel->getSizesAsArray(1);
echo "📌 Product 1 sizes: ";
print_r($sizes);

echo "\n✅ Models test passed!";
```

Chạy: `php test_models.php`

---

## 🎓 TÓM TẮT PHẦN 2

### Bạn đã học được:

1. **Model Pattern** - Tách logic database ra khỏi Controller
2. **Prepared Statements** - Chống SQL Injection
3. **Soft Delete** - Xóa mềm để giữ dữ liệu
4. **Dynamic SQL** - Build query động theo params
5. **ILIKE** - Case-insensitive search (PostgreSQL)
6. **UPSERT** - Insert + Update trong 1 query
7. **COALESCE** - Xử lý NULL values
8. **rowCount()** - Kiểm tra số row bị affect
9. **Transaction Management** - Nested transaction pitfall

### Files đã tạo:
- ✅ `app/Models/Category.php`
- ✅ `app/Models/Product.php`
- ✅ `app/Models/ProductSize.php`

---

**⏭️ Tiếp theo: CLONE_03_CONTROLLERS.md**

File tiếp theo sẽ hướng dẫn tạo 5 Controllers:
- HomeController (Trang chủ)
- ProductController (Sản phẩm, admin CRUD)
- AuthController (Đăng nhập, đăng ký)
- CartController (Giỏ hàng, checkout)
- AdminController (Quản lý đơn hàng)

---

📖 **Đọc thêm:**
- [PostgreSQL UPSERT](https://www.postgresqltutorial.com/postgresql-tutorial/postgresql-upsert/)
- [SQL Injection Prevention](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html)
- [Repository Pattern](https://designpatternsphp.readthedocs.io/en/latest/More/Repository/README.html)
