<?php
include "auth.php";
include "../config/db.php";

if (!isset($_GET['id'])) {
    header("Location: view_products.php");
    exit;
}

$product_id = $_GET['id'];

// 1️⃣ Delete related sales first
mysqli_query($conn, "DELETE FROM sales WHERE product_id='$product_id'");

// 2️⃣ Delete the product
mysqli_query($conn, "DELETE FROM products WHERE id='$product_id'");

header("Location: view_products.php");
exit;
?>