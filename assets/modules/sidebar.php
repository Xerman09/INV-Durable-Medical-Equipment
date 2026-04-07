<?php function sidebar($main_class = '', $sub_class = '')
{
    global $parent;
    $acc_no = $_SESSION['business_info']['acc_no']; ?>
    <aside class="sidebar" id="sidebar">
        <a href="<?= $parent ?>dashboard.php" style="color: white;">
            <div class="sidebar-header">
                <div class="logo color-dark">DM3</div>
                <div class="logo-text">DM3</div>
            </div>
        </a>
        <nav class="sidebar-nav">
            <div class="nav-section">
                <div class="nav-section-title">Management</div>
                <!-- DASHBOARD -->
                <a href="<?= $parent . 'dashboard.php' ?>"
                    class="nav-item <?= $main_class === 'dashboard' ? 'active' : '' ?>">
                    <i class="fa-solid fa-grip"></i>
                    <span class="nav-item-text">Dashboard</span>
                </a>
                <!-- DASHBOARD -->
                <a href="<?= $parent . 'INV/product_list.php' ?>"
                    class="nav-item <?= $main_class === 'add-product' ? 'active' : '' ?>">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span class="nav-item-text">PRODUCT</span>
                </a>
                <!-- DASHBOARD -->
                <a href="<?= $parent . 'INV/receiving.php' ?>"
                    class="nav-item <?= $main_class === 'receiving' ? 'active' : '' ?>">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span class="nav-item-text">RECEIVING</span>
                </a>
                <!-- DASHBOARD -->
                <a href="<?= $parent . 'INV/receiving_list.php' ?>"
                    class="nav-item <?= $main_class === 'receiving-list' ? 'active' : '' ?>">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span class="nav-item-text">RECEIVING LIST</span>
                </a>
                <!-- DASHBOARD -->
                <a href="<?= $parent . 'INV/report.php' ?>"
                    class="nav-item <?= $main_class === 'report' ? 'active' : '' ?>">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span class="nav-item-text">REPORT</span>
                </a>
                <a href="<?= $parent . 'INV/minmax_report.php' ?>"
                    class="nav-item <?= $main_class === 'minmax-report' ? 'active' : '' ?>">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span class="nav-item-text">MIN MAX REPORT</span>
                </a>
                <!-- DASHBOARD -->
                <a href="<?= $parent . 'delivery/for_delivery.php' ?>"
                    class="nav-item <?= $main_class === 'delivery' ? 'active' : '' ?>">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span class="nav-item-text">DELIVERY</span>
                </a>
            </div>
        </nav>
    </aside>
<?php } ?>

<?php
function allowedViewedContent($link, $sub_class, $key, $label, array $roles)
{
    if (!isset($_SESSION['role']))
        return;

    $userRole = strtolower(trim($_SESSION['role']));
    $allowedRoles = array_map('strtolower', $roles);

    if (in_array($userRole, $allowedRoles)) {
        sub_subitem($link, $sub_class, $key, $label);
    }
}
?>
<?php function sub_subitem($link, $sub_class, $key, $label)
{ ?>
    <a href="<?= $link ?>" class="nav-subitem <?= $sub_class === $key ? 'active' : '' ?>">
        <span class="nav-item-text"><?= strToUpper($label) ?></span>
    </a>
<?php } ?>