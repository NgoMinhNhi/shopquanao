<?php
class SearchController
{
    public function index(): void
    {
        // Nhận từ khóa tìm kiếm từ search box header
        $keyword = $_GET['q'] ?? '';

        // Redirect đến trang products với tham số search
        // Điều này giúp sử dụng chung bộ lọc và sắp xếp
        header('Location: /products?search=' . urlencode(trim($keyword)));
        exit;
    }
}