<?php
/**
 * Backward Compatibility File
 * Load Database class và export $pdo
 */
require_once __DIR__ . '/Database.php';
$pdo = Database::getInstance();
?>
