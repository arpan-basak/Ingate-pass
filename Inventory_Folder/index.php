<?php
// Author: Arpan Basak | RegID: 23MIC0064
require 'config/db_connect.php';
$stmt = $pdo->query("SELECT * FROM sections");
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
$sectionsJson = json_encode($sections); // Pass to JS
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>In-Gate Pass Generation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Generate In-Gate Pass</h2>
            <a href="history.php" class="btn btn-secondary">Log History</a>
        </div>
        <form action="process_gate_pass.php" method="POST" enctype="multipart/form-data" class="card p-4 shadow-sm">

            <div id="all-sections-container">
                <div class="card mb-4 bg-white border-primary" id="section-block-0">
                    <div class="card-header bg-primary text-white d-flex justify-content-between">
                        <b>Section Group</b>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="fw-bold">Target Section</label>
                            <select name="section_ids[]" class="form-control" required>
                                <option value="">-- Select Section --</option>
                                <?php foreach ($sections as $section): ?>
                                    <option value="<?= $section['id'] ?>"><?= $section['section_name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <label class="fw-bold mt-2">Products for this Section</label>
                        <div id="items-container-0">
                            <div class="row mb-2">
                                <div class="col-md-6"><input type="text" name="product_codes[0][]" class="form-control"
                                        placeholder="Product Code" required></div>
                                <div class="col-md-4"><input type="number" name="quantities[0][]" class="form-control"
                                        placeholder="Quantity" required></div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addItem(0)">+ Add
                            Product to this Section</button>
                    </div>
                </div>
            </div>

            <button type="button" class="btn btn-warning mb-4" onclick="addSection()">+ Add Another Section (Different
                Department)</button>

            <div class="mb-3 border-top pt-3">
                <label class="fw-bold">Upload Truck Documents</label>

                <div class="row align-items-center mt-2">
                    <div class="col-md-5">
                        <label class="small text-muted mb-1">Option 1: Upload from Computer</label>
                        <input type="file" name="documents[]" class="form-control" multiple>
                    </div>

                    <div class="col-md-2 text-center fw-bold text-muted">
                        - OR -
                    </div>

                    <div class="col-md-5">
                        <label class="small text-muted mb-1">Option 2: Direct Hardware Scan</label>
                        <button type="button" class="btn btn-info w-100 text-white fw-bold" id="hardwareScanBtn"
                            onclick="triggerScanner()">
                            🖨️ Scan from Hardware
                        </button>
                    </div>
                </div>

                <div id="scan-preview-container" class="mt-4 p-3 border rounded bg-light" style="display: none;">
                    <span class="badge bg-success mb-3 fs-6 w-100">Hardware Scans Captured</span>
                    <div id="scan-thumbnails" class="d-flex flex-wrap justify-content-center gap-3"></div>
                </div>
            </div>
            <button type="submit" class="btn btn-success w-100 fs-5 mt-2">Generate Pass & Upload</button>
        </form>
    </div>

    <script>
        let sectionCount = 0;
        const sectionsData = <?= $sectionsJson ?>;

        function addItem(groupId) {
            const container = document.getElementById(`items-container-${groupId}`);
            const row = document.createElement('div');
            row.className = 'row mb-2';
            row.innerHTML = `
        <div class="col-md-6"><input type="text" name="product_codes[${groupId}][]" class="form-control" placeholder="Product Code" required></div>
        <div class="col-md-4"><input type="number" name="quantities[${groupId}][]" class="form-control" placeholder="Quantity" required></div>
        <div class="col-md-2"><button type="button" class="btn btn-danger w-100" onclick="this.parentElement.parentElement.remove()">X</button></div>
    `;
            container.appendChild(row);
        }

        function addSection() {
            sectionCount++;
            const container = document.getElementById('all-sections-container');
            let options = '<option value="">-- Select Section --</option>';
            sectionsData.forEach(sec => options += `<option value="${sec.id}">${sec.section_name}</option>`);

            const block = document.createElement('div');
            block.className = 'card mb-4 bg-white border-secondary';
            block.innerHTML = `
        <div class="card-header bg-secondary text-white d-flex justify-content-between">
            <b>Section Group</b>
            <button type="button" class="btn btn-sm btn-danger" onclick="this.parentElement.parentElement.remove()">Remove Group</button>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label class="fw-bold">Target Section</label>
                <select name="section_ids[]" class="form-control" required>${options}</select>
            </div>
            <label class="fw-bold mt-2">Products for this Section</label>
            <div id="items-container-${sectionCount}">
                <div class="row mb-2">
                    <div class="col-md-6"><input type="text" name="product_codes[${sectionCount}][]" class="form-control" placeholder="Product Code" required></div>
                    <div class="col-md-4"><input type="number" name="quantities[${sectionCount}][]" class="form-control" placeholder="Quantity" required></div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addItem(${sectionCount})">+ Add Product to this Section</button>
        </div>
    `;
            container.appendChild(block);
        }

        // --- UPGRADED HARDWARE SCANNER LOGIC (WITH VIEW/DELETE BUTTONS) ---
        function triggerScanner() {
            const btn = document.getElementById('hardwareScanBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = "⏳ Scanning... Please wait.";
            btn.disabled = true;

            // Talk to the Python daemon
            fetch('http://localhost:9000/scan')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        
                        // 1. Create a "Card" to hold everything for this specific scan
                        const card = document.createElement('div');
                        card.className = 'd-flex flex-column p-2 bg-white border rounded shadow-sm';
                        card.style.width = '140px';

                        // 2. Put the hidden input INSIDE the card. (If card is deleted, data is deleted!)
                        const hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = 'scanned_images_base64[]'; 
                        hiddenInput.value = data.image_data;
                        card.appendChild(hiddenInput);
                        
                        // 3. Create the Thumbnail
                        const img = document.createElement('img');
                        img.src = data.image_data;
                        img.style = "height: 100px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 8px;";
                        card.appendChild(img);
                        
                        // 4. Create the Button Group
                        const btnGroup = document.createElement('div');
                        btnGroup.className = 'btn-group w-100';

                        // 5. The "View" Button
                        const viewBtn = document.createElement('button');
                        viewBtn.type = 'button';
                        viewBtn.className = 'btn btn-sm btn-outline-primary fw-bold';
                        viewBtn.innerHTML = '👁️';
                        viewBtn.title = "View Full Screen";
                        viewBtn.onclick = function() {
                            // Opens a new browser tab with a dark background to view the full resolution image
                            const viewer = window.open("", "_blank");
                            viewer.document.write('<html><head><title>Scan Preview</title></head><body style="margin:0; background:#222; display:flex; justify-content:center; align-items:center;"><img src="' + data.image_data + '" style="max-width:100vw; max-height:100vh;"></body></html>');
                        };
                        btnGroup.appendChild(viewBtn);

                        // 6. The "Delete" Button
                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'btn btn-sm btn-outline-danger fw-bold';
                        delBtn.innerHTML = '✖';
                        delBtn.title = "Delete Scan";
                        delBtn.onclick = function() {
                            // Destroy this specific card
                            card.remove(); 
                            
                            // If they deleted the very last image, hide the container box completely
                            const container = document.getElementById('scan-thumbnails');
                            if (container.children.length === 0) {
                                document.getElementById('scan-preview-container').style.display = 'none';
                                btn.innerHTML = "🖨️ Scan from Hardware";
                                btn.classList.replace('btn-success', 'btn-info');
                            }
                        };
                        btnGroup.appendChild(delBtn);

                        // Attach the buttons to the card, and the card to the screen
                        card.appendChild(btnGroup);
                        document.getElementById('scan-thumbnails').appendChild(card);
                        
                        // Show the entire preview area
                        document.getElementById('scan-preview-container').style.display = 'block';
                        
                        // Update the main scan button
                        btn.innerHTML = "🖨️ Scan Another Page"; 
                        btn.classList.replace('btn-info', 'btn-success');
                        
                    } else {
                        alert("Scanner Error: " + data.message);
                        btn.innerHTML = originalText;
                    }
                    btn.disabled = false;
                })
                .catch(error => {
                    alert("Could not connect to the Scanner Bridge. Make sure the Python server is running in PowerShell!");
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }
    </script>
</body>

</html>