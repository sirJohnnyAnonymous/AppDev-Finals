<?php  
// Checks that a password is at least eight characters and includes upper-, lowercase, and a digit.
function validatePassword($pass_word) {
    if (strlen($pass_word) >= 8) {
        $hasLower = false; 
        $hasUpper = false; 
        $hasNumber = false; 

        for ($i = 0; $i < strlen($pass_word); $i++) {
            if (ctype_lower($pass_word[$i])) {
                $hasLower = true;
            } elseif (ctype_upper($pass_word[$i])) {
                $hasUpper = true;
            } elseif (ctype_digit($pass_word[$i])) {
                $hasNumber = true;
            }
            if ($hasLower && $hasUpper && $hasNumber) {
                return true; 
            }
        }
    }
    return false; 
}

// Trims input, removes slashes, and converts special HTML characters to entities.
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Redirects users who are not signed in or do not have an allowed role.
function requireRole($allowedRoles) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_id'])) {
        $_SESSION['message'] = "Please log in first.";
        header("Location: login.php");
        exit;
    }
    if (!in_array((int)$_SESSION['role_id'], $allowedRoles)) {
        $_SESSION['message'] = "Access Denied: Your role does not have permission for that page.";
        header("Location: homepage.php");
        exit;
    }
}
?>
