<?php
$parent = '../'; // Adjust the path as needed

require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
require_login();

// new include
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <?= link_list()?>
    <title>SWO DASHBOARD</title>
</head>

<body>
    <div class="dashboard-container" id="dashboardContainer">
        <div class="mobile-overlay" id="mobileOverlay"></div>
        <?= sidebar('swo') ?>
        <?= navbar() ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">SWO</h1>
            </div>
            <div class="dashboard">
                <?php
                cardContainer(
                    './swo_list.php',
                    'delivery-list',
                    'SWO LIST'
                );
                ?>
                <?php
                cardContainer(
                    './swo_posting.php',
                    'delivery-posting',
                    'SWO POSTING'
                );
                ?>
            </div>
        </main>
    </div>
    <?= script_list()?>

</body>

</html>