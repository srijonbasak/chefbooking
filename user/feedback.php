<?php
require_once '../includes/db.php';
require_once '../includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: /project/user/login.php');
    exit();
}

$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
if ($booking_id <= 0) {
    die('Invalid booking.');
}

// Check if this booking belongs to the user and is completed
$user_id = $_SESSION['user_id'];
$customer_res = $conn->query("SELECT customer_id FROM customers WHERE user_id = $user_id");
$customer_id = ($row = $customer_res->fetch_assoc()) ? $row['customer_id'] : 0;
$booking_res = $conn->query("SELECT * FROM bookings WHERE booking_id = $booking_id AND customer_id = $customer_id AND status = 'completed'");
$booking = $booking_res->fetch_assoc();
if (!$booking) {
    die('Booking not found or not completed.');
}

// Check if feedback or payment already exists
$feedback_exists = false;
$payment_exists = false;
$feedback_res = $conn->query("SELECT * FROM feedback WHERE booking_id = $booking_id");
if ($feedback_res->num_rows > 0) {
    $feedback_exists = true;
}
$payment_res = $conn->query("SELECT * FROM payments WHERE booking_id = $booking_id");
if ($payment_res->num_rows > 0) {
    $payment_exists = true;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$feedback_exists && !$payment_exists) {
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    $amount = floatval($_POST['amount']);
    $method = trim($_POST['method']);
    $company_cut = 10.0; // Example: 10% company cut
    $chef_earned = $amount * (1 - $company_cut / 100);
    if ($rating >= 1 && $rating <= 5 && $comment && $amount > 0 && $method) {
        // Insert payment
        $stmt1 = $conn->prepare("INSERT INTO payments (booking_id, amount, payment_method, company_cut_percentage, chef_earned_amount, status) VALUES (?, ?, ?, ?, ?, 'completed')");
        $stmt1->bind_param('idssd', $booking_id, $amount, $method, $company_cut, $chef_earned);
        $pay_ok = $stmt1->execute();
        // Insert feedback
        $stmt2 = $conn->prepare("INSERT INTO feedback (from_user_id, to_user_id, booking_id, rating, comment, date) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt2->bind_param('iiiis', $user_id, $booking['chef_id'], $booking_id, $rating, $comment);
        $fb_ok = $stmt2->execute();
        
        // Update chef's rating after feedback submission
        if ($fb_ok) {
            // Get chef_id from the booking
            $chef_id = $booking['chef_id'];
            
            // Get the chef's user_id
            $get_user_id_query = "SELECT user_id FROM chefs WHERE chef_id = ?";
            $stmt_user = $conn->prepare($get_user_id_query);
            $stmt_user->bind_param('i', $chef_id);
            $stmt_user->execute();
            $user_result = $stmt_user->get_result();
            $user_row = $user_result->fetch_assoc();
            $chef_user_id = $user_row['user_id'];

            // Now get the average rating for this user_id
            $avg_rating_query = "SELECT AVG(rating) as avg_rating FROM feedback WHERE to_user_id = ?";
            $stmt3 = $conn->prepare($avg_rating_query);
            $stmt3->bind_param('i', $chef_user_id);
            $stmt3->execute();
            $avg_result = $stmt3->get_result();
            $avg_row = $avg_result->fetch_assoc();
            $new_rating = round($avg_row['avg_rating'], 1);
            
            // Update chef's rating in chefs table
            $update_rating_query = "UPDATE chefs SET rating = ? WHERE chef_id = ?";
            $stmt4 = $conn->prepare($update_rating_query);
            $stmt4->bind_param('di', $new_rating, $chef_id);
            $rating_updated = $stmt4->execute();
            
            if (!$rating_updated) {
                $error = 'Failed to update chef rating.';
            }
        }
        
        if ($pay_ok && $fb_ok) {
            $success = 'Payment and feedback submitted!';
        } else {
            $error = 'Failed to submit payment or feedback.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>

<div class="dashboard-header">
    <h1>Payment & Feedback</h1>
    <?php if ($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?php echo $success; ?></div><?php endif; ?>
</div>

<?php if (!$feedback_exists && !$payment_exists && !$success): ?>
<div class="login-container">
    <form method="post">
        <div class="form-group">
            <label for="amount">Payment Amount (USD):</label>
            <input type="number" id="amount" name="amount" min="1" step="0.01" required>
        </div>
        <div class="form-group">
            <label for="method">Payment Method:</label>
            <select id="method" name="method" required>
                <option value="">Select</option>
                <option value="Cash">Cash</option>
                <option value="Card">Card</option>
                <option value="Online">Online</option>
            </select>
        </div>
        <div class="form-group">
            <label for="rating">Rating (1-5):</label>
            <select id="rating" name="rating" required>
                <option value="">Select</option>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="comment">Comment:</label>
            <textarea id="comment" name="comment" required></textarea>
        </div>
        <button type="submit">Submit Payment & Feedback</button>
    </form>
</div>
<?php elseif ($feedback_exists || $payment_exists): ?>
    <div class="success">Payment and feedback already submitted for this booking.</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?> 