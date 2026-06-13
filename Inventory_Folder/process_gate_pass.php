<?php
// Author: Arpan Basak | RegID: 23MIC0064
require 'config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $year = date("Y");

    // 1. Serialize Pass ID
    $stmt = $pdo->query("SELECT pass_id FROM gate_passes ORDER BY entry_timestamp DESC LIMIT 1");
    $last_pass = $stmt->fetchColumn();
    $number = $last_pass ? (int)end(explode('-', $last_pass)) + 1 : 1;
    $new_pass_id = "IGP-$year-" . str_pad($number, 4, "0", STR_PAD_LEFT);

    // 2. Insert Main Gate Pass (No section attached here anymore)
    $stmt = $pdo->prepare("INSERT INTO gate_passes (pass_id) VALUES (?)");
    $stmt->execute([$new_pass_id]);

    // 3. Process Multiple Sections and their Items
    $section_ids = $_POST['section_ids'];
    $product_codes = $_POST['product_codes']; // This is a 2D Array now
    $quantities = $_POST['quantities'];

    $item_stmt = $pdo->prepare("INSERT INTO gate_pass_items (pass_id, section_id, product_code, quantity) VALUES (?, ?, ?, ?)");

    foreach ($section_ids as $group_index => $section_id) {
        // Check if this group actually has items
        if (isset($product_codes[$group_index])) {
            $codes = $product_codes[$group_index];
            $qtys = $quantities[$group_index];

            for ($i = 0; $i < count($codes); $i++) {
                $code = trim($codes[$i]);
                $qty = (int)$qtys[$i];
                if (!empty($code) && $qty > 0) {
                    $item_stmt->execute([$new_pass_id, $section_id, $code, $qty]);
                }
            }
        }
    }

    // 4. Handle Documents (Standard File Upload AND Multiple Hardware Scans)
    $upload_dir = 'uploads/documents/';

    // A: Process Standard File Uploads (if the gatekeeper chose Option 1)
    if (!empty($_FILES['documents']['name'][0])) {
        foreach ($_FILES['documents']['tmp_name'] as $key => $tmp_name) {
            // Ensure no upload errors occurred for this specific file
            if ($_FILES['documents']['error'][$key] === UPLOAD_ERR_OK) {
                $file_name = $_FILES['documents']['name'][$key];
                $target_path = $upload_dir . $new_pass_id . "_upload_" . basename($file_name);
                
                if (move_uploaded_file($tmp_name, $target_path)) {
                    $doc_stmt = $pdo->prepare("INSERT INTO documents (pass_id, file_path) VALUES (?, ?)");
                    $doc_stmt->execute([$new_pass_id, $target_path]);
                }
            }
        }
    }

    // B: Process Multiple Hardware Scans via Python Bridge (Base64 Array)
    if (!empty($_POST['scanned_images_base64'])) {
        foreach ($_POST['scanned_images_base64'] as $base64_string) {
            
            // Strip out the data URI scheme header (e.g., "data:image/jpeg;base64,")
            $image_parts = explode(";base64,", $base64_string);
            
            // Safety check to ensure valid Base64 data was received
            if (count($image_parts) == 2) {
                $image_type_aux = explode("image/", $image_parts[0]);
                $image_type = isset($image_type_aux[1]) ? $image_type_aux[1] : 'jpg'; 
                $image_base64 = base64_decode($image_parts[1]);
                
                // Generate a unique filename for EACH hardware scan to prevent overwriting
                $hw_file_name = $new_pass_id . "_hw_scan_" . uniqid() . "." . $image_type;
                $target_path = $upload_dir . $hw_file_name;
                
                // Save the decoded physical image to the uploads folder
                if (file_put_contents($target_path, $image_base64)) {
                    $doc_stmt = $pdo->prepare("INSERT INTO documents (pass_id, file_path) VALUES (?, ?)");
                    $doc_stmt->execute([$new_pass_id, $target_path]);
                }
            }
        }
    }

    echo "<script>alert('Pass $new_pass_id Generated Successfully!'); window.location.href='index.php';</script>";
}
?>