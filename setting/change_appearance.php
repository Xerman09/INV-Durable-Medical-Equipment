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
    <?= link_list() ?>
    <link href="<?= $parent ?>assets/css/setting/change_appearance.css?key=<?= time(); ?>" type="text/css"
        rel="stylesheet" />
    <title>APPEARANCE</title>
</head>

<body>
    <div class="dashboard-container" id="dashboardContainer">
        <div class="mobile-overlay" id="mobileOverlay"></div>
        <?= sidebar('') ?>
        <?= navbar() ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">CHANGE APPEARANCE</h1>
            </div>
            <form action="<?=$parent?>controllers/updateAppearance.php" method="POST">
                <div class="grid cols-2">
                    <?php
                    color_block_container('DEFAULT (BLUE)', 'blue', 'blue', ['1A2D42', '6499C1', 'AFD3EA', 'e0f2ff', 'f0faff']);
                    color_block_container('BLACK', 'black', 'black', ['0d0d0d', '4d4d4d', 'bfbfbf', 'e0e0e0', 'f5f5f5']);
                    color_block_container('RED', 'red', 'red', ['7f1d1d', 'f87171', 'fca5a5', 'fecaca', 'fee2e2']);
                    color_block_container('GREEN', 'green', 'green', ['1a3d2f', '2d6a4f', '52b788', 'd8f3dc', 'f0fdf4']);
                    color_block_container('ORANGE', 'orange', 'orange', ['7c2d12', 'b45309', 'f97316', 'fdba74', 'fff7ed']);
                    ?>
                </div>
                <br>
                <div class="flex-right">
                    <input type="submit" class="submit-button" value="UPDATE" name="update-appearance">
                </div>
            </form>
        </main>
    </div>
    <?= script_list() ?>

</body>

</html>
<?php function color_block_container($label, $id, $value, $colors = [], $add = '', $name = 'theme')
{ ?>
    <label for="<?= $id ?>">
        <div class="color-block-container">
            <div class="color-title pb-1rem">
                <input type="radio" name="<?= $name ?>" value="<?= $value ?>" id="<?= $id ?>"
                    <?= $_SESSION['business_info']['theme'] == $value ? 'checked' : '' ?> $add>
                <label for="<?= $id ?>"><?= $label ?></label>
            </div>
            <div class="grid cols-5 gap-0">
                <?php
                foreach ($colors as $color) {
                    color_block("$color");
                }
                ?>
            </div>
        </div>
    </label>

<?php } ?>