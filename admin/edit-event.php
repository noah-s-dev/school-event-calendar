<?php
/**
 * Edit Event Page
 * School Event Calendar CMS
 */

require_once '../includes/config.php';

// Require login
requireLogin();

$error = '';
$success = '';
$event = null;

// Get event ID
$eventId = (int)($_GET['id'] ?? 0);

if ($eventId <= 0) {
    header('Location: events.php');
    exit();
}

// Fetch event data
try {
    $stmt = $pdo->prepare("
        SELECT e.*, c.name as category_name 
        FROM events e 
        LEFT JOIN event_categories c ON e.category_id = c.id 
        WHERE e.id = ? AND e.is_active = 1
    ");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
    
    if (!$event) {
        header('Location: events.php');
        exit();
    }
} catch (PDOException $e) {
    logError("Error fetching event: " . $e->getMessage());
    header('Location: events.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $title = sanitizeInput($_POST['title'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $eventDate = $_POST['event_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $location = sanitizeInput($_POST['location'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        
        // Validation
        if (empty($title)) {
            $error = 'Event title is required.';
        } elseif (empty($eventDate)) {
            $error = 'Event date is required.';
        } elseif (!empty($startTime) && !empty($endTime) && $startTime >= $endTime) {
            $error = 'End time must be after start time.';
        } else {
            try {
                // Validate date
                $dateObj = DateTime::createFromFormat('Y-m-d', $eventDate);
                if (!$dateObj || $dateObj->format('Y-m-d') !== $eventDate) {
                    $error = 'Invalid date format.';
                } else {
                    // Update event
                    $stmt = $pdo->prepare("
                        UPDATE events 
                        SET title = ?, description = ?, event_date = ?, start_time = ?, end_time = ?, 
                            location = ?, category_id = ?, updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    
                    $startTimeValue = !empty($startTime) ? $startTime : null;
                    $endTimeValue = !empty($endTime) ? $endTime : null;
                    $categoryIdValue = $categoryId > 0 ? $categoryId : null;
                    
                    if ($stmt->execute([$title, $description, $eventDate, $startTimeValue, $endTimeValue, $location, $categoryIdValue, $eventId])) {
                        $success = 'Event updated successfully!';
                        
                        // Update local event data
                        $event['title'] = $title;
                        $event['description'] = $description;
                        $event['event_date'] = $eventDate;
                        $event['start_time'] = $startTimeValue;
                        $event['end_time'] = $endTimeValue;
                        $event['location'] = $location;
                        $event['category_id'] = $categoryIdValue;
                        
                        // Log event update
                        logError("Event updated: $title by " . $_SESSION['admin_username']);
                    } else {
                        $error = 'Failed to update event. Please try again.';
                    }
                }
            } catch (PDOException $e) {
                logError("Edit event error: " . $e->getMessage());
                $error = 'A system error occurred. Please try again later.';
            }
        }
    }
}

// Get categories for dropdown
try {
    $stmt = $pdo->query("SELECT * FROM event_categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    logError("Error fetching categories: " . $e->getMessage());
    $categories = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="admin-page">
    <div class="admin-container">
        <!-- Admin Header -->
        <header class="admin-header">
            <div class="admin-header-content">
                <h1><i class="fas fa-edit"></i> Edit Event</h1>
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
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="../index.php" target="_blank"><i class="fas fa-eye"></i> View Calendar</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="form-container">
                <div class="form-header">
                    <h2><i class="fas fa-edit"></i> Edit Event: <?php echo htmlspecialchars($event['title']); ?></h2>
                    <a href="events.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Events
                    </a>
                </div>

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

                <form method="POST" action="" class="event-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="title">
                                <i class="fas fa-heading"></i> Event Title *
                            </label>
                            <input 
                                type="text" 
                                id="title" 
                                name="title" 
                                value="<?php echo htmlspecialchars($event['title']); ?>"
                                required 
                                maxlength="200"
                                class="form-control"
                                placeholder="Enter event title"
                            >
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="event_date">
                                <i class="fas fa-calendar"></i> Event Date *
                            </label>
                            <input 
                                type="date" 
                                id="event_date" 
                                name="event_date" 
                                value="<?php echo $event['event_date']; ?>"
                                required 
                                class="form-control"
                            >
                        </div>

                        <div class="form-group">
                            <label for="category_id">
                                <i class="fas fa-tag"></i> Category
                            </label>
                            <select id="category_id" name="category_id" class="form-control">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option 
                                        value="<?php echo $category['id']; ?>"
                                        <?php echo ($event['category_id'] == $category['id']) ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_time">
                                <i class="fas fa-clock"></i> Start Time
                            </label>
                            <input 
                                type="time" 
                                id="start_time" 
                                name="start_time" 
                                value="<?php echo $event['start_time']; ?>"
                                class="form-control"
                            >
                        </div>

                        <div class="form-group">
                            <label for="end_time">
                                <i class="fas fa-clock"></i> End Time
                            </label>
                            <input 
                                type="time" 
                                id="end_time" 
                                name="end_time" 
                                value="<?php echo $event['end_time']; ?>"
                                class="form-control"
                            >
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="location">
                                <i class="fas fa-map-marker-alt"></i> Location
                            </label>
                            <input 
                                type="text" 
                                id="location" 
                                name="location" 
                                value="<?php echo htmlspecialchars($event['location']); ?>"
                                maxlength="200"
                                class="form-control"
                                placeholder="Enter event location"
                            >
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="description">
                                <i class="fas fa-align-left"></i> Description
                            </label>
                            <textarea 
                                id="description" 
                                name="description" 
                                rows="4"
                                class="form-control"
                                placeholder="Enter event description"
                            ><?php echo htmlspecialchars($event['description']); ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Event
                        </button>
                        <a href="events.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <a href="?action=delete&id=<?php echo $event['id']; ?>&token=<?php echo generateCSRFToken(); ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('Are you sure you want to delete this event?')">
                            <i class="fas fa-trash"></i> Delete Event
                        </a>
                    </div>
                </form>

                <!-- Event Information -->
                <div class="event-info-box">
                    <h3><i class="fas fa-info-circle"></i> Event Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Created:</strong> 
                            <?php echo formatDate($event['created_at'], 'M j, Y g:i A'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Last Updated:</strong> 
                            <?php echo formatDate($event['updated_at'], 'M j, Y g:i A'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Event ID:</strong> 
                            #<?php echo $event['id']; ?>
                        </div>
                        <div class="info-item">
                            <strong>Status:</strong> 
                            <span class="status-active">Active</span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus on title field
            document.getElementById('title').focus();
            
            // Time validation
            const startTime = document.getElementById('start_time');
            const endTime = document.getElementById('end_time');
            
            function validateTimes() {
                if (startTime.value && endTime.value) {
                    if (startTime.value >= endTime.value) {
                        endTime.setCustomValidity('End time must be after start time');
                    } else {
                        endTime.setCustomValidity('');
                    }
                } else {
                    endTime.setCustomValidity('');
                }
            }
            
            startTime.addEventListener('change', validateTimes);
            endTime.addEventListener('change', validateTimes);
        });
    </script>
</body>
</html>

