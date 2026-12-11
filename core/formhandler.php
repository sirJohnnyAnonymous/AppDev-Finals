<?php
require_once 'dbconfig.php';
require_once 'models(functions).php';
require_once 'validate.php';

// Validates login form input and redirects based on the authentication result.
if (isset($_POST["loginUser"])) {
    $username = sanitizeInput(trim($_POST["username"]));
    $pass_word = sanitizeInput(trim($_POST["pass_word"]));

    if (!empty($username) && !empty($pass_word)) {
        if (loginUser($pdo, $username, $pass_word)) {
            header("Location: ../homepage.php");
            exit;
        }
    } else {
        $_SESSION['message'] = "Please fill in all required fields.";
    }
    header("Location: ../login.php");
    exit;
}

// Clears the current session and returns the user to the login page.
if (isset($_GET["logout"])) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Validates registration input and creates a new staff account.
if (isset($_POST["registerUser"])) {
    $username = sanitizeInput(trim($_POST["username"]));
    $pass_word = sanitizeInput(trim($_POST["pass_word"]));

    if (!empty($username) && !empty($pass_word)) {
        if (validatePassword($pass_word)) {
            insertNewUser($pdo, $username, sha1($pass_word));
        } else {
            $_SESSION['message'] = "Password must be at least 8 characters and have uppercase, lowercase, and numbers.";
        }
    } else {
        $_SESSION['message'] = "Please fill in all required fields.";
    }
    header("Location: ../login.php");
    exit;
}

#----------------------------------------Manage Own Profile (All Roles)-----------------------------------#
// Validates and saves the signed-in user's profile changes.
if (isset($_POST["updateProfile"])) {
    $user_id = (int)$_SESSION['user_id'];
    $email = sanitizeInput(trim($_POST["email"]));
    $phone_number = sanitizeInput(trim($_POST["phone_number"]));
    $new_password = sanitizeInput(trim($_POST["new_password"]));

    if (!empty($new_password) && !validatePassword($new_password)) {
        $_SESSION['message'] = "New password must be at least 8 characters with uppercase, lowercase, and numbers.";
        header("Location: ../profile.php");
        exit;
    }

    if (updateProfile($pdo, $user_id, $email, $phone_number, $new_password, $_SESSION['username'])) {
        $_SESSION['message'] = "Profile updated successfully!";
    } else {
        $_SESSION['message'] = "Error updating profile.";
    }
    header("Location: ../profile.php");
    exit;
}

#----------------------------------------User Management (Admin Only = 1)---------------------------------#
// Allows an administrator to delete a user account.
if (isset($_GET["deleteUser"])) {
    if ((int)$_SESSION['role_id'] !== 1) { header("Location: ../homepage.php"); exit; }
    if (deleteUser($pdo, $_GET["deleteUser"])) {
        $_SESSION['message'] = "User deleted successfully.";
    } else {
        $_SESSION['message'] = "Error deleting user.";
    }
    header("Location: ../users.php");
    exit;
}

// Allows an administrator to update a user's account and role.
if (isset($_POST["updateUser"])) {
    if ((int)$_SESSION['role_id'] !== 1) { header("Location: ../homepage.php"); exit; }
    $user_id = $_POST["user_id"];
    $username = sanitizeInput(trim($_POST["username"]));
    $pass_word = sanitizeInput(trim($_POST["password"]));
    $email = sanitizeInput(trim($_POST["email"]));
    $phone_number = sanitizeInput(trim($_POST["phone_number"]));
    $role_id = (int)$_POST["role_id"];

    if (!empty($username) && !empty($pass_word) && !empty($role_id)) {
        if (updateUser($pdo, $user_id, $username, $pass_word, $email, $phone_number, $role_id, $_SESSION['username'])) {
            $_SESSION['message'] = "User updated successfully.";
        } else {
            $_SESSION['message'] = "Error updating user.";
        }
    } else {
        $_SESSION['message'] = "Please fill in all required fields.";
    }
    header("Location: ../users.php");
    exit;
}

#----------------------------------------Inventory Section (All Roles)------------------------------------#
// Validates and adds a new inventory item.
if (isset($_POST["addItem"])) {
    $product_name = sanitizeInput(trim($_POST["product_name"]));
    $quantity = sanitizeInput(trim($_POST["quantity"]));
    $price = sanitizeInput(trim($_POST["price"]));
    $imagePath = uploadProductImage($_FILES['product_image'] ?? null);

    if (!empty($product_name) && $quantity !== "" && !empty($price)) {
        if (addItem($pdo, $product_name, $quantity, $price, $imagePath, $_SESSION['username'])) {
            $_SESSION['message'] = "Inventory item added successfully.";
        } else {
            $_SESSION['message'] = "Error adding inventory item.";
        }
    } else {
        $_SESSION['message'] = "Please fill in all required fields.";
    }
    header("Location: ../EditInventory.php");
    exit;
}

// Validates and saves changes to an inventory item.
if (isset($_POST["updateItem"])) {
    $inventory_id = $_POST["inventory_id"];
    $product_name = sanitizeInput(trim($_POST["product_name"]));
    $quantity = sanitizeInput(trim($_POST["quantity"]));
    $price = sanitizeInput(trim($_POST["price"]));
    $newImagePath = uploadProductImage($_FILES['product_image'] ?? null);

    if (!empty($product_name) && $quantity !== "" && !empty($price)) {
        if (updateInventoryItem($pdo, $inventory_id, $product_name, $quantity, $price, $newImagePath, $_SESSION['username'])) {
            $_SESSION['message'] = "Inventory updated successfully.";
        } else {
            $_SESSION['message'] = "Error updating inventory.";
        }
    } else {
        $_SESSION['message'] = "Please fill in all required fields.";
    }
    header("Location: ../EditInventory.php");
    exit;
}

// Moves an inventory item to the recycle bin.
if (isset($_GET["deleteItem"])) {
    if (deleteItem($pdo, $_GET["deleteItem"], $_SESSION['username'])) {
        $_SESSION['message'] = "Item moved to Recycle Bin.";
    } else {
        $_SESSION['message'] = "Error deleting inventory item.";
    }
    header("Location: ../EditInventory.php");
    exit;
}

#----------------------------------------Recycle Bin (Admin = 1, Owner = 2)-------------------------------#
// Restores a deleted inventory item for an authorized role.
if (isset($_GET["restoreItem"])) {
    if (!in_array((int)$_SESSION['role_id'], [1, 2])) { header("Location: ../homepage.php"); exit; }
    if (restoreItem($pdo, $_GET["restoreItem"], $_SESSION['username'])) {
        $_SESSION['message'] = "Item restored to inventory!";
    } else {
        $_SESSION['message'] = "Error restoring item.";
    }
    header("Location: ../recycle_bin.php");
    exit;
}

// Permanently deletes an inventory item for an administrator.
if (isset($_GET["permDeleteItem"])) {
    if ((int)$_SESSION['role_id'] !== 1) { header("Location: ../homepage.php"); exit; }
    if (permanentDeleteItem($pdo, $_GET["permDeleteItem"], $_SESSION['username'])) {
        $_SESSION['message'] = "Item permanently deleted.";
    } else {
        $_SESSION['message'] = "Error permanently deleting item.";
    }
    header("Location: ../recycle_bin.php");
    exit;
}

#----------------------------------------Reports Section (Admin = 1, Employee = 3)-----------------------#
// Validates and saves a report submitted by an authorized role.
if (isset($_POST["submitReport"])) {
    if (!in_array((int)$_SESSION['role_id'], [1, 3])) { header("Location: ../homepage.php"); exit; }

    $title = sanitizeInput(trim($_POST["title"]));
    $report_type = sanitizeInput(trim($_POST["report_type"]));
    $period_type = sanitizeInput(trim($_POST["period_type"]));
    $product_name = sanitizeInput(trim($_POST["product_name"]));
    $unit_price = (float)$_POST["unit_price"];
    $qty_sold = (int)$_POST["qty_sold"];
    $qty_unsold = (int)$_POST["qty_unsold"];
    $details = sanitizeInput(trim($_POST["details"]));
    $report_image = uploadProductImage($_FILES['report_image'] ?? null);

    if (!empty($title) && !empty($product_name) && !empty($details)) {
        if (createReport($pdo, $title, $report_type, $period_type, $product_name, $unit_price, $qty_sold, $qty_unsold, $details, $report_image, $_SESSION['username'])) {
            $_SESSION['message'] = "Structured report submitted successfully!";
        } else {
            $_SESSION['message'] = "Error submitting report.";
        }
    } else {
        $_SESSION['message'] = "Please fill in all required fields.";
    }
    header("Location: ../create_report.php");
    exit;
}
?>
