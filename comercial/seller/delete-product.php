<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is seller
if (!isSeller()) {
    $_SESSION['error'] = 'Access denied';
    redirect('../login.php');
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get product to verify ownership and get image
$stmt = $conn->prepare("SELECT image FROM products WHERE id = ? AND seller_id = ?");
$stmt->bind_param("ii", $product_id, $_SESSION['user_id']);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    $_SESSION['error'] = 'Product not found';
    redirect('products.php');
}

// Delete product
$stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND seller_id = ?");
$stmt->bind_param("ii", $product_id, $_SESSION['user_id']);

if ($stmt->execute()) {
    // Delete image file
    if (file_exists(UPLOAD_PATH . $product['image'])) {
        unlink(UPLOAD_PATH . $product['image']);
    }
    $_SESSION['success'] = 'Product deleted successfully';
} else {
    $_SESSION['error'] = 'Failed to delete product';
}

redirect('products.php');
?>