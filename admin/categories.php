<?php
/**
 * Categories Management Page
 * School Event Calendar CMS
 */

require_once '../includes/config.php';

// Require login
requireLogin();

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $name = sanitizeInput($_POST['name'] ?? '');
            $color = sanitizeInput($_POST['color'] ?? '#007bff');
            
            if (empty($name)) {
                $error = 'Category name is required.';
            } elseif (strlen($name) > 50) {
                $error = 'Category name must be 50 characters or less.';
            } else {
                try {
                    // Check if category already exists
                    $stmt = $pdo->prepare("SELECT id FROM event_categories WHERE name = ?");
                    $stmt->execute([$name]);
                    
                    if ($stmt->fetch()) {
                        $error = 'A category with this name already exists.';
                    } else {
                        // Add new category
                        $stmt = $pdo->prepare("INSERT INTO event_categories (name, color) VALUES (?, ?)");
                        if ($stmt->execute([$name, $color])) {
                            $success = "Category '$name' has been added successfully.";
                            logError("Category added: $name by " . $_SESSION['admin_username']);
                        } else {
                            $error = 'Failed to add category. Please try again.';
                        }
                    }
                } catch (PDOException $e) {
                    logError("Add category error: " . $e->getMessage());
                    $error = 'A system error occurred. Please try again later.';
                }
            }
        } elseif ($action === 'edit') {
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $name = sanitizeInput($_POST['name'] ?? '');
            $color = sanitizeInput($_POST['color'] ?? '#007bff');
            
            if (empty($name)) {
                $error = 'Category name is required.';
            } elseif (strlen($name) > 50) {
                $error = 'Category name must be 50 characters or less.';
            } else {
                try {
                    // Check if another category with same name exists
                    $stmt = $pdo->prepare("SELECT id FROM event_categories WHERE name = ? AND id != ?");
                    $stmt->execute([$name, $categoryId]);
                    
                    if ($stmt->fetch()) {
                        $error = 'A category with this name already exists.';
                    } else {
                        // Update category
                        $stmt = $pdo->prepare("UPDATE event_categories SET name = ?, color = ? WHERE id = ?");
                        if ($stmt->execute([$name, $color, $categoryId])) {
                            $success = "Category '$name' has been updated successfully.";
                            logError("Category updated: $name by " . $_SESSION['admin_username']);
                        } else {
                            $error = 'Failed to update category. Please try again.';
                        }
                    }
                } catch (PDOException $e) {
                    logError("Edit category error: " . $e->getMessage());
                    $error = 'A system error occurred. Please try again later.';
                }
            }
        }
    }
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (!validateCSRFToken($_GET['token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $categoryId = (int)$_GET['id'];
        
        try {
            // Check if category has events
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM events WHERE category_id = ? AND is_active = 1");
            $stmt->execute([$categoryId]);
            $eventCount = $stmt->fetch()['count'];
            
            if ($eventCount > 0) {
                $error = "Cannot delete category. It has $eventCount active events. Please reassign or delete those events first.";
            } else {
                // Get category name for logging
                $stmt = $pdo->prepare("SELECT name FROM event_categories WHERE id = ?");
                $stmt->execute([$categoryId]);
                $category = $stmt->fetch();
                
                if ($category) {
                    // Delete category
                    $stmt = $pdo->prepare("DELETE FROM event_categories WHERE id = ?");
                    if ($stmt->execute([$categoryId])) {
                        $success = "Category '{$category['name']}' has been deleted successfully.";
                        logError("Category deleted: {$category['name']} by " . $_SESSION['admin_username']);
                    } else {
                        $error = 'Failed to delete category.';
                    }
                } else {
                    $error = 'Category not found.';
                }
            }
        } catch (PDOException $e) {
            logError("Delete category error: " . $e->getMessage());
            $error = 'A system error occurred while deleting the category.';
        }
    }
}

// Get all categories with event counts
try {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(e.id) as event_count 
        FROM event_categories c 
        LEFT JOIN events e ON c.id = e.category_id AND e.is_active = 1
        GROUP BY c.id 
        ORDER BY c.name
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    logError("Categories page error: " . $e->getMessage());
    $categories = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="admin-page">
    <div class="admin-container">
        <!-- Admin Header -->
        <header class="admin-header">
            <div class="admin-header-content">
                <h1><i class="fas fa-tags"></i> Manage Categories</h1>
                <div class="admin-user-info">
                    <span class="welcome-text">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                    <a href="logout.php" class="btn btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </header>

        <!-- Admin Navigation -->
        <nav class="admin-nav">
            <ul class="nav-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="events.php"><i class="fas fa-calendar-plus"></i> Manage Events</a></li>
                <li><a href="categories.php" class="active"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="../index.php" target="_blank"><i class="fas fa-eye"></i> View Calendar</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="admin-main">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <div class="categories-container">
                <!-- Add Category Form -->
                <div class="add-category-section">
                    <h2><i class="fas fa-plus"></i> Add New Category</h2>
                    <form method="POST" action="" class="category-form">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">
                                    <i class="fas fa-tag"></i> Category Name *
                                </label>
                                <input 
                                    type="text" 
                                    id="name" 
                                    name="name" 
                                    required 
                                    maxlength="50"
                                    class="form-control"
                                    placeholder="Enter category name"
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="color">
                                    <i class="fas fa-palette"></i> Color
                                </label>
                                <input 
                                    type="color" 
                                    id="color" 
                                    name="color" 
                                    value="#007bff"
                                    class="form-control color-input"
                                >
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Category
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Categories List -->
                <div class="categories-list-section">
                    <h2><i class="fas fa-list"></i> Existing Categories (<?php echo count($categories); ?>)</h2>
                    
                    <?php if (empty($categories)): ?>
                        <div class="no-data">
                            <i class="fas fa-tags"></i>
                            <h3>No categories found</h3>
                            <p>Add your first category using the form above.</p>
                        </div>
                    <?php else: ?>
                        <div class="categories-grid">
                            <?php foreach ($categories as $category): ?>
                                <div class="category-card">
                                    <div class="category-header">
                                        <div class="category-color" style="background-color: <?php echo $category['color']; ?>"></div>
                                        <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                                    </div>
                                    
                                    <div class="category-info">
                                        <p class="event-count">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo $category['event_count']; ?> events
                                        </p>
                                        <p class="created-date">
                                            Created: <?php echo formatDate($category['created_at'], 'M j, Y'); ?>
                                        </p>
                                    </div>
                                    
                                    <div class="category-actions">
                                        <button type="button" 
                                                class="btn btn-sm btn-edit edit-category-btn" 
                                                data-id="<?php echo $category['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($category['name']); ?>"
                                                data-color="<?php echo $category['color']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        
                                        <?php if ($category['event_count'] == 0): ?>
                                            <a href="?action=delete&id=<?php echo $category['id']; ?>&token=<?php echo generateCSRFToken(); ?>" 
                                               class="btn btn-sm btn-delete"
                                               onclick="return confirm('Are you sure you want to delete this category?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        <?php else: ?>
                                            <span class="btn btn-sm btn-disabled" title="Cannot delete category with events">
                                                <i class="fas fa-lock"></i> In Use
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Category Modal -->
    <div id="editCategoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Category</h3>
                <span class="close">&times;</span>
            </div>
            <form method="POST" action="" id="editCategoryForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="category_id" id="editCategoryId">
                
                <div class="form-group">
                    <label for="editName">
                        <i class="fas fa-tag"></i> Category Name *
                    </label>
                    <input 
                        type="text" 
                        id="editName" 
                        name="name" 
                        required 
                        maxlength="50"
                        class="form-control"
                        placeholder="Enter category name"
                    >
                </div>
                
                <div class="form-group">
                    <label for="editColor">
                        <i class="fas fa-palette"></i> Color
                    </label>
                    <input 
                        type="color" 
                        id="editColor" 
                        name="color" 
                        class="form-control color-input"
                    >
                </div>
                
                <div class="modal-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Category
                    </button>
                    <button type="button" class="btn btn-secondary close-modal">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('editCategoryModal');
            const editButtons = document.querySelectorAll('.edit-category-btn');
            const closeButtons = document.querySelectorAll('.close, .close-modal');
            
            // Open edit modal
            editButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const name = this.dataset.name;
                    const color = this.dataset.color;
                    
                    document.getElementById('editCategoryId').value = id;
                    document.getElementById('editName').value = name;
                    document.getElementById('editColor').value = color;
                    
                    modal.style.display = 'block';
                    document.getElementById('editName').focus();
                });
            });
            
            // Close modal
            closeButtons.forEach(button => {
                button.addEventListener('click', function() {
                    modal.style.display = 'none';
                });
            });
            
            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
            
            // Auto-focus on name field
            document.getElementById('name').focus();
        });
    </script>
</body>
</html>

