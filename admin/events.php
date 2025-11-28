<?php
/**
 * Events Management Page
 * School Event Calendar CMS
 */

require_once '../includes/config.php';

// Require login
requireLogin();

$error = '';
$success = '';

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (!validateCSRFToken($_GET['token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $eventId = (int)$_GET['id'];
        
        try {
            // Check if event exists and belongs to current admin or admin has permission
            $stmt = $pdo->prepare("SELECT title FROM events WHERE id = ?");
            $stmt->execute([$eventId]);
            $event = $stmt->fetch();
            
            if ($event) {
                // Soft delete - mark as inactive
                $stmt = $pdo->prepare("UPDATE events SET is_active = 0 WHERE id = ?");
                if ($stmt->execute([$eventId])) {
                    $success = "Event '{$event['title']}' has been deleted successfully.";
                    logError("Event deleted: {$event['title']} by " . $_SESSION['admin_username']);
                } else {
                    $error = 'Failed to delete event.';
                }
            } else {
                $error = 'Event not found.';
            }
        } catch (PDOException $e) {
            logError("Delete event error: " . $e->getMessage());
            $error = 'A system error occurred while deleting the event.';
        }
    }
}

// Pagination and filtering
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$search = sanitizeInput($_GET['search'] ?? '');
$categoryFilter = (int)($_GET['category'] ?? 0);
$dateFilter = $_GET['date_filter'] ?? 'all';

// Build query conditions
$conditions = ['e.is_active = 1'];
$params = [];

if (!empty($search)) {
    $conditions[] = '(e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)';
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($categoryFilter > 0) {
    $conditions[] = 'e.category_id = ?';
    $params[] = $categoryFilter;
}

switch ($dateFilter) {
    case 'today':
        $conditions[] = 'e.event_date = CURRENT_DATE()';
        break;
    case 'week':
        $conditions[] = 'e.event_date BETWEEN CURRENT_DATE() AND DATE_ADD(CURRENT_DATE(), INTERVAL 7 DAY)';
        break;
    case 'month':
        $conditions[] = 'MONTH(e.event_date) = MONTH(CURRENT_DATE()) AND YEAR(e.event_date) = YEAR(CURRENT_DATE())';
        break;
    case 'upcoming':
        $conditions[] = 'e.event_date >= CURRENT_DATE()';
        break;
    case 'past':
        $conditions[] = 'e.event_date < CURRENT_DATE()';
        break;
}

$whereClause = 'WHERE ' . implode(' AND ', $conditions);

try {
    // Get total count for pagination
    $countQuery = "
        SELECT COUNT(*) as total 
        FROM events e 
        LEFT JOIN event_categories c ON e.category_id = c.id 
        $whereClause
    ";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalEvents = $stmt->fetch()['total'];
    $totalPages = ceil($totalEvents / $limit);

    // Get events for current page
    $eventsQuery = "
        SELECT e.*, c.name as category_name, c.color as category_color,
               a.full_name as created_by_name
        FROM events e 
        LEFT JOIN event_categories c ON e.category_id = c.id 
        LEFT JOIN administrators a ON e.created_by = a.id
        $whereClause
        ORDER BY e.event_date DESC, e.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $pdo->prepare($eventsQuery);
    $stmt->execute($params);
    $events = $stmt->fetchAll();

    // Get categories for filter dropdown
    $stmt = $pdo->query("SELECT * FROM event_categories ORDER BY name");
    $categories = $stmt->fetchAll();

} catch (PDOException $e) {
    logError("Events page error: " . $e->getMessage());
    $events = [];
    $categories = [];
    $totalEvents = 0;
    $totalPages = 1;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="admin-page">
    <div class="admin-container">
        <!-- Admin Header -->
        <header class="admin-header">
            <div class="admin-header-content">
                <h1><i class="fas fa-calendar-check"></i> Manage Events</h1>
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
                <li><a href="events.php" class="active"><i class="fas fa-calendar-plus"></i> Manage Events</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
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

            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <h2><i class="fas fa-list"></i> All Events (<?php echo $totalEvents; ?>)</h2>
                </div>
                <div class="page-actions">
                    <a href="add-event.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Event
                    </a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <input 
                            type="text" 
                            name="search" 
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Search events..."
                            class="form-control"
                        >
                    </div>
                    
                    <div class="filter-group">
                        <select name="category" class="form-control">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option 
                                    value="<?php echo $category['id']; ?>"
                                    <?php echo $categoryFilter == $category['id'] ? 'selected' : ''; ?>
                                >
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="date_filter" class="form-control">
                            <option value="all" <?php echo $dateFilter === 'all' ? 'selected' : ''; ?>>All Dates</option>
                            <option value="today" <?php echo $dateFilter === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="week" <?php echo $dateFilter === 'week' ? 'selected' : ''; ?>>Next 7 Days</option>
                            <option value="month" <?php echo $dateFilter === 'month' ? 'selected' : ''; ?>>This Month</option>
                            <option value="upcoming" <?php echo $dateFilter === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                            <option value="past" <?php echo $dateFilter === 'past' ? 'selected' : ''; ?>>Past Events</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-secondary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="events.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>

            <!-- Events Table -->
            <div class="table-container">
                <?php if (empty($events)): ?>
                    <div class="no-data">
                        <i class="fas fa-calendar-times"></i>
                        <h3>No events found</h3>
                        <p>No events match your current filters.</p>
                        <a href="add-event.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Your First Event
                        </a>
                    </div>
                <?php else: ?>
                    <table class="events-table">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Date & Time</th>
                                <th>Location</th>
                                <th>Category</th>
                                <th>Created By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                                <tr>
                                    <td>
                                        <div class="event-title">
                                            <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                            <?php if ($event['description']): ?>
                                                <div class="event-description">
                                                    <?php echo htmlspecialchars(substr($event['description'], 0, 100)); ?>
                                                    <?php if (strlen($event['description']) > 100): ?>...<?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="event-datetime">
                                            <div class="event-date">
                                                <i class="fas fa-calendar"></i>
                                                <?php echo formatDate($event['event_date']); ?>
                                            </div>
                                            <?php if ($event['start_time']): ?>
                                                <div class="event-time">
                                                    <i class="fas fa-clock"></i>
                                                    <?php echo formatTime($event['start_time']); ?>
                                                    <?php if ($event['end_time']): ?>
                                                        - <?php echo formatTime($event['end_time']); ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($event['location']): ?>
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?php echo htmlspecialchars($event['location']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">No location</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($event['category_name']): ?>
                                            <span class="event-category" style="background-color: <?php echo $event['category_color']; ?>">
                                                <?php echo htmlspecialchars($event['category_name']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">Uncategorized</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($event['created_by_name']); ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-event.php?id=<?php echo $event['id']; ?>" 
                                               class="btn btn-sm btn-edit" 
                                               title="Edit Event">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?action=delete&id=<?php echo $event['id']; ?>&token=<?php echo generateCSRFToken(); ?>" 
                                               class="btn btn-sm btn-delete" 
                                               title="Delete Event"
                                               onclick="return confirm('Are you sure you want to delete this event?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php
                            $queryParams = $_GET;
                            unset($queryParams['page']);
                            $baseUrl = '?' . http_build_query($queryParams);
                            $baseUrl = $baseUrl === '?' ? '?' : $baseUrl . '&';
                            ?>
                            
                            <?php if ($page > 1): ?>
                                <a href="<?php echo $baseUrl; ?>page=<?php echo $page - 1; ?>" class="btn btn-pagination">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            <?php endif; ?>
                            
                            <span class="pagination-info">
                                Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                            </span>
                            
                            <?php if ($page < $totalPages): ?>
                                <a href="<?php echo $baseUrl; ?>page=<?php echo $page + 1; ?>" class="btn btn-pagination">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../js/admin.js"></script>
</body>
</html>

