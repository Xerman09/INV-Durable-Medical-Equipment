<?php

function sideBar()
{
    global $parent;

    $prt = str_replace('/', '', $parent);
    ?>

    <ul class='sidebar'>
        <?= sideBarContent('swo_list.php', 'delivery-list', 'SWO LIST') ?>
        <?= sideBarContent('swo_posting.php', 'delivery-posting', 'SWO POSTING') ?>
    </ul>
<?php } ?>

<?php
function sideBarContentLimit($link, $svg, $label, array $roles)
{
    if (!isset($_SESSION['role']))
        return;

    $userRole = strtolower(trim($_SESSION['role']));
    $allowedRoles = array_map('strtolower', $roles);

    if (in_array($userRole, $allowedRoles)) {
        sideBarContent($link, $svg, $label);
    }
}

function sideBarContentExclude($link, $svg, $label, array $roles)
{
    if (!isset($_SESSION['role']))
        return;

    $userRole = strtolower(trim($_SESSION['role']));
    $excludedRoles = array_map('strtolower', $roles);

    if (!in_array($userRole, $excludedRoles)) {
        sideBarContent($link, $svg, $label);
    }
}
?>


<?php function sideBarContent($link, $svg, $label)
{
    global $parent;
    ?>

    <li>
        <a class='' href='<?= $link ?>'>
            <div class='sidebar-container'>
                <div class='sidebar-icon' style='width: 1.4rem; height: 1.4rem; margin: 0 auto;'>
                    <img src='<?= $parent ?>/images/<?= $svg ?>.svg' alt='icon' style='width: 100%; height: 100%;'>
                </div>
                <div class='sidebar-description' style='margin-top: 0.5rem;'>
                    <p><?= $label ?></p>
                </div>
            </div>
        </a>
    </li>

<?php } ?>