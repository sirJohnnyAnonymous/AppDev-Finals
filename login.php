<?php
// Load the session, database helpers, and form handler used by the login and registration form.
require_once 'core/dbConfig.php';
 require_once 'core/models(functions).php'; 
 require_once 'core/formhandler.php'; 
?>
<!doctype HTML>
<html lang="en">
<head>
    <meta charset="UTF_8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging In</title> 
    <style>
        body {
            font-family: "Arial";
        }
        input {
            font-size: 1.5em;
            height: auto;
            width: 250px;
        }
        th {
            border: 1px solid black;
            padding: auto;
        }
    </style>
</head>
<body>
    <?php if (isset($_SESSION['message'])){ ?>
    <h3 style="color:red;"><?php echo $_SESSION['message']; ?></h3> <!--session messages for registers or login errors -->
    <?php } unset($_SESSION['message']);  ?>
    <form action="core/formhandler.php" method="POST">
        <p><label for="username">Username: </label><input type="text" name="username"></p>
        <p>
            <label for="login-password">Password: </label>
            <input type="password" id="login-password" name="pass_word">
            <!-- This button temporarily reveals or masks the password field. -->
            <button type="button" aria-controls="login-password" aria-pressed="false"
                onclick="togglePasswordVisibility('login-password', this)">Show password</button>
        </p>
        <br>
        <input type="submit" value="Login" name="loginUser"> <!--login button -->
        <br>
        <h3>Don't have an account? Register here</h3>
        <br>
        <input type="submit" value="Register" name="registerUser"> <!--register button -->
        <h3>After pressing register, click login to access your account</h3>
    </form>
    <script>
        // Switch a password field between masked and visible text.
        function togglePasswordVisibility(inputId, button) {
            const passwordInput = document.getElementById(inputId);
            const isVisible = passwordInput.type === 'text';

            passwordInput.type = isVisible ? 'password' : 'text';
            button.textContent = isVisible ? 'Show password' : 'Hide password';
            button.setAttribute('aria-pressed', String(!isVisible));
        }
    </script>
</body>
</html>
