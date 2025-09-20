<?php
require_once '../includes/db.php';
require_once '../includes/header.php';

$error = '';
$success = '';

// Fetch all specializations for the form
$specializations = [];
$spec_result = $conn->query("SELECT * FROM specializations");
while ($row = $spec_result->fetch_assoc()) {
    $specializations[] = $row;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $experience_years = (int)$_POST['experience_years'];
    $profile_description = trim($_POST['profile_description']);
    $availability = trim($_POST['availability']);

    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($address) || 
        empty($username) || empty($password) || empty($profile_description) || 
        empty($availability)) {
        $error = "All fields are required";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long";
    } elseif ($experience_years < 0) {
        $error = "Experience years cannot be negative";
    } else {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Username or email already exists";
        } else {
            // Begin transaction
            $conn->begin_transaction();

            try {
                // Insert into users table
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (name, email, phone, address, username, password, role) VALUES (?, ?, ?, ?, ?, ?, 'chef')");
                $stmt->bind_param("ssssss", $name, $email, $phone, $address, $username, $hashed_password);
                $stmt->execute();
                $user_id = $conn->insert_id;

                // Insert into chefs table
                $stmt = $conn->prepare("INSERT INTO chefs (user_id, experience_years, availability, profile_description, rating) VALUES (?, ?, ?, ?, 0)");
                $stmt->bind_param("iiss", $user_id, $experience_years, $availability, $profile_description);
                $stmt->execute();
                $chef_id = $conn->insert_id;

                // Insert specializations
                if (!empty($_POST['specializations'])) {
                    $spec_stmt = $conn->prepare("INSERT INTO chef_specialization (chef_id, specialization_id) VALUES (?, ?)");
                    foreach ($_POST['specializations'] as $spec_id) {
                        $spec_stmt->bind_param('ii', $chef_id, $spec_id);
                        $spec_stmt->execute();
                    }
                }

                $conn->commit();
                $success = "Registration successful! You can now login.";
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Registration failed. Please try again.";
            }
        }
        $stmt->close();
    }
}
?>

<div class="login-container">
    <h2>Register as Chef</h2>
    
    <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <form method="post" action="">
        <div class="form-group">
            <label for="name">Full Name:</label>
            <input type="text" id="name" name="name" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        
        <div class="form-group">
            <label for="phone">Phone:</label>
            <input type="tel" id="phone" name="phone" required>
        </div>
        
        <div class="form-group">
            <label for="address">Address:</label>
            <textarea id="address" name="address" required></textarea>
        </div>
        
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
        </div>
        
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <div class="form-group">
            <label for="experience_years">Years of Experience:</label>
            <input type="number" id="experience_years" name="experience_years" min="0" required>
        </div>

        <div class="form-group">
            <label for="profile_description">Profile Description:</label>
            <textarea id="profile_description" name="profile_description" required></textarea>
        </div>

        <div class="form-group">
            <label for="availability">Availability:</label>
            <textarea id="availability" name="availability" required placeholder="Example: Monday-Friday 9AM-5PM, Weekends by appointment"></textarea>
        </div>

        <div class="form-group">
            <label for="specializations">Specializations:</label>
            <select id="specializations" name="specializations[]" multiple required>
                <?php foreach ($specializations as $spec): ?>
                    <option value="<?php echo $spec['specialization_id']; ?>"><?php echo htmlspecialchars($spec['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <small>Hold Ctrl (Windows) or Command (Mac) to select multiple.</small>
        </div>
        
        <button type="submit">Register as Chef</button>
    </form>
    
    <div class="register-links">
        <p>Already have an account? <a href="/user/login.php">Login here</a></p>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?> 