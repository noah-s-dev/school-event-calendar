<?php

/**
 * Admin Dashboard
 * School Event Calendar CMS
 */

require_once '../includes/config.php';

// Require login
requireLogin();

// Get dashboard statistics
try {
    // Total events
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM events WHERE is_active = 1");
    $totalEvents = $stmt->fetch()['total'];

    // Events this month
    $stmt = $pdo->query("
        SELECT COUNT(*) as total 
        FROM events 
        WHERE MONTH(event_date) = MONTH(CURRENT_DATE()) 
        AND YEAR(event_date) = YEAR(CURRENT_DATE()) 
        AND is_active = 1
    ");
    $eventsThisMonth = $stmt->fetch()['total'];

    // Upcoming events (next 7 days)
    $stmt = $pdo->query("
        SELECT COUNT(*) as total 
        FROM events 
        WHERE event_date BETWEEN CURRENT_DATE() AND DATE_ADD(CURRENT_DATE(), INTERVAL 7 DAY)
        AND is_active = 1
    ");
    $upcomingEvents = $stmt->fetch()['total'];

    // Total categories
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM event_categories");
    $totalCategories = $stmt->fetch()['total'];

    // Recent events
    $stmt = $pdo->query("
        SELECT e.*, c.name as category_name, c.color as category_color
        FROM events e
        LEFT JOIN event_categories c ON e.category_id = c.id
        WHERE e.is_active = 1
        ORDER BY e.created_at DESC
        LIMIT 5
    ");
    $recentEvents = $stmt->fetchAll();

    // Upcoming events details
    $stmt = $pdo->query("
        SELECT e.*, c.name as category_name, c.color as category_color
        FROM events e
        LEFT JOIN event_categories c ON e.category_id = c.id
        WHERE e.event_date >= CURRENT_DATE() AND e.is_active = 1
        ORDER BY e.event_date, e.start_time
        LIMIT 10
    ");
    $upcomingEventsDetails = $stmt->fetchAll();
} catch (PDOException $e) {
    logError("Dashboard error: " . $e->getMessage());
    $totalEvents = $eventsThisMonth = $upcomingEvents = $totalCategories = 0;
    $recentEvents = $upcomingEventsDetails = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="admin-page">
    <div class="admin-container">
        <!-- Admin Header -->
        <header class="admin-header">
            <div class="admin-header-content">
                <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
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
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="events.php"><i class="fas fa-calendar-plus"></i> Manage Events</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="../index.php" target="_blank"><i class="fas fa-eye"></i> View Calendar</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalEvents; ?></h3>
                        <p>Total Events</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $eventsThisMonth; ?></h3>
                        <p>This Month</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $upcomingEvents; ?></h3>
                        <p>Next 7 Days</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalCategories; ?></h3>
                        <p>Categories</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                <div class="action-buttons">
                    <a href="add-event.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Event
                    </a>
                    <a href="events.php" class="btn btn-secondary">
                        <i class="fas fa-list"></i> View All Events
                    </a>
                    <a href="categories.php" class="btn btn-secondary">
                        <i class="fas fa-tags"></i> Manage Categories
                    </a>
                    <a href="../index.php" target="_blank" class="btn btn-outline">
                        <i class="fas fa-external-link-alt"></i> View Public Calendar
                    </a>
                </div>
            </div>

            <!-- Dashboard Content Grid -->
            <div class="dashboard-grid">
                <!-- Recent Events -->
                <div class="dashboard-section">
                    <h2><i class="fas fa-history"></i> Recent Events</h2>
                    <?php if (empty($recentEvents)): ?>
                        <p class="no-data">No events found.</p>
                    <?php else: ?>
                        <div class="events-list">
                            <?php foreach ($recentEvents as $event): ?>
                                <div class="event-item">
                                    <div class="event-info">
                                        <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                        <p class="event-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo formatDate($event['event_date']); ?>
                                            <?php if ($event['start_time']): ?>
                                                at <?php echo formatTime($event['start_time']); ?>
                                            <?php endif; ?>
                                        </p>
                                        <?php if ($event['location']): ?>
                                            <p class="event-location">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <?php echo htmlspecialchars($event['location']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="event-actions">
                                        <?php if ($event['category_name']): ?>
                                            <span class="event-category" style="background-color: <?php echo $event['category_color']; ?>">
                                                <?php echo htmlspecialchars($event['category_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <a href="edit-event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="section-footer">
                            <a href="events.php" class="btn btn-link">View All Events <i class="fas fa-arrow-right"></i></a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Upcoming Events -->
                <div class="dashboard-section">
                    <h2><i class="fas fa-calendar-alt"></i> Upcoming Events</h2>
                    <?php if (empty($upcomingEventsDetails)): ?>
                        <p class="no-data">No upcoming events.</p>
                    <?php else: ?>
                        <div class="events-list">
                            <?php foreach ($upcomingEventsDetails as $event): ?>
                                <div class="event-item">
                                    <div class="event-info">
                                        <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                        <p class="event-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo formatDate($event['event_date']); ?>
                                            <?php if ($event['start_time']): ?>
                                                at <?php echo formatTime($event['start_time']); ?>
                                            <?php endif; ?>
                                        </p>
                                        <?php if ($event['location']): ?>
                                            <p class="event-location">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <?php echo htmlspecialchars($event['location']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="event-actions">
                                        <?php if ($event['category_name']): ?>
                                            <span class="event-category" style="background-color: <?php echo $event['category_color']; ?>">
                                                <?php echo htmlspecialchars($event['category_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <a href="edit-event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
        <footer class="footer">
            <!-- Copyright Footer -->
            <div style="margin: 0 auto; text-align: center; margin-top: 15px;">
                <span class="text-dark">© 2025 . </span>
                <span class="text-dark">Developed by </span>
                <a href="https://rivertheme.com" target="_blank" rel="noopener" class="text-dark">RiverTheme</a>
            </div>
        </footer>
    </div>

    <script src="../js/admin.js"></script>
</body>

</html>