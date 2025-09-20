<?php
require_once 'includes/db.php';
require_once 'includes/header.php';
?>

<div class="hero-section">
    <h1>Welcome to Cooking Platform</h1>
    <p>Connect with professional chefs and enjoy amazing culinary experiences</p>
    
    <?php if (!isset($_SESSION['user_id'])): ?>
        <div class="cta-buttons">
            <a href="user/register.php" class="btn btn-primary">Register as Customer</a>
            <a href="chef/register.php" class="btn btn-secondary">Register as Chef</a>
            <a href="user/login.php" class="btn btn-outline">Login</a>
        </div>
    <?php endif; ?>
</div>

<div class="features-section">
    <h2>Our Features</h2>
    <div class="features-grid">
        <div class="feature-card">
            <h3>For Customers</h3>
            <ul>
                <li>Book professional chefs</li>
                <li>Choose from various cuisines</li>
                <li>Read chef reviews and ratings</li>
                <li>Easy payment system</li>
            </ul>
        </div>
        
        <div class="feature-card">
            <h3>For Chefs</h3>
            <ul>
                <li>Manage your schedule</li>
                <li>Build your client base</li>
                <li>Receive payments securely</li>
                <li>Get customer feedback</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 