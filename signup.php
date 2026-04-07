<?php
$parent = './';

require_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/link_list.php';

session_start();
$error = '';
if (isset($_SESSION['signup_error'])) {
    $error = (array) $_SESSION['signup_error']; // cast to array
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
    <title>Sign Up</title>
    <style>
        body {
            background: linear-gradient(to bottom right, #ffffff, #add8e6);
        }

        .input-group {
            margin: 10px 0;
        }

        /* Modal Background */
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.5s ease-in-out;
        }

        /* Modal Content */
        .modal-content {
            background-color: #fff;
            margin: 10% auto;
            width: 60%;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.5s ease-out;
        }

        /* Header/Footer Styling */
        .modal-header {
            font-size: 1.5em;
            font-weight: bold;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
        }

        .modal-footer {
            margin-top: 20px;
            border-top: 1px solid #ddd;
        }

        /* Close Button */
        .modal-header .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes slideIn {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes fadeOut {
            from {
                opacity: 1;
            }

            to {
                opacity: 0;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateY(0);
                opacity: 1;
            }

            to {
                transform: translateY(-30px);
                opacity: 0;
            }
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
        <style>
            .register-acc {
                border: 1px solid lightgray;
                padding: 2rem;
                width: 65rem;
                box-shadow: var(--box-shadow);
                background: white;
            }

            .register-acc .header {
                font-size: 1.25rem;
                font-weight: 700;
                color: var(--primary);
            }

            .register-acc .body {
                padding: 2rem 0;
            }

            .box-container-1 {
                border: 1px solid lightgray;
                padding: 1rem;
                width: 100%;
                position: relative;
                padding-bottom: 0.5rem;
            }

            .box-container-1 .header {
                margin: auto;
                position: absolute;
                transform: translateY(-50%);
                top: 0;
                font-size: 1.1rem;
                background: #fff;
                padding: 0 1rem;
                color: var(--firstcolor);
                font-weight: 600;
            }

            .box-container-1 .body {
                padding: 0;
                font-size: 1rem;
            }
        </style>
        <form action="controllers/RequestAccountAction.php" method="POST" enctype="multipart/form-data">

            <div class="register-acc">
                <?php !empty($error) && array_map('alert_error', $error); ?>

                <div class="header">
                    REQUEST NEW ACCOUNT
                </div>
                <div class="body">
                    <div class="box-container-1">
                        <div class="header">
                            USER INFORMATION
                        </div>
                        <div class="body">
                            <div class="grid cols-3">
                                <?= input_1l('username', 'Username:', '', 'required', '', '', 'bx bx-user') ?>
                                <div class="input-group">
                                    <input type="password" name="psword" id="signup-password" required>
                                    <i class='bx bx-key'></i>
                                    <label for="signup-password">Password</label>
                                    <span id="toggle-password" class="eye-icon show-eye bx bx-show">
                                        <i class=""></i>
                                    </span>
                                </div>
                                <div class="input-group">
                                    <input type="password" name="confirm_psword" id="signup-confirm-password" required>
                                    <i class='bx bx-key'></i>
                                    <label for="signup-confirm-password">Confirm Password</label>
                                    <span id="toggle-confirm-password" class="eye-icon show-eye bx bx-show">
                                        <i class=""></i>
                                    </span>
                                </div>
                            </div>
                            <div>
                                <?= input_1l('user-email', 'Email', 'email', 'required') ?>
                            </div>
                            <div class="input-name-line">
                                <?= input_1l('last-name', 'Last Name:', 'text', 'required') ?>
                                <?= input_1l('first-name', 'First Name:', 'text', 'required') ?>
                                <?= input_1l('middle-name', 'MI:', 'text', '') ?>
                            </div>
                        </div>
                    </div>
                    <br>
                    <div class="box-container-1">
                        <div class="header">
                            BUSINESS INFORMATION
                        </div>
                        <div class="body">
                            <div class="grid image-info-grid">
                                <div class="image-input-container">
                                    <label class="-label" for="file">
                                        <span class="glyphicon glyphicon-camera"></span>
                                        <span>UPLOAD IMAGE</span>
                                    </label>
                                    <input id="file" name="image" type="file" onchange="loadFile(event)" />
                                    <img src="./images/add_image.png" id="output" width="200" />
                                </div>


                                <div>
                                    <div>
                                        <?= input_1l('bus_name', 'Business Name:', '', 'required') ?>
                                    </div>
                                    <style>
                                        .address-line {
                                            display: grid;
                                            grid-template-columns: 37% 23.5% 10% 23.5%;
                                            gap: 2%;
                                        }
                                    </style>
                                    <div class="address-line">
                                        <?= input_1l('street_add', 'Street Address:') ?>
                                        <?= input_1l('city', 'City:') ?>
                                        <?= input_1l('state', 'State:') ?>
                                        <?= input_1l('zip', 'Zip:') ?>
                                    </div>
                                    <div class="grid cols-3">
                                        <?= input_1l('phone', 'Phone:') ?>
                                        <?= input_1l('email', 'Email:', 'email', 'required') ?>
                                        <?= input_1l('fax', 'Fax:') ?>
                                    </div>
                                </div>
                            </div>


                        </div>


                    </div>
                    <br>
                    <div class="footer grid cols-2">
                        <div>
                            <a href="signin.php" class="create-account">
                                Already have an account?
                            </a>
                        </div>
                        <input type="submit" class="button-right-1" name="save" value="SUBMIT">
                    </div>
                </div>
            </div>
        </form>
    </div>
    <!-- display message -->
    <?php if (isset($_SESSION['account_request_success']) && $_SESSION['account_request_success']) { ?>
        <div id="myModal" class="modal" style="display: block;">
            <div class="modal-content">
                <div class="modal-header">
                    ACCOUNT REQUEST SUBMITTED SUCCESSFULLY
                    <span class="close"><a href="https://dm3system.com">&times;</a></span>
                </div>
                <div class="modal-body">
                    <p><b>Your account request has been successfully submitted.</b></p>
                    <p>Please allow some time for the administrator to review and approve your request.</p>

                    <p>
                    <p>Below are your account details:</p>
                    <p><b>Account Number:</b> <?= htmlspecialchars($_SESSION['account_info']['account']) ?></p>
                    <p><b>Username:</b> <?= htmlspecialchars($_SESSION['account_info']['username']) ?></p>
                    <p><b>Business Name:</b> <?= htmlspecialchars($_SESSION['account_info']['bus_name']) ?></p>
                    <p>

                    <p>To check the status of your request, please log in to your account.</p>
                    <p>If you have any questions or need assistance, feel free to contact us at:</p>
                </div>
                <div class="modal-footer"></div>
            </div>
        </div>
        <script>
            function closeModal() {
                document.getElementById("myModal").style.display = "none";
            }
        </script>
        <?php
        // Clear session data so it doesn't persist
        unset($_SESSION['account_request_success']);
        unset($_SESSION['account_info']);
        ?>
    <?php } ?>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            function togglePasswordVisibility(passwordFieldId, toggleIconId) {
                const passwordInput = document.getElementById(passwordFieldId);
                const toggleIcon = document.getElementById(toggleIconId);

                if (!passwordInput || !toggleIcon) {
                    console.warn("Element not found:", passwordFieldId, toggleIconId);
                    return;
                }

                if (passwordInput.type === "password") {
                    passwordInput.type = "text";
                    toggleIcon.classList.remove("bx-show");
                    toggleIcon.classList.add("bx-hide");
                } else {
                    passwordInput.type = "password";
                    toggleIcon.classList.remove("bx-hide");
                    toggleIcon.classList.add("bx-show");
                }
            }

            document.getElementById("toggle-password").addEventListener("click", function () {
                togglePasswordVisibility("signup-password", "toggle-password");
            });

            document.getElementById("toggle-confirm-password").addEventListener("click", function () {
                togglePasswordVisibility("signup-confirm-password", "toggle-confirm-password");
            });
        });
    </script>
    <script>
        var loadFile = function (event) {
            var image = document.getElementById("output");
            image.src = URL.createObjectURL(event.target.files[0]);
        };
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const form = document.querySelector("form[action='controllers/RequestAccountAction.php']");
            const fileInput = document.getElementById("file");
            const imageContainer = document.querySelector(".image-input-container");

            form.addEventListener("submit", function (event) {
                // Remove previous border
                imageContainer.style.border = "";

                // Validate image input
                if (!fileInput.value) {
                    event.preventDefault(); // Stop form submission
                    imageContainer.style.border = "2px solid darkred";
                    imageContainer.scrollIntoView({
                        behavior: "smooth",
                        block: "center"
                    });
                }
            });
        });
    </script>


</body>

</html>