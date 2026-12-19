<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once dirname(__DIR__, 2) . '/includes/db.php';

$userName = htmlspecialchars($_SESSION['name'], ENT_QUOTES, 'UTF-8');
$userId = $_SESSION['user_id'];


$filterCategory = isset($_GET['category']) ? $_GET['category'] : 'all';
$filterDate = isset($_GET['date']) ? $_GET['date'] : 'all';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'date_asc';


$categoriesQuery = "SELECT DISTINCT category FROM events WHERE category IS NOT NULL AND category != '' ORDER BY category";
$categoriesResult = mysqli_query($conn, $categoriesQuery);
$categories = array();
while ($row = mysqli_fetch_assoc($categoriesResult)) {
    $categories[] = $row['category'];
}


$query = "
    SELECT
        e.event_id,
        e.title,
        e.description,
        e.date,
        e.venue,
        e.price,
        e.available_tickets,
        e.total_tickets,
        e.category,
        e.image
    FROM events e
    WHERE e.available_tickets > 0
    AND e.date > NOW()
";

if ($filterCategory !== 'all') {
    $query .= " AND e.category = '" . mysqli_real_escape_string($conn, $filterCategory) . "'";
}

if ($filterDate === 'today') {
    $query .= " AND DATE(e.date) = CURDATE()";
} elseif ($filterDate === 'week') {
    $query .= " AND e.date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)";
} elseif ($filterDate === 'month') {
    $query .= " AND e.date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)";
}

if (!empty($searchQuery)) {
    $searchEscaped = mysqli_real_escape_string($conn, $searchQuery);
    $query .= " AND (e.title LIKE '%$searchEscaped%' OR e.venue LIKE '%$searchEscaped%' OR e.description LIKE '%$searchEscaped%')";
}

switch ($sortBy) {
    case 'date_asc':
        $query .= " ORDER BY e.date ASC";
        break;
    case 'date_desc':
        $query .= " ORDER BY e.date DESC";
        break;
    case 'price_asc':
        $query .= " ORDER BY e.price ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY e.price DESC";
        break;
    case 'popular':
        $query .= " ORDER BY (e.total_tickets - e.available_tickets) DESC";
        break;
    default:
        $query .= " ORDER BY e.date ASC";
}

$result = mysqli_query($conn, $query);
$events = array();
while ($row = mysqli_fetch_assoc($result)) {
    $events[] = $row;
}

function getEventIcon($title, $category = '') {
    $text = strtolower($title . ' ' . $category);
    if (strpos($text, 'music') !== false || strpos($text, 'concert') !== false) return '🎵';
    if (strpos($text, 'theater') !== false || strpos($text, 'musical') !== false) return '🎭';
    if (strpos($text, 'sport') !== false || strpos($text, 'basketball') !== false || strpos($text, 'football') !== false) return '⚽';
    if (strpos($text, 'comedy') !== false) return '😂';
    if (strpos($text, 'conference') !== false || strpos($text, 'seminar') !== false) return '📚';
    if (strpos($text, 'food') !== false || strpos($text, 'festival') !== false) return '🎪';
    return '🎟️';
}

function getCategoryBadge($category) {
    if (empty($category)) return '';
    return '<span class="category-badge">' . htmlspecialchars($category) . '</span>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Tickets - Event Sphere</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f5f5f5;
    display: flex;
    min-height: 100vh;
}


.sidebar {
    width: 250px;
    background: #2c3e50;
    color: white;
    padding: 2rem 0;
    position: fixed;
    height: 100vh;
    overflow-y: auto;
}

.sidebar-header {
    padding: 0 1.5rem;
    margin-bottom: 2rem;
}

.sidebar-header h1 {
    font-size: 1.3rem;
    margin-bottom: 0.5rem;
    color: white;
}

.sidebar-header p {
    font-size: 0.85rem;
    color: #bdc3c7;
}

.logo {
    color: white;
    text-decoration: none;
    display: block;
}

.sidebar-menu {
    list-style: none;
}

.sidebar-menu li {
    margin-bottom: 0.5rem;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
    color: white;
    text-decoration: none;
    transition: all 0.3s;
    border-left: 4px solid transparent;
}

.nav-item:hover {
    background: #34495e;
    border-left-color: #3498db;
}

.nav-item.active {
    background: #34495e;
    border-left-color: #3498db;
}

.logout-btn {
    margin-top: 2rem;
    padding: 0 1.5rem;
}

.logout-btn .nav-item {
    display: block;
    padding: 0.75rem 1rem;
    background: #e74c3c;
    text-align: center;
    border-radius: 5px;
    border-left: none;
}

.logout-btn .nav-item:hover {
    background: #c0392b;
}


.main-content {
    margin-left: 250px;
    flex: 1;
    padding: 2rem;
}


.page-header {
    margin-bottom: 2rem;
}

.page-header h2 {
    color: #2c3e50;
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
}

.page-header p {
    color: #7f8c8d;
}


.filter-section {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    margin-bottom: 2rem;
}

.filter-top {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.search-box {
    flex: 1;
    min-width: 250px;
}

.search-box input {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 0.95rem;
    transition: border-color 0.3s;
}

.search-box input:focus {
    outline: none;
    border-color: #3498db;
}

.filter-row {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.filter-group {
    flex: 1;
    min-width: 180px;
}

.filter-group label {
    display: block;
    color: #7f8c8d;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.filter-group select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 0.95rem;
    transition: border-color 0.3s;
}

.filter-group select:focus {
    outline: none;
    border-color: #3498db;
}

.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s;
    font-size: 0.95rem;
    font-weight: 600;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-primary:hover {
    background: #2980b9;
}

.clear-btn {
    background: #ecf0f1;
    color: #2c3e50;
}

.clear-btn:hover {
    background: #bdc3c7;
}


.events-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 1.5rem;
}

.event-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: all 0.3s;
    cursor: pointer;
}

.event-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.event-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.event-image-placeholder {
    width: 100%;
    height: 200px;
    background: linear-gradient(135deg, #3498db, #2c3e50);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
}

.event-content {
    padding: 1.5rem;
}

.event-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 1rem;
}

.event-title {
    font-size: 1.3rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

.category-badge {
    padding: 0.3rem 0.75rem;
    background: #3498db;
    color: white;
    border-radius: 5px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.event-description {
    color: #7f8c8d;
    font-size: 0.95rem;
    line-height: 1.5;
    margin-bottom: 1rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.event-details {
    margin-bottom: 1rem;
}

.detail-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.detail-row strong {
    color: #2c3e50;
}

.event-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1rem;
    border-top: 1px solid #ecf0f1;
}

.event-price {
    font-size: 1.5rem;
    font-weight: 700;
    color: #3498db;
}

.price-label {
    font-size: 0.8rem;
    color: #95a5a6;
}

.book-btn {
    padding: 0.75rem 1.5rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    display: inline-block;
}

.book-btn:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.tickets-remaining {
    font-size: 0.8rem;
    color: #f39c12;
    margin-top: 0.5rem;
}

.tickets-remaining.low {
    color: #e74c3c;
    font-weight: 600;
}


.empty-state {
    text-align: center;
    padding: 5rem 2rem;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.empty-icon {
    font-size: 5rem;
    margin-bottom: 1.5rem;
}

.empty-state h3 {
    color: #2c3e50;
    margin-bottom: 1rem;
    font-size: 1.5rem;
}

.empty-state p {
    color: #7f8c8d;
    margin-bottom: 1.5rem;
}


@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main-content {
        margin-left: 0;
        width: 100%;
        padding: 1.5rem;
    }

    .events-container {
        grid-template-columns: 1fr;
    }

    .filter-top {
        flex-direction: column;
    }
}
</style>

</head>
<body>

<?php $activeSidebar = 'book-ticket'; include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <h2> Book Event Tickets</h2>
        <p>Browse and book tickets for upcoming events</p>
    </div>


    <div class="filter-section">
        <form method="GET" action="book-ticket.php">














































    <?php if (empty($events)): ?>
        <div class="empty-state">
                <h3>No Events Found</h3>
            <p>There are no upcoming events matching your criteria. Try adjusting your filters or check back later.</p>
            <a href="book-ticket.php" class="btn btn-primary">View All Events</a>
        </div>
    <?php else: ?>
        <div class="events-container">
            <?php foreach ($events as $event): ?>
                <div class="event-card" onclick="location.href='event_details.php?id=<?php echo $event['event_id']; ?>'">
                    <?php if (!empty($event['image']) && file_exists(PROJECT_ROOT . '/' . ltrim($event['image'], '/\\'))): ?>
                        <img src="<?php echo htmlspecialchars($event['image']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" class="event-image">
                    <?php else: ?>
                        <div class="event-image-placeholder">
                            <?php echo getEventIcon($event['title'], isset($event['category']) ? $event['category'] : ''); ?>
                        </div>
                    <?php endif; ?>

                    <div class="event-content">
                        <div class="event-header">
                            <div>
                                <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                                <?php echo getCategoryBadge($event['category']); ?>
                            </div>
                        </div>

                        <?php if (!empty($event['description'])): ?>
                            <div class="event-description">
                                <?php echo htmlspecialchars($event['description']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="event-details">
                            <div class="detail-row">
                                📅 <strong><?php echo date('l, M d, Y', strtotime($event['date'])); ?></strong>
                            </div>
                            <div class="detail-row">
                                🕐 <strong><?php echo date('h:i A', strtotime($event['date'])); ?></strong>
                            </div>
                            <div class="detail-row">
                                📍 <?php echo htmlspecialchars($event['venue']); ?>
                            </div>
                            <div class="detail-row">
                                🎫 <?php echo $event['available_tickets']; ?> / <?php echo $event['total_tickets']; ?> tickets available
                            </div>
                        </div>

                        <div class="event-footer">
                            <div>
                                <div class="event-price">Rs <?php echo number_format($event['price'], 2); ?></div>
                                <div class="price-label">per ticket</div>
                                <?php
                                $percentRemaining = ($event['available_tickets'] / $event['total_tickets']) * 100;
                                if ($percentRemaining <= 20):
                                ?>
                                    <div class="tickets-remaining <?php echo $percentRemaining <= 10 ? 'low' : ''; ?>">
                                        ⚠️ Only <?php echo $event['available_tickets']; ?> left!
                                    </div>
                                <?php endif; ?>
                            </div>
                            <a href="event_details.php?id=<?php echo $event['event_id']; ?>" class="book-btn" onclick="event.stopPropagation()">
                                Book Now
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

</body>
</html>