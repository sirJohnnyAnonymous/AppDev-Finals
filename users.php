<?php
require_once 'core/dbconfig.php';
require_once 'core/models(functions).php';
require_once 'core/validate.php';

requireRole([1]); // System Admin ONLY
$editUser = isset($_GET['edit']) && $_GET['edit'] === 'true';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage System - Users</title>
    <style>
        body { font-family: Arial, sans-serif; }
        table, th, td { border: 1px solid black; border-collapse: collapse; padding: 8px; }
    </style>
</head>
<body>
    <h1>Manage System (User Accounts & Roles)</h1>
    <h3><a href="homepage.php">Back to Home</a></h3>

    <?php if (isset($_SESSION['message'])){ ?>
        <h3 style="color:red;"><?php echo $_SESSION['message']; ?></h3> 
    <?php unset($_SESSION['message']); } ?>

    <?php
    // Load user accounts and their role names for the management table.
    $getUser = getUser($pdo);
    ?>
    <table>
        <tr>
            <th>Username</th>
            <th>Role</th>
            <th>Email</th>
            <th>Phone Number</th>
            <th>Added By</th>
            <th>Last Updated</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($getUser as $user): ?>
            <tr>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
                <td><strong><?php echo htmlspecialchars($user['role_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
                <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                <td><?php echo htmlspecialchars($user['added_by']); ?></td>
                <td><?php echo htmlspecialchars($user['last_updated']); ?></td>
                <td>
                    <a href="?edit=true&user_id=<?php echo urlencode($user['user_id']); ?>">Edit</a> / 
                    <a href="core/formhandler.php?deleteUser=<?php echo $user['user_id']; ?>" onclick="return confirm('Delete this user?');">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php if ($editUser):
        // Load the selected account to populate the edit form.
        $InfoToEdit = getUserById($pdo, $_GET['user_id']);
    ?>
        <h2>Edit User</h2>
        <form action="core/formhandler.php" method="POST">
            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($InfoToEdit['user_id']); ?>">
            <p><label>Username: </label><input type="text" name="username" value="<?php echo htmlspecialchars($InfoToEdit['username']); ?>" required></p>
            <p><label>Password: </label><input type="text" name="password" value="<?php echo htmlspecialchars($InfoToEdit['pass_word']); ?>" required></p>
            <p><label>Email: </label><input type="email" name="email" value="<?php echo htmlspecialchars($InfoToEdit['email']); ?>"></p>
            <p><label>Phone Number: </label><input type="tel" name="phone_number" value="<?php echo htmlspecialchars($InfoToEdit['phone_number']); ?>"></p>
            <p>
                <label>Role: </label>
                <select name="role_id">
                    <option value="1" <?php if ($InfoToEdit['role_id'] == 1) echo 'selected'; ?>>System Admin</option>
                    <option value="2" <?php if ($InfoToEdit['role_id'] == 2) echo 'selected'; ?>>Bakery Owner</option>
                    <option value="3" <?php if ($InfoToEdit['role_id'] == 3) echo 'selected'; ?>>Bakery Employee</option>
                </select>
            </p>
            <input type="submit" value="Update User" name="updateUser">
        </form>
    <?php endif; ?>
</body>
</html>
