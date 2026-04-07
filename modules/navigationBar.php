<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


function navigationBar()
{
    global $parent;
    require_once $parent . '/classes/BusinessManager.php';

    $manager = new BusinessManager();

    // Refresh session if needed
    if (!isset($_SESSION['list_of_business']) || count($_SESSION['list_of_business']) != $manager->getNumberOfBusinesses()) {
        $_SESSION['list_of_business'] = $manager->getAllBusinesses();
    }

    // Get businesses from session
    $businessList = $_SESSION['list_of_business'];

    $logo = $parent . "images/logo.png";
    $name = strtoupper($_SESSION['business_info']['name']);
    $user_image = $parent . "images/user.png"; // Default user image
    $logout_link = $parent . "logout.php";
?>
    <div class="navbar-container">
        <ul class="navbar">
            <!-- ICPEP-LOGO -->
            <li style="width: 7rem;">
                <div class="logo-container" style="margin:.4rem auto 1rem;">
                    <img srcset="<?= $logo ?>" alt="<?= $name ?>-logo" loading="lazy">
                </div>
            </li>

            <!-- ICPEP-NAME-->
            <li class="system-name" style="height: 3.25rem;">
                <a href="<?= $parent ?>dashboard.php"><?= $name ?></a>
            </li>

            <!-- USER PROFILE PICTURE -->

            <li class="right">
                <button id="option-modal-button" aria-label="user-profile">
                    <div class="user-profile-pic">
                        <img src="<?= $user_image ?>" alt="user-profile-picture" loading="lazy">
                    </div>
                </button>
            </li>
            <?php if($_SESSION['role'] == 'superadmin'){ ?>
                <li class="right" title="Change Business Access">
                    <button id="business-modal-button">
                        <p>
                            <?= $_SESSION['business_info']['name']; ?>
                        </p>
                    </button>
                </li>
            <?php } ?>
            <li class="right">
                <p><?= $_SESSION['username'] ?? 'Guest' ?></p>
            </li>

        </ul>
        <style>

        </style>
        <!-- CHANGE BUSINESS -->
        <style>
            .business-list {
                margin-top: 0.5rem;
            }

            .bus-info {
                padding: 0.5rem;
                border: 1px solid gray;
                margin-bottom: 0.25rem;
            }
        </style>
        <div id="businesses" class="option-modal" style="display: none;">
            <div class="manageContainer r-2_5rem">
                <br>
                <h3>Change Business Access</h3>
                <div class="business-list" id="business-list">
                    <a href='<?= $parent ?>modules/changeBusiness.php?acc_no=1'>
                        <div class="bus-info">
                            ALL
                        </div>
                    </a>
                    <?php foreach ($businessList as $bus) {
                        $bus_acc_no = $bus['acc_no'] ?>
                        <a href='<?= $parent ?>modules/changeBusiness.php?acc_no=<?= $bus_acc_no ?>'>
                            <div class="bus-info">
                                <?= $bus_acc_no ?> | <?= strtoupper($bus['name']) ?>
                            </div>
                        </a>
                    <?php } ?>
                </div>
            </div>
        </div>

        <!-- OPTION-MODAL -->
        <div id="option-modal" class="option-modal">
            <div class="manageContainer">
                <div class="user-information-container con-with-sh">
                    <a href="">
                        <div class="profile-picture">
                            <img src="<?= $user_image ?>" alt="user-profile-picture">
                        </div>
                    </a>
                    <div class="user-information">
                        <div class="user-id-name nowrap">
                            <?= $_SESSION['username'] ?? 'Guest' ?>
                        </div>
                        <div class="user-position">
                            <!-- Optional: Add position/role here -->
                        </div>
                    </div>
                </div>
                <div class="line"></div>
                <div class="option-container">
                    <div class="responsive_manageContainer"></div>
                    <?= manageOptionContainer($logout_link, 'LOG OUT', 'logout', 'bx bx-log-out'); ?>
                </div>
            </div>
        </div>


    </div>

<?php
}
?>

<?php

function manageOptionContainer($link, $label, $modalInfo, $icon = '')
{
    echo '
                        <div class="options">
                            <a class="con-with-sh" href="' . $link . '?modal=' . $modalInfo . '" aria-label="' . $label . '">
                                <div class="option-icon">
                                    <i class="' . $icon . '"></i>
                                </div>
                                <div class="option-label">
                                    ' . $label . '
                                </div>
                            </a>
                        </div>
        ';
}
?>