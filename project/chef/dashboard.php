<?php
require_once '../includes/db.php';
require_once '../includes/header.php';

// Check if user is logged in and is a chef
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'chef') {
    header("Location: /user/login.php");
    exit();
}

// Get chef_id from chefs table for the logged-in user
$user_id = $_SESSION['user_id'];
$chef_id = null;
$res = $conn->query("SELECT chef_id FROM chefs WHERE user_id = $user_id");
if ($row = $res->fetch_assoc()) {
    $chef_id = $row['chef_id'];
} else {
    die('Chef profile not found.');
}

// Fetch chef's information
$stmt = $conn->prepare("
    SELECT u.*, c.experience_years, c.availability, c.profile_description, c.rating, c.chef_id 
    FROM users u 
    JOIN chefs c ON u.user_id = c.user_id 
    WHERE c.chef_id = ?
");
$stmt->bind_param("i", $chef_id);
$stmt->execute();
$chef = $stmt->get_result()->fetch_assoc();

// Fetch chef specializations
$chef_specs = [];
$spec_result = $conn->query("SELECT s.name FROM chef_specialization cs JOIN specializations s ON cs.specialization_id = s.specialization_id WHERE cs.chef_id = $chef_id");
while ($row = $spec_result->fetch_assoc()) {
    $chef_specs[] = $row['name'];
}

// Fetch upcoming bookings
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

// Fetch recent feedback
$stmt = $conn->prepare("
    SELECT f.*, u.name as customer_name 
    FROM feedback f 
    JOIN users u ON f.from_user_id = u.user_id 
    WHERE f.to_user_id = ? 
    ORDER BY f.date DESC 
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_feedback = $stmt->get_result();

// Fetch bookings for this chef
$sql = "SELECT b.*, u.name AS customer_name FROM bookings b JOIN customers c ON b.customer_id = c.customer_id JOIN users u ON c.user_id = u.user_id WHERE b.chef_id = $chef_id ORDER BY b.start_date DESC";
$result = $conn->query($sql);

// Handle status update
if (isset($_POST['update_status']) && isset($_POST['booking_id']) && isset($_POST['new_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $_POST['new_status'];
    $allowed_statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
    if (in_array($new_status, $allowed_statuses)) {
        $stmt = $conn->prepare("UPDATE bookings SET status=? WHERE booking_id=? AND chef_id=?");
        $stmt->bind_param('sii', $new_status, $booking_id, $chef_id);
        $stmt->execute();
    }
    // Refresh upcoming bookings after update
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
}
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Chef Dashboard</h1>
        <div class="profile-summary">
            <h2>Welcome, <?php echo htmlspecialchars($chef['name']); ?></h2>
            <p>Rating: <?php echo number_format($chef['rating'], 1); ?>/5.0</p>
            <p><strong>Experience:</strong> <?php echo $chef['experience_years']; ?> years</p>
            <p><strong>Availability:</strong> <?php echo nl2br(htmlspecialchars($chef['availability'])); ?></p>
            <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($chef['profile_description'])); ?></p>
            <p><strong>Specializations:</strong> <?php echo $chef_specs ? htmlspecialchars(implode(', ', $chef_specs)) : 'None'; ?></p>
            <a href="edit_profile.php" class="btn btn-secondary" style="margin-top: 1rem;">Edit Profile</a>
        </div>
    </div>

    <!-- Bookings -->
    <div class="dashboard-card bookings-wide">
        <h3>Bookings</h3>
        <?php if ($result->num_rows > 0): ?>
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <th>Customer</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Total Payment</th>
                    <th>Payment Amount</th>
                    <th>Payment Method</th>
                    <th>Company Cut</th>
                    <th>Chef Earned</th>
                    <th>Rating</th>
                    <th>Comment</th>
                </tr>
                <?php while ($booking = $result->fetch_assoc()): ?>
                <?php
                    // Default values
                    $amount = $method = $cut = $earned = $rating = $comment = '-';
                    if ($booking['status'] === 'completed') {
                        $pay_res = $conn->query("SELECT * FROM payments WHERE booking_id = " . $booking['booking_id']);
                        if ($pay = $pay_res->fetch_assoc()) {
                            $amount = '$' . htmlspecialchars($pay['amount']);
                            $method = htmlspecialchars($pay['payment_method']);
                            $cut = htmlspecialchars($pay['company_cut_percentage']) . '%';
                            $earned = '$' . htmlspecialchars($pay['chef_earned_amount']);
                        }
                        $fb_res = $conn->query("SELECT * FROM feedback WHERE booking_id = " . $booking['booking_id']);
                        if ($fb = $fb_res->fetch_assoc()) {
                            $rating = htmlspecialchars($fb['rating']) . '/5';
                            $comment = htmlspecialchars($fb['comment']);
                        }
                    }
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                    <td><?php echo htmlspecialchars($booking['start_date']); ?></td>
                    <td><?php echo htmlspecialchars($booking['end_date']); ?></td>
                    <td><?php echo htmlspecialchars($booking['status']); ?></td>
                    <td><?php echo htmlspecialchars($booking['total_payment']); ?></td>
                    <td><?php echo $amount; ?></td>
                    <td><?php echo $method; ?></td>
                    <td><?php echo $cut; ?></td>
                    <td><?php echo $earned; ?></td>
                    <td><?php echo $rating; ?></td>
                    <td><?php echo $comment; ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p>No bookings found.</p>
        <?php endif; ?>
    </div>

    <!-- Upcoming Bookings -->
    <div class="dashboard-card">
        <h3>Upcoming Bookings</h3>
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
</div>

<?php require_once '../includes/footer.php'; ?> 