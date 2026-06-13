<?php
// Author: Arpan Basak 
require 'config/db_connect.php';

// Check the URL for a section ID (e.g., ?section=1). If none exists, default to 1.
$my_section_id = isset($_GET['section']) ? (int)$_GET['section'] : 1; 

// Fetch the manager's section name
$secStmt = $pdo->prepare("SELECT section_name FROM sections WHERE id = ?");
$secStmt->execute([$my_section_id]);
$section_name = $secStmt->fetchColumn();

if (!$section_name) {
    die("<div style='padding:20px; font-family:sans-serif;'><h3>Error: Section ID not found in database.</h3></div>");
}

// Find passes that have pending items for THIS manager's section
$stmt = $pdo->prepare("
    SELECT DISTINCT gp.pass_id, gp.entry_timestamp 
    FROM gate_passes gp
    JOIN gate_pass_items gpi ON gp.pass_id = gpi.pass_id
    WHERE gpi.section_id = ? AND gpi.status = 'Pending'
    ORDER BY gp.entry_timestamp DESC
");
$stmt->execute([$my_section_id]);
$pending_passes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?= htmlspecialchars($section_name) ?> Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><?= htmlspecialchars($section_name) ?> - Incoming Goods</h2>
        <span class="badge bg-primary fs-5">Section ID: <?= $my_section_id ?></span>
    </div>

    <?php if (empty($pending_passes)): ?>
        <div class="alert alert-success">No pending goods waiting at the gate for your section!</div>
    <?php else: ?>
        <table class="table table-bordered bg-white shadow-sm align-middle text-center">
            <thead class="table-dark">
                <tr>
                    <th>Gate Pass ID</th>
                    <th>Product ID</th>
                    <th>Quantity</th>
                    <th>Truck Documents</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending_passes as $pass): ?>
                    <?php
                    // Fetch ONLY the items on this pass assigned to this specific section
                    $itemStmt = $pdo->prepare("SELECT product_code, quantity FROM gate_pass_items WHERE pass_id = ? AND section_id = ? AND status = 'Pending'");
                    $itemStmt->execute([$pass['pass_id'], $my_section_id]);
                    $items = $itemStmt->fetchAll();
                    $rowCount = count($items);

                    // Fetch the documents attached to this pass
                    $docStmt = $pdo->prepare("SELECT file_path FROM documents WHERE pass_id = ?");
                    $docStmt->execute([$pass['pass_id']]);
                    $docs = $docStmt->fetchAll();
                    ?>

                    <?php for ($i = 0; $i < $rowCount; $i++): ?>
                        <tr>
                            <?php if ($i === 0): ?>
                                <td rowspan="<?= $rowCount ?>" class="fw-bold text-primary align-middle">
                                    <?= htmlspecialchars($pass['pass_id']) ?>
                                </td>
                            <?php endif; ?>

                            <td class="align-middle fw-bold"><?= htmlspecialchars($items[$i]['product_code']) ?></td>
                            <td class="align-middle"><?= htmlspecialchars($items[$i]['quantity']) ?></td>

                            <?php if ($i === 0): ?>
                                <td rowspan="<?= $rowCount ?>" class="align-middle">
                                    <?php
                                    if (empty($docs)) {
                                        echo "<span class='text-muted'>No Docs</span>";
                                    } else {
                                        foreach ($docs as $doc) {
                                            echo "<a href='{$doc['file_path']}' target='_blank' class='btn btn-sm btn-outline-info me-1 mb-1'>View Doc</a><br>";
                                        }
                                    }
                                    ?>
                                </td>
                                <td rowspan="<?= $rowCount ?>" class="align-middle" style="width: 150px;">
                                    <form action="accept_goods.php" method="POST" class="m-0">
                                        <input type="hidden" name="pass_id" value="<?= $pass['pass_id'] ?>">
                                        <input type="hidden" name="section_id" value="<?= $my_section_id ?>">
                                        <button type="submit" class="btn btn-success w-100">Accept Goods</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endfor; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>