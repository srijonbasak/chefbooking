<?php
require_once '../includes/db.php';
require_once '../includes/header.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: /project/user/login.php');
    exit();
}

$customer_id = null;
// Get customer_id from customers table
$user_id = $_SESSION['user_id'];
$res = $conn->query("SELECT customer_id FROM customers WHERE user_id = $user_id");
if ($row = $res->fetch_assoc()) {
    $customer_id = $row['customer_id'];
} else {
    die('Customer profile not found.');
}

$chef_id = isset($_GET['chef_id']) ? intval($_GET['chef_id']) : 0;
if ($chef_id <= 0) {
    die('Invalid chef selected.');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $total_payment = floatval($_POST['total_payment']);
    $type = isset($_POST['type']) ? trim($_POST['type']) : 'private chef';
    $booking_kind = isset($_POST['booking_kind']) ? trim($_POST['booking_kind']) : 'Temporary';

    if ($start_date && $end_date && $total_payment > 0 && $type && $booking_kind) {
        $stmt = $conn->prepare("INSERT INTO bookings (customer_id, chef_id, start_date, end_date, status, total_payment, type, booking_kind) VALUES (?, ?, ?, ?, 'pending', ?, ?, ?)");
        $stmt->bind_param('iissdss', $customer_id, $chef_id, $start_date, $end_date, $total_payment, $type, $booking_kind);
        if ($stmt->execute()) {
            $success = 'Booking request sent successfully!';
        } else {
            $error = 'Failed to book chef. Please try again.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}

// Fetch chef info for display
$chef_sql = "SELECT u.name, c.experience_years, c.availability, c.profile_description, c.rating FROM chefs c JOIN users u ON c.user_id = u.user_id WHERE c.chef_id = $chef_id";
$chef_result = $conn->query($chef_sql);
$chef = $chef_result->fetch_assoc();
?>

<div class="dashboard-header">
    <h1>Book Chef: <?php echo htmlspecialchars($chef['name']); ?></h1>
    <?php if ($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?php echo $success; ?></div><?php endif; ?>
</div>

<div class="login-container">
    <form method="post">
        <div class="form-group">
            <label for="start_date">Start Date:</label>
            <input type="date" id="start_date" name="start_date" required>
        </div>
        <div class="form-group">
            <label for="end_date">End Date:</label>
            <input type="date" id="end_date" name="end_date" required>
        </div>
        <div class="form-group">
            <label for="total_payment">Total Payment (USD):</label>
            <input type="number" id="total_payment" name="total_payment" min="1" step="0.01" required>
        </div>
        <div class="form-group">
            <label for="type">Type:</label>
            <select id="type" name="type" required>
                <option value="private chef">Private Chef</option>
                <option value="corporate chef">Corporate Chef</option>
            </select>
        </div>
        <div class="form-group">
            <label for="booking_kind">Booking Kind:</label>
            <select id="booking_kind" name="booking_kind" required>
                <option value="Temporary">Temporary</option>
                <option value="Permanent">Permanent</option>
            </select>
        </div>
        <button type="submit">Book Chef</button>
    </form>
</div>

<div class="dashboard-card">
    <h3>Chef Details</h3>
    <p><strong>Experience:</strong> <?php echo $chef['experience_years']; ?> years</p>
    <p><strong>Availability:</strong> <?php echo htmlspecialchars($chef['availability']); ?></p>
    <p><strong>Description:</strong> <?php echo htmlspecialchars($chef['profile_description']); ?></p>
    <p><strong>Rating:</strong> <?php echo $chef['rating']; ?>/5</p>
</div>

<?php require_once '../includes/footer.php'; ?> 