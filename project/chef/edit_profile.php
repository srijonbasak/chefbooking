<?php
require_once '../includes/db.php';
require_once '../includes/header.php';

// Check if user is logged in and is a chef
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'chef') {
    header('Location: /project/chef/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch chef info
$sql = "SELECT c.*, u.name, u.email, u.phone, u.address FROM chefs c JOIN users u ON c.user_id = u.user_id WHERE c.user_id = $user_id";
$result = $conn->query($sql);
$chef = $result->fetch_assoc();

// Fetch all specializations
$specializations = [];
$spec_result = $conn->query("SELECT * FROM specializations");
while ($row = $spec_result->fetch_assoc()) {
    $specializations[] = $row;
}
// Fetch chef's current specializations
$chef_id = $chef['chef_id'];
$current_specs = [];
$chef_spec_result = $conn->query("SELECT specialization_id FROM chef_specialization WHERE chef_id = $chef_id");
while ($row = $chef_spec_result->fetch_assoc()) {
    $current_specs[] = $row['specialization_id'];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $experience = intval($_POST['experience_years']);
    $availability = trim($_POST['availability']);
    $profile_description = trim($_POST['profile_description']);

    if ($name && $email && $phone && $address && $experience && $availability && $profile_description) {
        // Update users table
        $stmt1 = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=? WHERE user_id=?");
        $stmt1->bind_param('ssssi', $name, $email, $phone, $address, $user_id);
        $stmt1->execute();

        // Update chefs table
        $stmt2 = $conn->prepare("UPDATE chefs SET experience_years=?, availability=?, profile_description=? WHERE user_id=?");
        $stmt2->bind_param('issi', $experience, $availability, $profile_description, $user_id);
        $stmt2->execute();

        // Update chef specializations
        $conn->query("DELETE FROM chef_specialization WHERE chef_id = $chef_id");
        if (!empty($_POST['specializations'])) {
            $spec_stmt = $conn->prepare("INSERT INTO chef_specialization (chef_id, specialization_id) VALUES (?, ?)");
            foreach ($_POST['specializations'] as $spec_id) {
                $spec_stmt->bind_param('ii', $chef_id, $spec_id);
                $spec_stmt->execute();
            }
        }

        $success = 'Profile updated successfully!';
        // Refresh chef data
        $sql = "SELECT c.*, u.name, u.email, u.phone, u.address FROM chefs c JOIN users u ON c.user_id = u.user_id WHERE c.user_id = $user_id";
        $result = $conn->query($sql);
        $chef = $result->fetch_assoc();
        // Refresh current_specs
        $current_specs = [];
        $chef_spec_result = $conn->query("SELECT specialization_id FROM chef_specialization WHERE chef_id = $chef_id");
        while ($row = $chef_spec_result->fetch_assoc()) {
            $current_specs[] = $row['specialization_id'];
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>

<div class="dashboard-header">
    <h1>Edit Profile</h1>
    <?php if ($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?php echo $success; ?></div><?php endif; ?>
</div>

<div class="login-container">
    <form method="post">
        <div class="form-group">
            <label for="name">Full Name:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($chef['name']); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($chef['email']); ?>" required>
        </div>
        <div class="form-group">
            <label for="phone">Phone:</label>
            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($chef['phone']); ?>" required>
        </div>
        <div class="form-group">
            <label for="address">Address:</label>
            <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($chef['address']); ?>" required>
        </div>
        <div class="form-group">
            <label for="experience_years">Years of Experience:</label>
            <input type="number" id="experience_years" name="experience_years" value="<?php echo htmlspecialchars($chef['experience_years']); ?>" required>
        </div>
        <div class="form-group">
            <label for="availability">Availability:</label>
            <input type="text" id="availability" name="availability" value="<?php echo htmlspecialchars($chef['availability']); ?>" required>
        </div>
        <div class="form-group">
            <label for="profile_description">Profile Description:</label>
            <textarea id="profile_description" name="profile_description" required><?php echo htmlspecialchars($chef['profile_description']); ?></textarea>
        </div>
        <div class="form-group">
            <label for="specializations">Specializations:</label>
            <select id="specializations" name="specializations[]" multiple required>
                <?php foreach ($specializations as $spec): ?>
                    <option value="<?php echo $spec['specialization_id']; ?>" <?php if (in_array($spec['specialization_id'], $current_specs)) echo 'selected'; ?>><?php echo htmlspecialchars($spec['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <small>Hold Ctrl (Windows) or Command (Mac) to select multiple.</small>
        </div>
        <button type="submit">Update Profile</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?> 