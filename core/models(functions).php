<?php
require_once 'dbconfig.php';
require_once 'validate.php';

#----------------------------------------Activity Logs / Notifications------------------------------------#
// Saves an action so it can appear in the recent activity feed.
function logActivity($pdo,$action_text, $performed_by) {$sql = "INSERT INTO activity_logs (action_text, performed_by) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$action_text,$performed_by]);
}

// Returns the newest activity entries, limited to the requested count.
function getRecentLogs($pdo, $limit = 10) {$sql = "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT " . (int)$limit;
    $stmt = $pdo->prepare($sql);
    return $stmt->execute() ?$stmt->fetchAll() : [];
}

#----------------------------------------Optional Image Upload Helper-------------------------------------#
// Stores an optional uploaded image and returns its relative path.
function uploadProductImage($fileInput) {
    if (!isset($fileInput) || $fileInput['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($fileInput['error'] === UPLOAD_ERR_OK) {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'jfif'];
        $ext = strtolower(pathinfo($fileInput['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExt)) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $newFilename = uniqid('prod_', true) . '.' . $ext;
            if (move_uploaded_file($fileInput['tmp_name'], $uploadDir . $newFilename)) {
                return 'uploads/' . $newFilename;
            }
        }
    }
    return null;
}

#----------------------------------------Inventory & Recycle Bin------------------------------------------#
// Returns inventory items that have not been moved to the recycle bin.
function getInventory($pdo) {$sql = "SELECT * FROM inventory WHERE is_deleted = 0 ORDER BY product_name ASC";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute() ?$stmt->fetchAll() : [];
}

// Finds active inventory items whose names match the search keyword.
function searchInventory($pdo, $keyword) {$sql = "SELECT * FROM inventory WHERE is_deleted = 0 AND product_name LIKE ? ORDER BY product_name ASC";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute(["%$keyword\%"]) ? $stmt->fetchAll() : [];
}

// Looks up one inventory item by its database ID.
function getInventoryItem($pdo, $inventory_id) {$sql = "SELECT * FROM inventory WHERE inventory_id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$inventory_id]) ?$stmt->fetch() : null;
}

// Adds an inventory item and records the action in the activity log.
function addItem($pdo, $product_name,$quantity, $price,$imagePath, $added_by) {$sql = "INSERT INTO inventory (product_name, quantity, price, product_image, added_by) VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$product_name, $quantity,$price, $imagePath,$added_by])) {
        logActivity($pdo, "$added_by added '$product_name' (Qty: $quantity, Price: ₱$price) to inventory.", $added_by);
        return true;
    }
    return false;
}

// Updates an inventory item and keeps its existing image if no replacement is uploaded.
function updateInventoryItem($pdo,$inventory_id, $product_name,$quantity, $price,$newImagePath, $updated_by) {$oldItem = getInventoryItem($pdo,$inventory_id);
    $finalImage =$newImagePath ? $newImagePath : ($oldItem['product_image'] ?? null);

    $sql = "UPDATE inventory SET product_name = ?, quantity = ?, price = ?, product_image = ?, updated_by = ?, last_updated = NOW() WHERE inventory_id = ?";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$product_name,$quantity, $price,$finalImage, $updated_by,$inventory_id])) {
        logActivity($pdo, "$updated_by updated '$product_name' (New Qty:$quantity, Price: ₱$price).", $updated_by);
        return true;
    }
    return false;
}

// Moves an inventory item to the recycle bin and records the action.
function deleteItem($pdo,$inventory_id, $deleted_by) {$item = getInventoryItem($pdo,$inventory_id);
    $itemName =$item ? $item['product_name'] : "Item #$inventory_id";

    $sql = "UPDATE inventory SET is_deleted = 1, deleted_by = ?, date_deleted = NOW() WHERE inventory_id = ?";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$deleted_by,$inventory_id])) {
        logActivity($pdo, "$deleted_by moved '$itemName' to the Recycle Bin.", $deleted_by);
        return true;
    }
    return false;
}

// Returns inventory items currently in the recycle bin.
function getDeletedInventory($pdo) {$sql = "SELECT * FROM inventory WHERE is_deleted = 1 ORDER BY date_deleted DESC";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute() ?$stmt->fetchAll() : [];
}

// Restores a deleted inventory item and records the action.
function restoreItem($pdo,$inventory_id, $restored_by) {$item = getInventoryItem($pdo,$inventory_id);
    $itemName =$item ? $item['product_name'] : "Item #$inventory_id";

    $sql = "UPDATE inventory SET is_deleted = 0, deleted_by = NULL, date_deleted = NULL, updated_by = ? WHERE inventory_id = ?";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$restored_by,$inventory_id])) {
        logActivity($pdo, "$restored_by restored '$itemName' from the Recycle Bin.", $restored_by);
        return true;
    }
    return false;
}

// Permanently removes an inventory item and records the action.
function permanentDeleteItem($pdo,$inventory_id, $deleted_by) {$item = getInventoryItem($pdo,$inventory_id);
    $itemName =$item ? $item['product_name'] : "Item #$inventory_id";

    $sql = "DELETE FROM inventory WHERE inventory_id = ?";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$inventory_id])) {
        logActivity($pdo, "$deleted_by permanently deleted '$itemName'.", $deleted_by);
        return true;
    }
    return false;
}

#----------------------------------------Reports Section------------------------------------------------#
// Calculates report sales, saves the report, and logs its submission.
function createReport($pdo,$title, $report_type,$period_type, $product_name,$unit_price, $qty_sold,$qty_unsold, $details,$report_image, $created_by) {$total_sales = (float)$unit_price * (int)$qty_sold;

    $sql = "INSERT INTO reports (title, report_type, period_type, product_name, unit_price, qty_sold, qty_unsold, total_sales, details, report_image, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$title, $report_type,$period_type, $product_name,$unit_price, $qty_sold,$qty_unsold, $total_sales,$details, $report_image,$created_by])) {
        logActivity($pdo, "$created_by submitted a $period_type report for '$product_name' (Sales: ₱" . number_format($total_sales, 2) . ").", $created_by);
        return true;
    }
    return false;
}

// Returns all reports, newest first.
function getAllReports($pdo) {$sql = "SELECT * FROM reports ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute() ?$stmt->fetchAll() : [];
}

#----------------------------------------User & Profile Section-----------------------------------------#
// Checks a user's credentials and stores their account details in the session.
function loginUser($pdo,$username, $pass_word) {$sql = "SELECT users.*, roles.role_name FROM users 
            LEFT JOIN roles ON users.role_id = roles.role_id 
            WHERE users.username = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username]);

    if ($stmt->rowCount() == 1) {
        $userInfoRow =$stmt->fetch();
        $pass_wordDB =$userInfoRow['pass_word'];

        if (sha1($pass_word) === $pass_wordDB || $pass_word === $pass_wordDB) {$_SESSION['user_id'] = $userInfoRow['user_id'];$_SESSION['username'] = $userInfoRow['username'];$_SESSION['role_id'] = (int)$userInfoRow['role_id'];$_SESSION['role_name'] = $userInfoRow['role_name'];$_SESSION['message'] = "Login successful!";
            return true;
        } else {
            $_SESSION['message'] = "Password is invalid.";
            return false;
        }
    } else {
        $_SESSION['message'] = "User does not exist, please register first.";
        return false;
    }
}

// Creates a staff account if its username is not already registered.
function insertNewUser($pdo, $username,$pass_word) {
    $checkUserSql =$pdo->prepare("SELECT * FROM users WHERE username = ?");
    $checkUserSql->execute([$username]);
    if ($checkUserSql->rowCount() == 0) {$sql = "INSERT INTO users (username, pass_word, email, role_id, added_by) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$username, $pass_word, '', 3, 'Self-Registered'])) {$_SESSION['message'] = "User registered successfully! You can now log in.";
            return true;
        } else {
            $_SESSION["message"] = "Error registering user.";
            return false;
        }
    } else {
        $_SESSION["message"] = "Username already exists.";
        return false;
    }
}

// Returns all users together with their assigned role names.
function getUser($pdo) {$sql = "SELECT users.*, roles.role_name FROM users 
            LEFT JOIN roles ON users.role_id = roles.role_id 
            ORDER BY users.user_id ASC";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute() ?$stmt->fetchAll() : [];
}

// Looks up one user by their database ID.
function getUserById($pdo, $user_id) {$sql = "SELECT * FROM users WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$user_id]) ?$stmt->fetch() : null;
}

// Deletes a user account by its database ID.
function deleteUser($pdo,$user_id) {
    $stmt =$pdo->prepare("DELETE FROM users WHERE user_id = ?");
    return $stmt->execute([$user_id]);
}

// Updates a user's account details and assigned role.
function updateUser($pdo, $user_id,$username, $pass_word,$email, $phone_number,$role_id, $updated_by) {$sql = "UPDATE users SET username = ?, pass_word = ?, email = ?, phone_number = ?, role_id = ?, updated_by = ?, last_updated = NOW() WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$username, $pass_word,$email, $phone_number,$role_id, $updated_by,$user_id]);
}

// Updates profile contact details and changes the password only when one is provided.
function updateProfile($pdo,$user_id, $email,$phone_number, $new_password,$username) {
    if (!empty($new_password)) {$hashed = sha1($new_password);$sql = "UPDATE users SET email = ?, phone_number = ?, pass_word = ?, updated_by = ?, last_updated = NOW() WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$email, $phone_number,$hashed, $username,$user_id]);
    } else {
        $sql = "UPDATE users SET email = ?, phone_number = ?, updated_by = ?, last_updated = NOW() WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$email,$phone_number, $username,$user_id]);
    }
}

?>

