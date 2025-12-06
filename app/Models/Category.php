<?php
require_once __DIR__ . '/../../config/database.php';

class Category {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    public function all(): mixed {
        $stmt = $this->pdo->query("SELECT * FROM categories WHERE is_active = TRUE ORDER BY display_order ASC, name ASC");
        return $stmt->fetchAll();
    }

    public function find($id): mixed {
        $stmt = $this->pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function findBySlug($slug): mixed {
        $stmt = $this->pdo->prepare("SELECT * FROM categories WHERE slug = ? AND is_active = TRUE");
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }

    public function create($data): bool {
        $stmt = $this->pdo->prepare("
            INSERT INTO categories (name, slug, description, parent_id, display_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'] ?? null,
            $data['parent_id'] ?? null,
            $data['display_order'] ?? 0,
            $data['is_active'] ?? true
        ]);
    }

    public function update($id, $data): bool {
        $stmt = $this->pdo->prepare("
            UPDATE categories
            SET name = ?, slug = ?, description = ?, parent_id = ?, display_order = ?, is_active = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'] ?? null,
            $data['parent_id'] ?? null,
            $data['display_order'] ?? 0,
            $data['is_active'] ?? true,
            $id
        ]);
    }

    public function delete($id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM categories WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getProductCount($categoryId): int {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$categoryId]);
        return (int) $stmt->fetchColumn();
    }
}
