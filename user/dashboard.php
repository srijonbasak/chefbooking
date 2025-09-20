<?php
require_once '../includes/db.php';
require_once '../includes/header.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: /project/user/login.php');
    exit();
}

// Fetch all specializations for the search dropdown
$specializations = [];
$spec_result = $conn->query("SELECT * FROM specializations");
while ($row = $spec_result->fetch_assoc()) {
    $specializations[] = $row;
}

// Get selected specialization from GET
$selected_spec = isset($_GET['specialization']) ? intval($_GET['specialization']) : 0;

// Fetch all chefs, optionally filtered by specialization
if ($selected_spec > 0) {
    $sql = "SELECT c.chef_id, u.name, c.experience_years, c.availability, c.profile_description, c.rating FROM chefs c JOIN users u ON c.user_id = u.user_id JOIN chef_specialization cs ON c.chef_id = cs.chef_id WHERE cs.specialization_id = $selected_spec";
} else {
    $sql = "SELECT c.chef_id, u.name, c.experience_years, c.availability, c.profile_description, c.rating FROM chefs c JOIN users u ON c.user_id = u.user_id";
}
$result = $conn->query($sql);

// Fetch user's bookings
$user_id = $_SESSION['user_id'];
$customer_res = $conn->query("SELECT customer_id FROM customers WHERE user_id = $user_id");
$customer_id = ($row = $customer_res->fetch_assoc()) ? $row['customer_id'] : 0;
$bookings = [];
if ($customer_id) {
    $booking_sql = "SELECT b.*, u.name AS chef_name FROM bookings b JOIN chefs c ON b.chef_id = c.chef_id JOIN users u ON c.user_id = u.user_id WHERE b.customer_id = $customer_id ORDER BY b.start_date DESC";
    $bookings_res = $conn->query($booking_sql);
    while ($row = $bookings_res->fetch_assoc()) {
        // Check if feedback exists for this booking
        $feedback_res = $conn->query("SELECT feedback_id FROM feedback WHERE booking_id = " . $row['booking_id']);
        $row['feedback_exists'] = ($feedback_res->num_rows > 0);
        $bookings[] = $row;
    }
}
?>

<div class="dashboard-header">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_id']); ?>!</h1>
    <p>Browse available chefs and book your favorite!</p>
    <form method="get" style="margin-bottom: 1rem;">
        <label for="specialization">Filter by Specialization:</label>
        <select name="specialization" id="specialization" onchange="this.form.submit()">
            <option value="0">All Specializations</option>
            <?php foreach ($specializations as $spec): ?>
                <option value="<?php echo $spec['specialization_id']; ?>" <?php if ($selected_spec == $spec['specialization_id']) echo 'selected'; ?>><?php echo htmlspecialchars($spec['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit">Search</button></noscript>
    </form>
</div>

<div class="dashboard-grid">
    <?php while ($chef = $result->fetch_assoc()): ?>
        <?php
        // Fetch specializations for this chef
        $chef_specs = [];
        $spec_result = $conn->query("SELECT s.name FROM chef_specialization cs JOIN specializations s ON cs.specialization_id = s.specialization_id WHERE cs.chef_id = " . $chef['chef_id']);
        while ($row = $spec_result->fetch_assoc()) {
            $chef_specs[] = $row['name'];
        }
        ?>
        <div class="dashboard-card">
            <h3><?php echo htmlspecialchars($chef['name']); ?></h3>
            <p><strong>Experience:</strong> <?php echo $chef['experience_years']; ?> years</p>
            <p><strong>Availability:</strong> <?php echo htmlspecialchars($chef['availability']); ?></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($chef['profile_description']); ?></p>
            <p><strong>Rating:</strong> <?php echo $chef['rating']; ?>/5</p>
            <p><strong>Specializations:</strong> <?php echo $chef_specs ? htmlspecialchars(implode(', ', $chef_specs)) : 'None'; ?></p>
            <form action="book.php" method="get">
                <input type="hidden" name="chef_id" value="<?php echo $chef['chef_id']; ?>">
                <button type="submit" class="btn btn-primary">Book Chef</button>
            </form>
        </div>
    <?php endwhile; ?>
</div>

<div class="dashboard-card" style="margin-top:2rem;">
    <h3>My Bookings</h3>
    <?php if (count($bookings) > 0): ?>
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <th>Chef</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Total Payment</th>
                <th>Feedback</th>
            </tr>
            <?php foreach ($bookings as $booking): ?>
            <tr>
                <td><?php echo htmlspecialchars($booking['chef_name']); ?></td>
                <td><?php echo htmlspecialchars($booking['start_date']); ?></td>
                <td><?php echo htmlspecialchars($booking['end_date']); ?></td>
                <td><?php echo htmlspecialchars($booking['status']); ?></td>
                <td><?php echo htmlspecialchars($booking['total_payment']); ?></td>
                <td>
                    <?php if ($booking['status'] === 'completed' && !$booking['feedback_exists']): ?>
                        <a href="feedback.php?booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-small">Leave Feedback</a>
                    <?php elseif ($booking['status'] === 'completed' && $booking['feedback_exists']): ?>
                        Feedback submitted
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No bookings found.</p>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?> 