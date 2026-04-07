<?php function cleanData($data)
{
    // Trim whitespace from beginning and end
    $data = trim($data);

    // Convert special characters to HTML entities to prevent XSS
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');

    return $data;
}
?>
<?php function navbar()
{
    global $parent;
    require_once $parent . '/classes/BusinessManager.php';

    $manager = new BusinessManager();

    // Refresh session if needed
    if (!isset($_SESSION['list_of_business']) || count($_SESSION['list_of_business']) != $manager->getNumberOfBusinesses()) {
        $_SESSION['list_of_business'] = $manager->getAllBusinesses();
    }
    $businessList = $_SESSION['list_of_business'];

    $business_name = $_SESSION['business_info']['name'];
    $username = cleanData($_SESSION['username']);
    $avatar = substr($username, 0, 3); ?>
    <header class="header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <a href="<?= $parent ?>dashboard.php">
                <h2>
                    <span class="color-dark business-title">
                        <?= $_SESSION['business_info']['name'] ?>
                    </span>
                </h2>
            </a>
        </div>

        <div class="header-right">
            <!-- CHANGE BUSINESS -->
            <div class="business-profile" id="businessProfile">
                <div class="business-info">
                    <div class="business-name"><?= strtoupper($business_name) ?></div>
                    <div class="business-role">CHANGE BUSINESS</div>
                </div>
                <i class="fas fa-chevron-down" style="color: #94a3b8; font-size: 0.8rem;"></i>
            </div>

            <!-- LIST OF BUSINESS -->
            <div class="business-dropdown" id="businessDropDown" style="right: 15rem; width: 15rem;">
                <a href='<?= $parent ?>modules/changeBusiness.php?acc_no=1'>
                    ALL
                </a>
                <?php foreach ($businessList as $bus) {
                    $bus_acc_no = $bus['acc_no'] ?>
                    <a href='<?= $parent ?>modules/changeBusiness.php?acc_no=<?= $bus_acc_no ?>'>
                        <?= $bus_acc_no ?> | <?= strtoupper($bus['name']) ?>
                    </a>
                <?php } ?>
            </div>

            <div class="user-profile" id="userProfile">
                <div class="user-avatar"><?= $avatar ?></div>
                <div class="user-info">
                    <div class="user-name"><?= $username ?></div>
                    <div class="user-role"><?= strtoupper($_SESSION['role']) ?></div>
                </div>
                <i class="fas fa-chevron-down" style="color: #94a3b8; font-size: 0.8rem;"></i>
            </div>

            <!-- USER INFORMATION -->
            <div class="user-dropdown" id="userDropdown">
                <div class="user-profile" id="userProfile">
                    <div class="user-avatar"><?= $avatar ?></div>
                    <div class="user-info">
                        <div class="user-name"><?= $username ?></div>
                        <div class="user-role"><?= strtoupper($_SESSION['role']) ?></div>
                    </div>
                </div>
                <a href="<?= $parent ?>setting/change_appearance.php" class="dropdown-item">
                    <i class="fa-solid fa-palette"></i> APPEARANCE
                </a>
                <a href="<?= $parent ?>logout.php" class="dropdown-item">
                    <i class="fas fa-sign-out-alt"></i> LOGOUT
                </a>

            </div>

        </div>
    </header>

    <div class="version">
        <!-- MAIN.FEATURE.PATCH -->
        v1.1.17.1
    </div>

<?php } ?>