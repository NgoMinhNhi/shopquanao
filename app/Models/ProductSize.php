<?php
/**
 * ProductSize Model
 * Manages stock quantity for each size of a product
 */

require_once __DIR__ . '/../../config/database.php';

class ProductSize
{
    private $pdo;

    // Available sizes
    const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Get all sizes for a product with their stock quantities
     * @param int $productId
     * @return array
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
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get stock quantity for a specific size
     * @param int $productId
     * @param string $size
     * @return int|null
     */
    public function getStockBySize($productId, $size)
    {
        $stmt = $this->pdo->prepare(
            "SELECT stock_quantity FROM product_sizes
             WHERE product_id = ? AND size = ?"
        );
        $stmt->execute([$productId, $size]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? (int)$result['stock_quantity'] : null;
    }

    /**
     * Create or update size stock for a product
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
                 DO UPDATE SET stock_quantity = EXCLUDED.stock_quantity,
                               updated_at = CURRENT_TIMESTAMP"
            );
            return $stmt->execute([$productId, $size, $stockQuantity]);
        } catch (PDOException $e) {
            error_log("ProductSize upsert error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update all sizes for a product at once
     * @param int $productId
     * @param array $sizeStocks ['S' => 10, 'M' => 20, ...]
     * @return bool
     */
    public function updateProductSizes($productId, $sizeStocks)
    {
        try {
            // Don't start a new transaction - use the existing one from parent
            foreach (self::SIZES as $size) {
                $stock = isset($sizeStocks[$size]) ? (int)$sizeStocks[$size] : 0;
                $this->upsertSizeStock($productId, $size, $stock);
            }

            return true;
        } catch (Exception $e) {
            error_log("ProductSize update error: " . $e->getMessage());
            throw $e; // Re-throw to let parent transaction handle rollback
        }
    }

    /**
     * Delete all sizes for a product
     * @param int $productId
     * @return bool
     */
    public function deleteSizesByProductId($productId)
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM product_sizes WHERE product_id = ?");
            return $stmt->execute([$productId]);
        } catch (PDOException $e) {
            error_log("ProductSize delete error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Calculate total stock across all sizes for a product
     * @param int $productId
     * @return int
     */
    public function getTotalStock($productId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(stock_quantity), 0) as total
             FROM product_sizes
             WHERE product_id = ?"
        );
        $stmt->execute([$productId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['total'];
    }

    /**
     * Check if all sizes are out of stock
     * @param int $productId
     * @return bool
     */
    public function isAllSizesOutOfStock($productId)
    {
        return $this->getTotalStock($productId) === 0;
    }

    /**
     * Deduct stock for a specific size
     * @param int $productId
     * @param string $size
     * @param int $quantity
     * @return bool
     * @throws Exception if insufficient stock
     */
    public function deductStock($productId, $size, $quantity)
    {
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE product_sizes
                 SET stock_quantity = stock_quantity - ?,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE product_id = ? AND size = ? AND stock_quantity >= ?"
            );
            $stmt->execute([$quantity, $productId, $size, $quantity]);

            if ($stmt->rowCount() === 0) {
                $currentStock = $this->getStockBySize($productId, $size);
                throw new Exception("Không đủ hàng size {$size} (còn {$currentStock} sản phẩm)");
            }

            return true;
        } catch (PDOException $e) {
            error_log("ProductSize deduct error: " . $e->getMessage());
            throw new Exception("Lỗi khi trừ kho: " . $e->getMessage());
        }
    }

    /**
     * Get sizes that are in stock
     * @param int $productId
     * @return array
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
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get sizes as associative array [size => stock]
     * @param int $productId
     * @return array
     */
    public function getSizesAsArray($productId)
    {
        $sizes = $this->getSizesByProductId($productId);
        $result = [];
        foreach ($sizes as $sizeData) {
            $result[$sizeData['size']] = (int)$sizeData['stock_quantity'];
        }

        // Ensure all sizes exist
        foreach (self::SIZES as $size) {
            if (!isset($result[$size])) {
                $result[$size] = 0;
            }
        }

        return $result;
    }
}
