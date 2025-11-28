<?php

/**
 * Main Index Page - School Event Calendar
 * Public calendar view for students and parents
 */

require_once 'includes/config.php';

// Get current month and year from URL parameters
$currentMonth = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$currentYear = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Validate month and year
if ($currentMonth < 1 || $currentMonth > 12) $currentMonth = date('n');
if ($currentYear < 2020 || $currentYear > 2030) $currentYear = date('Y');

// Get events for the current month
try {
    $stmt = $pdo->prepare("
        SELECT e.*, c.name as category_name, c.color as category_color 
        FROM events e 
        LEFT JOIN event_categories c ON e.category_id = c.id 
        WHERE MONTH(e.event_date) = ? AND YEAR(e.event_date) = ? AND e.is_active = 1
        ORDER BY e.event_date, e.start_time
    ");
    $stmt->execute([$currentMonth, $currentYear]);
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    logError("Error fetching events: " . $e->getMessage());
    $events = [];
}

// Organize events by date
$eventsByDate = [];
foreach ($events as $event) {
    $date = date('j', strtotime($event['event_date']));
    $eventsByDate[$date][] = $event;
}

// Calendar navigation
$prevMonth = $currentMonth - 1;
$prevYear = $currentYear;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear--;
}

$nextMonth = $currentMonth + 1;
$nextYear = $currentYear;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}

$monthName = date('F', mktime(0, 0, 0, $currentMonth, 1, $currentYear));
$daysInMonth = date('t', mktime(0, 0, 0, $currentMonth, 1, $currentYear));
$firstDayOfWeek = date('w', mktime(0, 0, 0, $currentMonth, 1, $currentYear));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $monthName . ' ' . $currentYear; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <h1><i class="fas fa-calendar-alt"></i> <?php echo APP_NAME; ?></h1>
                <div class="header-actions">
                    <a href="admin/login.php" class="btn btn-admin">
                        <i class="fas fa-user-shield"></i> Admin Login
                    </a>
                </div>
            </div>
        </header>

        <main class="main-content">
            <!-- Calendar Navigation -->
            <div class="calendar-nav">
                <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" class="nav-btn">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
                <h2 class="current-month"><?php echo $monthName . ' ' . $currentYear; ?></h2>
                <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" class="nav-btn">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
            </div>

            <!-- Search and Filter Section -->
            <div class="search-filter">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search events..." class="search-input">
                    <button type="button" id="searchBtn" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <div class="filter-box">
                    <select id="categoryFilter" class="filter-select">
                        <option value="">All Categories</option>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT * FROM event_categories ORDER BY name");
                            while ($category = $stmt->fetch()) {
                                echo "<option value='{$category['id']}'>{$category['name']}</option>";
                            }
                        } catch (PDOException $e) {
                            logError("Error fetching categories: " . $e->getMessage());
                        }
                        ?>
                    </select>
                </div>
            </div>

            <!-- Calendar Grid -->
            <div class="calendar-container">
                <div class="calendar-grid">
                    <!-- Day headers -->
                    <div class="day-header">Sun</div>
                    <div class="day-header">Mon</div>
                    <div class="day-header">Tue</div>
                    <div class="day-header">Wed</div>
                    <div class="day-header">Thu</div>
                    <div class="day-header">Fri</div>
                    <div class="day-header">Sat</div>

                    <?php
                    // Empty cells for days before the first day of the month
                    for ($i = 0; $i < $firstDayOfWeek; $i++) {
                        echo '<div class="day-cell empty"></div>';
                    }

                    // Days of the month
                    for ($day = 1; $day <= $daysInMonth; $day++) {
                        $isToday = ($day == date('j') && $currentMonth == date('n') && $currentYear == date('Y'));
                        $hasEvents = isset($eventsByDate[$day]);

                        echo '<div class="day-cell' . ($isToday ? ' today' : '') . ($hasEvents ? ' has-events' : '') . '">';
                        echo '<div class="day-number">' . $day . '</div>';

                        if ($hasEvents) {
                            echo '<div class="events-list">';
                            foreach ($eventsByDate[$day] as $event) {
                                $eventClass = 'event-item';
                                if ($event['category_color']) {
                                    $eventClass .= ' category-' . $event['category_id'];
                                }
                                echo '<div class="' . $eventClass . '" data-event-id="' . $event['id'] . '" style="border-left-color: ' . ($event['category_color'] ?: '#6c757d') . '">';
                                echo '<div class="event-title">' . htmlspecialchars($event['title']) . '</div>';
                                if ($event['start_time']) {
                                    echo '<div class="event-time">' . formatTime($event['start_time']) . '</div>';
                                }
                                echo '</div>';
                            }
                            echo '</div>';
                        }

                        echo '</div>';
                    }
                    ?>
                </div>
            </div>

            <!-- Events List View (Mobile) -->
            <div class="events-list-mobile">
                <h3>Events in <?php echo $monthName . ' ' . $currentYear; ?></h3>
                <?php if (empty($events)): ?>
                    <p class="no-events">No events scheduled for this month.</p>
                <?php else: ?>
                    <div class="mobile-events">
                        <?php foreach ($events as $event): ?>
                            <div class="mobile-event-item" data-event-id="<?php echo $event['id']; ?>">
                                <div class="event-date">
                                    <?php echo formatDate($event['event_date'], 'M j'); ?>
                                </div>
                                <div class="event-details">
                                    <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                    <?php if ($event['start_time']): ?>
                                        <p class="event-time">
                                            <i class="fas fa-clock"></i>
                                            <?php echo formatTime($event['start_time']); ?>
                                            <?php if ($event['end_time']): ?>
                                                - <?php echo formatTime($event['end_time']); ?>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($event['location']): ?>
                                        <p class="event-location">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?php echo htmlspecialchars($event['location']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($event['category_name']): ?>
                                        <span class="event-category" style="background-color: <?php echo $event['category_color']; ?>">
                                            <?php echo htmlspecialchars($event['category_name']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <footer class="footer">
            <!-- Copyright Footer -->
            <div style="margin: 0 auto; text-align: center; margin-top: 20px;">
                <span class="text-dark">© 2025 . </span>
                <span class="text-dark">Developed by </span>
                <a href="https://rivertheme.com" target="_blank" rel="noopener" class="text-dark">RiverTheme</a>
            </div>
        </footer>
    </div>

    <!-- Event Details Modal -->
    <div id="eventModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div id="eventDetails"></div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>

</html>