<?php
require_once '../config.php';

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$success = '';
$error = '';

$conn = getDBConnection();

// Handle add new category
if (isset($_POST['add_category'])) {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $icon = sanitize($_POST['icon']);
    $color = sanitize($_POST['color']);
    
    $stmt = $conn->prepare("INSERT INTO categories (name, description, icon, color) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $description, $icon, $color);
    
    if ($stmt->execute()) {
        $success = 'Category added successfully!';
    } else {
        $error = 'Failed to add category';
    }
    $stmt->close();
}

// Handle edit category
if (isset($_POST['edit_category'])) {
    $id = intval($_POST['id']);
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $icon = sanitize($_POST['icon']);
    $color = sanitize($_POST['color']);
    
    $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ?, icon = ?, color = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $name, $description, $icon, $color, $id);
    
    if ($stmt->execute()) {
        $success = 'Category updated successfully!';
    } else {
        $error = 'Failed to update category';
    }
    $stmt->close();
}

// Handle delete category
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM categories WHERE id = $id");
    redirect('manage_categories.php');
}

// Handle toggle status
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $conn->query("UPDATE categories SET status = IF(status = 'active', 'inactive', 'active') WHERE id = $id");
    redirect('manage_categories.php');
}

// Get all categories with video count
$categories = $conn->query("SELECT c.*, COUNT(v.id) as video_count 
    FROM categories c
    LEFT JOIN videos v ON c.id = v.category_id
    GROUP BY c.id
    ORDER BY c.name ASC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Dance Academy</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="dashboard">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
            <h1><i class="fas fa-folder-tree"></i> Manage Categories</h1>
            <button onclick="document.getElementById('addModal').style.display='block'" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Category
            </button>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Icon</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Videos</th>
                        <th>Color</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div style="width: 48px; height: 48px; background: <?php echo $cat['color']; ?>; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                <i class="fas <?php echo $cat['icon']; ?>"></i>
                            </div>
                        </td>
                        <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($cat['description']); ?></td>
                        <td>
                            <span style="background: #dbeafe; color: #1e40af; padding: 4px 12px; border-radius: 12px; font-weight: 600;">
                                <i class="fas fa-video"></i> <?php echo $cat['video_count']; ?>
                            </span>
                        </td>
                        <td>
                            <div style="width: 60px; height: 30px; background: <?php echo $cat['color']; ?>; border-radius: 6px; border: 1px solid #e5e7eb;"></div>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $cat['status']; ?>">
                                <i class="fas <?php echo $cat['status'] == 'active' ? 'fa-check' : 'fa-times'; ?>"></i>
                                <?php echo ucfirst($cat['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($cat['created_at'])); ?></td>
                        <td>
                            <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                <button onclick="editCategory(<?php echo htmlspecialchars(json_encode($cat)); ?>)" class="btn-sm" style="background: #3b82f6;">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?toggle=<?php echo $cat['id']; ?>" class="btn-sm" style="background: #f59e0b;">
                                    <i class="fas fa-toggle-on"></i> Toggle
                                </a>
                                <a href="?delete=<?php echo $cat['id']; ?>" class="btn-sm btn-danger" 
                                   onclick="return confirm('Delete this category? Videos will be uncategorized.')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Category Modal -->
    <div id="addModal" style="display:none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7);">
        <div style="background: white; margin: 5% auto; padding: 40px; width: 90%; max-width: 600px; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h2 style="color: #1e293b; display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-plus-circle" style="color: #2563eb;"></i>
                    Add New Category
                </h2>
                <button onclick="document.getElementById('addModal').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Category Name</label>
                    <input type="text" name="name" required class="form-control" placeholder="e.g., Bharatanatyam">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Brief description..."></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-icons"></i> Font Awesome Icon</label>
                    <input type="text" name="icon" value="fa-folder" required class="form-control" placeholder="fa-music">
                    <small style="color: #64748b; display: block; margin-top: 8px;">
                        Browse icons: <a href="https://fontawesome.com/icons" target="_blank" style="color: #2563eb;">fontawesome.com/icons</a>
                    </small>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-palette"></i> Color</label>
                    <input type="color" name="color" value="#2563eb" required class="form-control" style="height: 50px;">
                </div>
                
                <div style="display: flex; gap: 12px;">
                    <button type="submit" name="add_category" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Category
                    </button>
                    <button type="button" onclick="document.getElementById('addModal').style.display='none'" class="btn btn-outline">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Category Modal -->
    <div id="editModal" style="display:none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7);">
        <div style="background: white; margin: 5% auto; padding: 40px; width: 90%; max-width: 600px; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h2 style="color: #1e293b; display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-edit" style="color: #2563eb;"></i>
                    Edit Category
                </h2>
                <button onclick="document.getElementById('editModal').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="editForm">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Category Name</label>
                    <input type="text" name="name" id="edit_name" required class="form-control">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-icons"></i> Font Awesome Icon</label>
                    <input type="text" name="icon" id="edit_icon" required class="form-control">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-palette"></i> Color</label>
                    <input type="color" name="color" id="edit_color" required class="form-control" style="height: 50px;">
                </div>
                
                <div style="display: flex; gap: 12px;">
                    <button type="submit" name="edit_category" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" onclick="document.getElementById('editModal').style.display='none'" class="btn btn-outline">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    function editCategory(cat) {
        document.getElementById('edit_id').value = cat.id;
        document.getElementById('edit_name').value = cat.name;
        document.getElementById('edit_description').value = cat.description || '';
        document.getElementById('edit_icon').value = cat.icon;
        document.getElementById('edit_color').value = cat.color;
        document.getElementById('editModal').style.display = 'block';
    }
    
    // Close modals when clicking outside
    window.onclick = function(event) {
        if (event.target.id === 'addModal') {
            document.getElementById('addModal').style.display = 'none';
        }
        if (event.target.id === 'editModal') {
            document.getElementById('editModal').style.display = 'none';
        }
    }
    </script>
</body>
</html>