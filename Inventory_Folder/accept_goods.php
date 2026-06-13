<?php
require 'config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass_id = $_POST['pass_id'];
    $section_id = $_POST['section_id'];

    // 1. Get all pending items for THIS section on THIS pass
    $stmt = $pdo->prepare("SELECT product_code, quantity FROM gate_pass_items WHERE pass_id = ? AND section_id = ? AND status = 'Pending'");
    $stmt->execute([$pass_id, $section_id]);
    $items = $stmt->fetchAll();

    // 2. Loop through and Auto-Update the Master Inventory (Upsert)
    $upsert_sql = "INSERT INTO master_inventory (section_id, product_code, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + ?";
    $upsert_stmt = $pdo->prepare($upsert_sql);

    foreach ($items as $item) {
        $upsert_stmt->execute([$section_id, $item['product_code'], $item['quantity'], $item['quantity']]);
    }

    // 3. Mark ONLY this section's items as Completed on this Gate Pass
    $update_pass = $pdo->prepare("UPDATE gate_pass_items SET status = 'Completed' WHERE pass_id = ? AND section_id = ?");
    $update_pass->execute([$pass_id, $section_id]);

    echo "<script>alert('Your section goods have been accepted and inventory updated!'); window.location.href='manager_dashboard.php';</script>";
}
?>