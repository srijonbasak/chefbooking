<?php
require_once '../includes/db.php';
require_once '../includes/header.php';

// Check if user is logged in and is a chef
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'chef') {
    header("Location: /user/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$chef_id = null;
$res = $conn->query("SELECT chef_id FROM chefs WHERE user_id = $user_id");
if ($row = $res->fetch_assoc()) {
    $chef_id = $row['chef_id'];
} else {
    die('Chef profile not found.');
}

// Handle marking notifications as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $notification_id = (int)$_GET['mark_read'];
    $stmt = $conn->prepare("UPDATE notifications SET status = 'read' WHERE notification_id = ? AND chef_id = ?");
    $stmt->bind_param("ii", $notification_id, $chef_id);
    $stmt->execute();
    header("Location: notifications.php");
    exit();
}

// Fetch all notifications
$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE chef_id = ? 
    ORDER BY date DESC
");
$stmt->bind_param("i", $chef_id);
$stmt->execute();
$notifications = $stmt->get_result();

// Count unread notifications
$stmt = $conn->prepare("
    SELECT COUNT(*) as unread_count 
    FROM notifications 
    WHERE chef_id = ? AND status = 'unread'
");
$stmt->bind_param("i", $chef_id);
$stmt->execute();
$unread_count = $stmt->get_result()->fetch_assoc()['unread_count'];
?>

<div class="notifications-container">
    <div class="notifications-header">
        <h1>Notifications</h1>
        <?php if ($unread_count > 0): ?>
            <p class="unread-count"><?php echo $unread_count; ?> unread notification<?php echo $unread_count > 1 ? 's' : ''; ?></p>
        <?php endif; ?>
    </div>

    <div class="notifications-list">
        <?php if ($notifications->num_rows > 0): ?>
            <?php while ($notification = $notifications->fetch_assoc()): ?>
                <div class="notification-item <?php echo $notification['status'] === 'unread' ? 'unread' : ''; ?>">
                    <div class="notification-content">
                        <p class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                        <p class="notification-date"><?php echo date('F j, Y g:i A', strtotime($notification['date'])); ?></p>
                    </div>
                    <?php if ($notification['status'] === 'unread'): ?>
                        <a href="?mark_read=<?php echo $notification['notification_id']; ?>" class="btn btn-small">Mark as Read</a>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="no-notifications">No notifications yet</p>
        <?php endif; ?>
    </div>
</div>

<!-- Upcoming Bookings Section -->
<div class="dashboard-card">
    <h3>Upcoming Bookings</h3>
    <?php
    // Fetch upcoming bookings (same logic as dashboard.php)
    $stmt = $conn->prepare("
        SELECT b.*, u.name as customer_name, u.phone as customer_phone 
        FROM bookings b 
        JOIN customers c ON b.customer_id = c.customer_id 
        JOIN users u ON c.user_id = u.user_id 
        WHERE b.chef_id = ? AND b.start_date >= CURDATE() 
        ORDER BY b.start_date ASC
    ");
    $stmt->bind_param("i", $chef_id);
    $stmt->execute();
    $upcoming_bookings = $stmt->get_result();
    ?>
    <?php if ($upcoming_bookings->num_rows > 0): ?>
        <div class="bookings-list">
            <?php while ($booking = $upcoming_bookings->fetch_assoc()): ?>
                <div class="booking-item">
                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($booking['customer_name']); ?></p>
                    <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($booking['start_date'])); ?></p>
                    <p><strong>Status:</strong> <?php echo ucfirst($booking['status']); ?></p>
                    <form method="post" style="margin-top: 0.5rem;">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <select name="new_status" required>
                            <option value="pending" <?php if ($booking['status'] == 'pending') echo 'selected'; ?>>Pending</option>
                            <option value="confirmed" <?php if ($booking['status'] == 'confirmed') echo 'selected'; ?>>Confirmed</option>
                            <option value="completed" <?php if ($booking['status'] == 'completed') echo 'selected'; ?>>Completed</option>
                            <option value="cancelled" <?php if ($booking['status'] == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-small">Update Status</button>
                    </form>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p>No upcoming bookings</p>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?> 