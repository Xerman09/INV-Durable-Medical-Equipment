<?php function script_list()
{

    global $parent; ?>
    <script src="<?= $parent ?>/assets/js/script.js?key=<?= time(); ?>"></script>
    <script src="<?= $parent ?>/assets/js/sidebar_navbar.js?key=<?= time(); ?>"></script>

<?php } ?>