<?php
$parent = './';

require_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/link_list.php';

session_start();
$error = '';
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
if (isset($_SESSION['inv_user_id'])) {
    header('location: dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= link_list() ?>
    <link href="<?= $parent ?>assets/css/sign.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/boxicons/boxicons.min.css?key=<?= time(); ?>" rel="stylesheet">
    <title>Sign In</title>
    <style>
        body {
            background: linear-gradient(to bottom right, #ffffff, #add8e6);
        }
    </style>
</head>

<body>
    <div class="auth-nav">
        <div class="logo">
            <img src="images/logo-1.png">
        </div>
        <div class="system-name">
            DURABLE MEDICAL EQUIPMENT
        </div>
    </div>
    <div class="center-box">
        <div class="sign-in-container">

            <div class="sign-in-header">
                SIGN IN
            </div>
            <div class="sign-in-body">
                <?php
                if (isset($_GET['timeout']) && $_GET['timeout'] === 'true') {
                    alert_error('Session expired due to inactivity. Please sign in again.');
                }
                ?>
                <?php if (!empty($error)) {
                    alert_error(htmlspecialchars($error));
                } ?>
                <form action="controllers/LoginAction.php" method="POST">
                    <div class="input-group" id="">
                        <input type="text" name="account" id="input-account" placeholder="" required="">
                        <i class="bx bx-user"></i>
                        <label for="input-account">Account</label>
                    </div>
                    <div class="input-group" id="">
                        <input type="text" name="username" id="input-username" placeholder="" required="">
                        <i class="bx bx-user"></i>
                        <label for="input-username">Username</label>
                    </div>
                    <!-- Input for password -->
                    <div class="input-group">
                        <input type="password" name="psword" id="password-input" required>
                        <i class='bx bx-key'></i>
                        <label for="password-input">Password</label>
                        <!-- Button to show and hide password -->
                        <span id="toggle-password" class="eye-icon show-eye bx bx-show">
                            <i class=""></i>
                        </span>
                    </div>
                    <!-- Remember me checkbox and Create Account button -->
                    <div
                        style="margin: 10px 0 0 5px; display: flex; align-items: center; justify-content: space-between;">
                        <span>
                            <input type="checkbox" id="remember-me" name="remember_me" style="margin-right: 8px;">
                            <label for="remember-me" style="font-size: 15px; cursor: pointer;">Remember me</label>
                        </span>
                        <a href="signup.php" class="create-account">
                            Create Account
                        </a>
                    </div>
                    <!-- Signin Button -->
                    <div class="input-group">
                        <input type="submit" class="signin-button" name="submit" value="SIGN IN" required>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['status']) && $_SESSION['status'] === 'pending') { ?>
        <div id="statusModal" class="modal" style="display: block;">
            <div class="modal-content">
                <div class="modal-header">
                    ACCESS RESTRICTED
                    <span class="close" onclick="closeStatusModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <p><b>Your account is currently under review.</b></p>
                    <p>Please wait for the administrator to approve your request before accessing the dashboard.</p>
                    <p>If you believe this is a mistake or have any questions, please contact us at:
                        <a href="mailto:support@email.com">
                            support@email.com
                        </a>
                    </p>
                </div>
                <div class="modal-footer"></div>
            </div>
        </div>
        <script>
            function closeStatusModal() {
                document.getElementById("statusModal").style.display = "none";
            }
        </script>
        <?php unset($_SESSION['status']); ?>
    <?php } ?>

    <script>
        document.getElementById("toggle-password").addEventListener("click", function () {
            const passwordInput = document.getElementById("password-input");
            const togglePassword = document.getElementById("toggle-password");

            // Show Password
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                togglePassword.classList.remove("bx-show");
                togglePassword.classList.add("bx-hide");
            } else { // HSide Password
                passwordInput.type = "password";
                togglePassword.classList.remove("bx-hide");
                togglePassword.classList.add("bx-show");
            }
        });
    </script>
</body>

</html>