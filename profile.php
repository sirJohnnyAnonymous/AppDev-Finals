<?php
require_once 'core/dbconfig.php';
require_once 'core/models(functions).php';

// Require a signed-in user before loading their profile.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
// Fetch the current account details shown in the profile form.
$currentUser = getUserById($pdo, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>👤 Manage My Profile</h1>
        <a href="homepage.php" class="btn btn-secondary">Back to Home</a>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <div class="form-card">
        <form action="core/formhandler.php" method="POST">
            <label>Username (Cannot be changed):</label>
            <input type="text" value="<?php echo htmlspecialchars($currentUser['username']); ?>" disabled>

            <label>Email Address:</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>">

            <label>Phone Number:</label>
            <input type="text" name="phone_number" value="<?php echo htmlspecialchars($currentUser['phone_number']); ?>">

            <label>New Password (Leave blank to keep current password):</label>
            <input type="password" name="new_password" placeholder="Min 8 chars, upper, lower, number">

            <button type="submit" name="updateProfile" class="btn btn-success">Save Changes</button>
        </form>
    </div>
</div>
</body>
</html>
