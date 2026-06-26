<?php
// admin/menu_manage.php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$msg      = '';
$msg_type = 'success';

// ── Delete ────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM menu_items WHERE id = ?")->execute([$id]);
    $msg = "Item deleted successfully.";
}

// ── Add / Edit ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = intval($_POST['id'] ?? 0);
    $name_en  = trim($_POST['name_en']       ?? '');
    $name_am  = trim($_POST['name_am']       ?? '');
    $desc_en  = trim($_POST['description_en']?? '');
    $desc_am  = trim($_POST['description_am']?? '');
    $price    = floatval($_POST['price']     ?? 0);
    $category = trim($_POST['category']      ?? 'Main Course');

    // Keep existing image by default
    $image_path = trim($_POST['existing_image'] ?? '');
    if (empty($image_path)) {
        $image_path = 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&auto=format&fit=crop&q=80';
    }

    // Handle file upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $msg      = "Invalid file type. Allowed: JPG, PNG, GIF, WEBP.";
            $msg_type = 'danger';
        } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            $msg      = "File too large. Maximum size is 3 MB.";
            $msg_type = 'danger';
        } else {
            $upload_dir = dirname(__DIR__) . '/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $filename = 'food_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $dest     = $upload_dir . $filename;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $image_path = 'uploads/' . $filename;
            } else {
                $msg      = "Upload failed. Please set uploads/ folder permission to 755 in FileZilla.";
                $msg_type = 'danger';
            }
        }
    }

    if (empty($msg)) {
        if ($id > 0) {
            $pdo->prepare("UPDATE menu_items SET name_en=?,name_am=?,description_en=?,description_am=?,price=?,image=?,category=? WHERE id=?")
                ->execute([$name_en, $name_am, $desc_en, $desc_am, $price, $image_path, $category, $id]);
            $msg = "Item updated successfully.";
        } else {
            $pdo->prepare("INSERT INTO menu_items (name_en,name_am,description_en,description_am,price,image,category) VALUES (?,?,?,?,?,?,?)")
                ->execute([$name_en, $name_am, $desc_en, $desc_am, $price, $image_path, $category]);
            $msg = "Item added successfully.";
        }
    }
}

$items = $pdo->query("SELECT * FROM menu_items ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Menu - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body style="background:#f4f6f9;">

<div class="d-flex">
    <div class="sidebar p-3" style="width:250px;min-height:100vh;">
        <h4 class="fw-bold mb-4 px-2" style="color:var(--secondary-color);">Admin Panel</h4>
        <a href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
        <a href="menu_manage.php" class="active"><i class="bi bi-list-ul me-2"></i>Manage Menu</a>
        <a href="orders.php"><i class="bi bi-receipt me-2"></i>All Orders</a>
        <a href="qr_generator.php"><i class="bi bi-qr-code me-2"></i>QR Codes</a>
        <a href="rooms.php"><i class="bi bi-door-open me-2"></i>Rooms</a>
        <hr class="border-secondary">
        <a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
    </div>

    <div class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0">Manage Menu Items</h2>
            <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#menuModal" onclick="resetForm()">
                <i class="bi bi-plus-lg me-1"></i>Add New Item
            </button>
        </div>

        <?php if ($msg): ?>
        <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show py-2">
            <?php echo htmlspecialchars($msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Image</th>
                                <th>Name (EN / AM)</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $i):
                                $src = str_starts_with($i['image'], 'http')
                                    ? $i['image']
                                    : '../' . ltrim($i['image'], '/');
                            ?>
                            <tr>
                                <td>
                                    <img src="<?php echo htmlspecialchars($src); ?>"
                                         width="55" height="55"
                                         class="rounded border object-fit-cover"
                                         loading="lazy"
                                         onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=100&q=60'">
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($i['name_en']); ?></strong><br>
                                    <small class="text-muted" style="font-family:'Noto Sans Ethiopic',sans-serif;">
                                        <?php echo htmlspecialchars($i['name_am']); ?>
                                    </small>
                                </td>
                                <td><?php echo htmlspecialchars($i['category']); ?></td>
                                <td><?php echo number_format($i['price'], 2); ?> Birr</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1"
                                            onclick="editItem(<?php echo htmlspecialchars(json_encode($i, JSON_HEX_QUOT | JSON_HEX_TAG)); ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <a href="?delete=<?php echo $i['id']; ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Delete this item?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="menuModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle">Add Menu Item</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data" id="menuForm">
                    <input type="hidden" name="id" id="item_id" value="0">
                    <input type="hidden" name="existing_image" id="existing_image">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Name (English) <span class="text-danger">*</span></label>
                            <input type="text" name="name_en" id="name_en" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold" style="font-family:'Noto Sans Ethiopic',sans-serif;">
                                Name (Amharic &#x12A5;&#x121B;&#x122D;&#x129B;) <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="name_am" id="name_am" class="form-control"
                                   style="font-family:'Noto Sans Ethiopic',sans-serif;" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Description (English)</label>
                            <textarea name="description_en" id="desc_en" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold" style="font-family:'Noto Sans Ethiopic',sans-serif;">
                                Description (Amharic)
                            </label>
                            <textarea name="description_am" id="desc_am" class="form-control" rows="2"
                                      style="font-family:'Noto Sans Ethiopic',sans-serif;"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Price (Birr) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="price" id="price" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Category <span class="text-danger">*</span></label>
                            <input type="text" name="category" id="category" class="form-control" value="Main Course" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Available</label>
                            <select name="is_available" class="form-select">
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>

                        <!-- Image Upload Only -->
                        <div class="col-12">
                            <label class="form-label fw-bold">Item Image</label>
                            <input type="file" name="image" id="imageFile"
                                   class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                            <div class="form-text">JPG, PNG, WEBP or GIF — max 3 MB. Leave empty to keep existing image.</div>
                            <!-- Preview -->
                            <div class="mt-2" id="img-preview-wrap" style="display:none;">
                                <p class="small text-muted mb-1">Preview:</p>
                                <img id="img-preview" src="" alt="Preview"
                                     height="90" class="rounded border object-fit-cover">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="menuForm" class="btn btn-primary fw-bold">
                    <i class="bi bi-save me-1"></i>Save Item
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Live image preview
document.getElementById('imageFile').addEventListener('change', function () {
    const wrap = document.getElementById('img-preview-wrap');
    const prev = document.getElementById('img-preview');
    if (this.files && this.files[0]) {
        prev.src = URL.createObjectURL(this.files[0]);
        wrap.style.display = '';
    } else {
        wrap.style.display = 'none';
    }
});

function resetForm() {
    document.getElementById('menuForm').reset();
    document.getElementById('item_id').value = 0;
    document.getElementById('existing_image').value = '';
    document.getElementById('img-preview-wrap').style.display = 'none';
    document.getElementById('modalTitle').textContent = 'Add Menu Item';
}

function editItem(item) {
    document.getElementById('item_id').value    = item.id;
    document.getElementById('name_en').value    = item.name_en;
    document.getElementById('name_am').value    = item.name_am;
    document.getElementById('desc_en').value    = item.description_en || '';
    document.getElementById('desc_am').value    = item.description_am || '';
    document.getElementById('price').value      = item.price;
    document.getElementById('category').value   = item.category;
    document.getElementById('existing_image').value = item.image;
    document.getElementById('modalTitle').textContent = 'Edit Menu Item';

    // Show current image as preview
    if (item.image) {
        const src = item.image.startsWith('http') ? item.image : '../' + item.image;
        document.getElementById('img-preview').src = src;
        document.getElementById('img-preview-wrap').style.display = '';
    }

    new bootstrap.Modal(document.getElementById('menuModal')).show();
}
</script>
</body>
</html>
