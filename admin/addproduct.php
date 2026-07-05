<?php
/**
 * ============================================================================
 * ADD PRODUCT STAFF PAGE
 * ============================================================================
 * Staff interface for creating new menu items with images
 * - Team Member: 3+ (CREATE - Adding New Products)
 * 
 * Features:
 * - Create new product with name, type, price, and image
 * - Automatic ID generation (I0001, I0002, etc.)
 * - Input validation for all fields
 * - Image drag-and-drop upload with preview
 * ============================================================================
 */

include '../base.php';

// Process form submission to add new product
if (is_post() && isset($_POST['add-product'])) {
    // Get form inputs
    $name = req('name');
    $description = req('description');
    $category = req('category');
    $price = req('price');
    $availability = req('availability');
    $photo = $_FILES['photo'] ?? null;

    $_err = [];

    // ========================================================================
    // Validate all inputs
    // ========================================================================

    // Product name: only letters and spaces allowed
    if ($name == '' || !preg_match('/^[A-Za-z\s]+$/', $name)) {
        $_err['name'] = 'Product name is required and can only contain letters and spaces.';
    }

    // Product description
    if ($description == '') {
        $_err['description'] = 'Product description is required.';
    }

    // Category must be provided
    if ($category == '') {
        $_err['category'] = 'Category is required.';
    }

    // Price validation: must be numeric between RM 0.01 and RM 99.99
    if ($price == '' || !is_numeric($price) || $price < 0.01 || $price > 99.99) {
        $_err['price'] = 'Price must be between RM 0.01 and RM 99.99.';
    }

    // Availability validation: must be non-negative integer
    if ($availability == '' || !is_numeric($availability) || $availability < 0 || $availability != (int)$availability) {
        $_err['availability'] = 'Stock availability must be a positive whole number.';
    }

    // Photo upload validation
    if ($photo && $photo['error'] === UPLOAD_ERR_OK) {
        // Check file type
        $validTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $fileType = mime_content_type($photo['tmp_name']);

        if (!in_array($fileType, $validTypes)) {
            $_err['photo'] = 'Invalid file type. Please upload a photo (JPEG, PNG, or GIF).';
        } else {
            // Upload photo with unique filename
            $uploadDir = '../image/';
            $photoName = uniqid() . '-' . basename($photo['name']);
            $uploadPath = $uploadDir . $photoName;

            if (!move_uploaded_file($photo['tmp_name'], $uploadPath)) {
                $_err['photo'] = 'Failed to upload photo.';
            }
        }
    } else {
        $_err['photo'] = 'Photo is required.';
    }

    // ========================================================================
    // If no validation errors, auto-generate category and insert product
    // ========================================================================

    if (!$_err) {
        // Check if category exists, if not create it
        $categoryStmt = $_db->prepare('SELECT category_id FROM "category" WHERE category_name = ?');
        $categoryStmt->execute([$category]);
        $existingCategory = $categoryStmt->fetch();
        
        if ($existingCategory) {
            $categoryId = $existingCategory->category_id;
        } else {
            // Create new category
            $createCatStmt = $_db->prepare('INSERT INTO "category" (category_name, description) VALUES (?, ?)');
            $createCatStmt->execute([$category, 'Automatically created category']);
            $categoryId = $_db->lastInsertId();
        }
        
        // Insert new product into database
        $sql = 'INSERT INTO "product" (product_name, description, price, availability, category_id, photo, status) VALUES (?, ?, ?, ?, ?, ?, ?)';
        $stmt = $_db->prepare($sql);
        $stmt->execute([$name, $description, $price, $availability, $categoryId, $photoName, 'Available']);

        temp('info', 'Product added successfully.');
        redirect();
    }
}

include '../head.php';
?>

<style>
    .add-product-container {
        max-width: 900px;
        margin: 40px auto;
        padding: 40px;
        background: linear-gradient(135deg, rgba(26, 31, 46, 0.8), rgba(20, 25, 40, 0.8));
        border-radius: 12px;
        border: 1px solid rgba(212, 175, 55, 0.15);
    }

    .add-product-container h1 {
        color: var(--primary);
        margin-bottom: 30px;
        text-align: center;
    }

    .add-product-form form {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .add-product-form form .form-group:nth-child(2),
    .add-product-form form .form-group:nth-child(6),
    .add-product-form form button {
        grid-column: 1 / -1;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-group label {
        color: var(--text-primary);
        font-weight: 600;
        font-size: 14px;
    }

    .form-group input,
    .form-group textarea,
    .form-group select {
        padding: 12px;
        border: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 6px;
        background: rgba(15, 20, 25, 0.6);
        color: white;
        font-size: 14px;
    }

    .form-group textarea {
        resize: vertical;
        min-height: 80px;
    }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .drop-area {
        padding: 40px;
        border: 3px dashed rgba(212, 175, 55, 0.5);
        border-radius: 8px;
        text-align: center;
        cursor: pointer;
        background: rgba(212, 175, 55, 0.05);
        transition: all 0.3s ease;
        color: var(--text-secondary);
        font-size: 16px;
        font-weight: 600;
    }

    .drop-area:hover {
        background: rgba(212, 175, 55, 0.1);
        border-color: var(--primary);
        color: var(--primary);
    }

    .drop-area.dragover {
        background: rgba(212, 175, 55, 0.15);
        border-color: var(--primary);
        color: var(--primary);
        transform: scale(1.02);
    }

    .photo-preview-container {
        margin-top: 20px;
        text-align: center;
    }

    #photo-preview {
        max-width: 300px;
        max-height: 300px;
        border-radius: 8px;
        border: 2px solid rgba(212, 175, 55, 0.3);
        padding: 10px;
        background: rgba(15, 20, 25, 0.4);
    }

    .error {
        color: #ef4444;
        font-size: 13px;
        margin-top: -5px;
    }

    button[type="submit"] {
        padding: 14px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--bg-dark);
        font-weight: 600;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 20px;
    }

    button[type="submit"]:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(212, 175, 55, 0.3);
    }
</style>

<div class="add-product-container">
    <h1>📸 Add New Product</h1>

    <div class="add-product-form">
        <form method="post" enctype="multipart/form-data" id="add-product-form">
            <div class="form-group">
                <label for="name">📝 Product Name</label>
                <input type="text" id="name" name="name" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed" placeholder="Enter product name" required>
                <div class="error"><?= $_err['name'] ?? '' ?></div>
            </div>

            <div class="form-group">
                <label for="description">📄 Description</label>
                <textarea id="description" name="description" rows="4" placeholder="Enter product description" required></textarea>
                <div class="error"><?= $_err['description'] ?? '' ?></div>
            </div>

            <div class="form-group">
                <label for="category">🏷️ Category</label>
                <input type="text" id="category" name="category" placeholder="e.g., Beverages, Ice Cream (creates if not exists)" required>
                <div class="error"><?= $_err['category'] ?? '' ?></div>
            </div>

            <div class="form-group">
                <label for="price">💰 Price (RM)</label>
                <input type="number" id="price" name="price" step="0.01" min="0.01" max="99.99" placeholder="0.00" required>
                <div class="error"><?= $_err['price'] ?? '' ?></div>
            </div>

            <div class="form-group">
                <label for="availability">📦 Stock Availability</label>
                <input type="number" id="availability" name="availability" min="0" step="1" placeholder="Enter number of units" required>
                <div class="error"><?= $_err['availability'] ?? '' ?></div>
            </div>

            <div class="form-group">
                <label for="photo">📸 Product Photo</label>
                <div class="drop-area" id="drop-area">
                    <svg style="width: 48px; height: 48px; margin: 0 auto 10px; display: block; opacity: 0.6;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <div style="font-size: 14px; margin-bottom: 8px;">Drag & drop photo here</div>
                    <div style="font-size: 12px; opacity: 0.7;">or click to browse</div>
                </div>
                <input type="file" id="photo" name="photo" accept="image/*" style="display: none;" required>
                <div class="error"><?= $_err['photo'] ?? '' ?></div>
                <div class="photo-preview-container">
                    <img id="photo-preview" src="" alt="Photo Preview" style="display: none;">
                </div>
            </div>

            <button type="submit" name="add-product">✓ Add Product</button>
        </form>
    </div>
</div>
<script>
    const dropArea = document.getElementById('drop-area');
    const fileInput = document.getElementById('photo');
    const photoPreview = document.getElementById('photo-preview');

    dropArea.addEventListener('click', () => fileInput.click());

    dropArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropArea.classList.add('dragover');
    });

    dropArea.addEventListener('dragleave', () => {
        dropArea.classList.remove('dragover');
    });

    dropArea.addEventListener('drop', (e) => {
        e.preventDefault();
        dropArea.classList.remove('dragover');
        const files = e.dataTransfer.files;
        if (files.length) {
            fileInput.files = files;
            showPreview(files[0]);
        }
    });

    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length) {
            showPreview(e.target.files[0]);
        }
    });

    function showPreview(file) {
        const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!validTypes.includes(file.type)) {
            alert('Invalid file type. Please upload a photo (JPEG, PNG, or GIF).');
            fileInput.value = ''; // Clear the file input
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            photoPreview.src = e.target.result;
            photoPreview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
</script>