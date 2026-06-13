<?php
// Author: Arpan Basak | RegID: 23MIC0064
require 'config/db_connect.php';

// Fetch ALL unique gate passes generated in historical order
$stmt = $pdo->query("
    SELECT pass_id, entry_timestamp 
    FROM gate_passes 
    ORDER BY entry_timestamp DESC
");
$all_passes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>In-Gate Pass History Log</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5 mb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>📋 Central Gate Pass History Log</h2>
        <div>
            <a href="index.php" class="btn btn-primary me-2">← Gate Entry Form</a>
            <a href="manager_dashboard.php?section=1" class="btn btn-secondary">Manager Dashboard</a>
        </div>
    </div>

    <?php if (empty($all_passes)): ?>
        <div class="alert alert-warning text-center">No gate passes found in the historical database repository.</div>
    <?php else: ?>
        <table class="table table-bordered table-striped bg-white shadow-sm align-middle text-center">
            <thead class="table-dark">
                <tr>
                    <th>Gate Pass ID</th>
                    <th>Date & Time Entered</th>
                    <th>Target Section</th>
                    <th>Product ID</th>
                    <th>Quantity</th>
                    <th>Truck Documents</th>
                    <th>Delivery Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_passes as $pass): ?>
                    <?php
                    // Fetch all items attached to this specific pass alongside department names
                    $itemStmt = $pdo->prepare("
                        SELECT gpi.product_code, gpi.quantity, gpi.status, s.section_name 
                        FROM gate_pass_items gpi
                        JOIN sections s ON gpi.section_id = s.id
                        WHERE gpi.pass_id = ?
                    ");
                    $itemStmt->execute([$pass['pass_id']]);
                    $items = $itemStmt->fetchAll();
                    $rowCount = count($items);

                    // If a pass was generated with no items somehow, default row count to 1
                    if ($rowCount == 0) $rowCount = 1;

                    // Fetch the documents attached to this pass
                    $docStmt = $pdo->prepare("SELECT file_path FROM documents WHERE pass_id = ?");
                    $docStmt->execute([$pass['pass_id']]);
                    $docs = $docStmt->fetchAll();
                    ?>

                    <?php for ($i = 0; $i < $rowCount; $i++): ?>
                        <tr>
                            <?php if ($i === 0): ?>
                                <td rowspan="<?= $rowCount ?>" class="fw-bold text-primary">
                                    <?= htmlspecialchars($pass['pass_id']) ?>
                                </td>
                                <td rowspan="<?= $rowCount ?>" class="text-muted small">
                                    <?= htmlspecialchars($pass['entry_timestamp']) ?>
                                </td>
                            <?php endif; ?>

                            <?php if (!empty($items)): ?>
                                <td class="fw-semibold"><?= htmlspecialchars($items[$i]['section_name']) ?></td>
                                <td class="font-monospace fw-bold"><?= htmlspecialchars($items[$i]['product_code']) ?></td>
                                <td><?= htmlspecialchars($items[$i]['quantity']) ?></td>
                                
                                <td>
                                    <?php if ($items[$i]['status'] === 'Completed'): ?>
                                        <span class="badge bg-success px-2 py-1">Received</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark px-2 py-1">In Transit</span>
                                    <?php endif; ?>
                                </td>
                            <?php else: ?>
                                <td colspan="4" class="text-muted italic">No items associated with this entry</td>
                            <?php endif; ?>

                            <?php if ($i === 0): ?>
                                <td rowspan="<?= $rowCount ?>">
                                    <?php
                                    if (empty($docs)) {
                                        echo "<span class='text-muted small'>No Files Provided</span>";
                                    } else {
                                        foreach ($docs as $doc) {
                                            // Get just the filename from path to keep it tidy
                                            $fileName = basename($doc['file_path']);
                                            echo "<a href='{$doc['file_path']}' target='_blank' class='btn btn-xs btn-outline-info me-1 mb-1 btn-sm' title='{$fileName}'>View Scan File</a><br>";
                                        }
                                    }
                                    ?>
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