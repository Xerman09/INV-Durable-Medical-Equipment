<?php

/**
 * Generates an HTML input field with a label.
 *
 * This function creates a styled input field wrapped in a div with the class 'input-container-1'.
 * The input field includes a floating label for better user experience.
 *
 * @param string $name   The name and id attribute of the input field.
 * @param string $label  The label text for the input field.
 * @param string $type   (Optional) The input type (e.g., text, email, date). Default is 'text'.
 */
function input_1($name, $label, $type = 'text', $add = '', $id = '', $value = '', $input_class = '')
{
    $input_id = $id === '' ? $name : $id;
    ?>
    <div class="input-container-1">
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" class="<?= $input_class ?>" <?= $add ?> />
        <label for="<?= $name ?>"><?= $label ?></label>
    </div>
<?php } ?>

<?php function input_1l($name, $label, $type = 'text', $add = '', $id = '', $value = '', $icon = '', $div_class = '')
{
    $input_id = $id === '' ? $name : $id; ?>
    <div class="input-group <?= $div_class ?>">
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" <?= $add ?> />
        <i class="<?= $icon ?>"></i>
        <label for="<?= $name ?>"><?= $label ?></label>
    </div>
<?php } ?>

<?php
function input_2($name, $label, $type = 'text', $add = '', $id = "", $value = "", $icon = '', $div_class = '', $div_id = '')
{
    $input_id = $id === '' ? $name : $id; ?>
    <div class="input-container-2 <?= $div_class ?>" id="<?= $div_id ?>">
        <label for="<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" <?= $add ?> />
    </div>
<?php } ?>

<?php
function input_2_s($name, $label, $type = 'text', $add = '', $id = "", $value = "", $icon = '', $div_class = '', $div_id = '')
{
    $input_id = $id === '' ? $name : $id; ?>
    <div class="input-container-2 <?= $div_class ?>" id="<?= $div_id ?>" style="margin: 0.1rem; padding:0;">
        <label for="<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" <?= $add ?> />
    </div>
<?php } ?>

<?php
function input_3($name, $label, $type = 'text', $add = '')
{ ?>
    <div class="input-container-3">
        <label for="<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" <?= $add ?> />
    </div>
<?php } ?>

<?php
function input_4($name, $label, $type = 'text', $add = '', $id = '', $value = '')
{
    $input_id = $id === '' ? $name : $id;
    ?>
    <style>
        .input-container-4 input {
            border: 1px solid var(--primary);
            width: 100%;
            padding: 0.5rem;
        }
    </style>
    <div class="input-container-4">
        <label for="<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>"<?= $add ?> />
    </div>
<?php } ?>
<?php
function input_no_label($name, $label, $type = 'text', $add = '', $id = "", $value = "", $icon = '', $div_class = '')
{
    $input_id = $id === '' ? $name : $id; ?>
    <div class="input-container <?= $div_class ?>">
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" <?= $add ?> />
    </div>
<?php } ?>
<?php function input_autocomplete($name, $label, $id, $id_input, $id_div, $placeholder, $type = 'text', $add = '')
{ ?>
    <div class="autocomplete input-container-1">
        <label class="label-1" for="<?= $id ?>" style="transform: translateY(-175%);"><?= $label ?></label>
        <input type="text" id="<?= $id ?>" placeholder="<?= $placeholder ?>" autocomplete="off">
        <input type="hidden" name="<?= $name ?>" id="<?= $id_input ?>">
        <div id="<?= $id_div ?>" class="autocomplete-items hidden"></div>
    </div>
<?php } ?>
<?php function input_autocomplete_with_add($name, $label, $id, $id_input, $id_div, $placeholder, $onclick, $type = 'text', $add = '')
{ ?>
    <div class="autocomplete">
        <div class="input-container-1">
            <label class="label-1" for="<?= $id ?>" style="transform: translateY(-175%);"><?= $label ?></label>
            <input type="text" id="<?= $id ?>" placeholder="<?= $placeholder ?>" autocomplete="off" <?= $add ?>>
        </div>
        <input type="hidden" name="<?= $name ?>" id="<?= $id_input ?>" <?= $add ?>>
        <div id="<?= $id_div ?>" class="autocomplete-items hidden"></div>
        <button type="button" onclick="<?= $onclick ?>">ADD NEW</button>
    </div>
<?php } ?>
<?php function input_autocomplete_with_add_4($name, $label, $id, $id_input, $id_div, $placeholder, $onclick, $type = 'text', $add = '')
{ ?>
    <div class="autocomplete">
        <div class="input-container-4">
            <label class="label-1" for="<?= $id ?>" style="transform: translateY(-175%);"><?= $label ?></label>
            <input type="text" id="<?= $id ?>" placeholder="<?= $placeholder ?>" autocomplete="off" <?= $add ?>>
        </div>
        <input type="hidden" name="<?= $name ?>" id="<?= $id_input ?>" <?= $add ?>>
        <div id="<?= $id_div ?>" class="autocomplete-items hidden"></div>
        <button type="button" onclick="<?= $onclick ?>">ADD NEW</button>
    </div>
<?php } ?>

<?php function submit_button($id, $label, $onclick = '', $type = 'button')
{ ?>
    <button type="<?= $type ?>" class="submit-button" id="<?= $id ?>" onclick="<?= $onclick ?>">
        <?= $label ?>
    </button>
<?php } ?>
<?php function cardContainer($link, $svg, $label)
{
    global $parent;

    ?>
    <a href="<?= $link ?>"><!--Card Container-->
        <div class="card-container">
            <div class="icon">
                <img src="<?= $parent ?>images/<?= $svg ?>.svg" alt="card-icon">
            </div>
            <div class="description">
                <?= $label ?>
            </div>
        </div>
    </a>
<?php } ?>

<?php
function textarea_1($name, $label, $type = 'text', $add = '', $id = '')
{
    $textarea_id = $id === '' ? $name : $id; ?>
    <div class="input-container-1">
        <textarea type="<?= $type ?>" id="<?= $textarea_id ?>" name="<?= $name ?>" <?= $add ?>></textarea>
        <label for="<?= $name ?>"><?= $label ?></label>
    </div>
<?php } ?>
<?php function textarea_4($name, $label, $add = '', $id = '', $value = '')
{
    $textarea_id = $id === '' ? $name : $id;
    ?>
    <style>
        .input-container-4 textarea {
            border: 1px solid var(--primary);
            width: 100%;
            padding: 0.5rem;
        }
    </style>
    <div class="input-container-4">
        <label for="<?= $name ?>"><?= $label ?></label>
        <textarea type="text" id="<?= $textarea_id ?>" name="<?= $name ?>" <?= $add ?>><?= $value ?></textarea>
    </div>
<?php } ?>
<?php
function select_1($name, $label, $options = [], $add = '', $onclick = [])
{ ?>
    <div class="select-container-1">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php
            $i = 0;
            foreach ($options as $value => $text) {
                $click = isset($onclick[$i]) ? 'onclick="' . $onclick[$i] . '"' : '';
                ?>
                <option <?= $click ?> value="<?= $value ?>"><?= $text ?></option>
                <?php
                $i++;
            }
            ?>
        </select>
    </div>
<?php } ?>


<?php function select_1_sameval($name, $label, $options = [], $add = '')
{ ?>
    <div class="select-container-1">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php foreach ($options as $value => $text) { ?>
                <option value="<?= $text ?>"><?= $text ?></option>
            <?php } ?>
        </select>
    </div>
<?php } ?>
<?php
function select_2($name, $label, $options = [], $add = '', $onclick = [])
{ ?>
    <div class="select-container-2">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php
            $i = 0;
            foreach ($options as $value => $text) {
                $click = isset($onclick[$i]) ? 'onclick="' . $onclick[$i] . '"' : '';
                ?>
                <option <?= $click ?> value="<?= $value ?>"><?= $text ?></option>
                <?php
                $i++;
            }
            ?>
        </select>
    </div>
<?php } ?>
<?php function select_2_sameval($name, $label, $options = [], $add = '')
{ ?>
    <div class="select-container-2">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php foreach ($options as $value => $text) { ?>
                <option value="<?= $text ?>"><?= $text ?></option>
            <?php } ?>
        </select>
    </div>
<?php } ?>
<?php function select_4_sameval($name, $label, $options = [], $add = '', $option_id = 0)
{ ?>
    <div class="select-container-4">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php foreach ($options as $value => $text) { ?>
                <option value="<?= $text ?>" id="<?= $option_id === 1 ? $text : ''; ?>"><?= $text ?></option>
            <?php } ?>
        </select>
    </div>
<?php } ?>
<?php function select_with_add_button($name, $label, $select_id = '', $onclick = '', $options = [], $option_id = 0)
{ ?>
    <div class="select-container-4">
        <div class="select-title"><?= $label ?></div>
        <div class="grid cols-p8-p2 select-no-label">
            <select id="<?= $select_id ?>">
                <?php foreach ($options as $value => $text) { ?>
                    <option value="<?= $text ?>" id="<?= $option_id === 1 ? $text : ''; ?>"><?= $text ?></option>
                <?php } ?>
            </select>
            <button onclick="<?= $onclick ?>" class="add-button" type="button"><i class='bx bx-plus'></i></button>
        </div>
    </div>
<?php } ?>
<?php function select_with_add_button_s_2($name, $label, $select_id = '', $onclick = '')
{ ?>
    <div class="select-container-2" style="margin: 0.1rem; padding:0;">
        <div class="select-title"><?= $label ?></div>
        <div class="grid cols-p8-p2 select-no-label">
            <select id="<?= $select_id ?>" style="padding: 0.1rem 0.25rem;"></select>
            <button onclick="<?= $onclick ?>" class="add-button" type="button"><i class='bx bx-plus'></i></button>
        </div>
    </div>
<?php } ?>
<?php function select_no_label_with_add_button($name, $select_id = '', $onclick = '', $button_id = '')
{ ?>
    <div class="grid cols-p9-p1 select-no-label">
        <select id="<?= $select_id ?>" name="<?= $name ?>"></select>
        <button onclick="<?= $onclick ?>" class="add-button" id="<?= $button_id ?>" type="button"><i
                class='bx bx-plus'></i></button>
    </div>
<?php } ?>
<?php function checkbox_1($name, $label, $add = '', $id = '')
{
    $input_id = $id === '' ? $name : $id;
    ?>
    <span>
        <input type="checkbox" id="<?= $input_id ?>" name="<?= $name ?>" style="margin-right: 5px;" <?= $add ?>>
        <label for="<?= $input_id ?>" style="font-size: 15px; cursor: pointer;">
            <?= $label ?>
        </label>
    </span>
<?php } ?>

<?php function alert_error($msg)
{ ?>
    <div class="alert" id="alertBox">
        <span class="closebtn" onclick="this.parentElement.style.display='none';">&times;</span>
        <?= $msg ?>
    </div>
<?php } ?>

<?php function alet_success($msg, $id)
{ ?>
    <div class="alert" id="<?= $id ?>">
        <span class="closebtn" onclick="this.parentElement.style.display='none';">&times;</span>
        <?= $msg ?>
    </div>
<?php } ?>

<?php
function canAccess(array $allowedRoles): bool
{
    if (!isset($_SESSION['role'])) {
        return false; // No role in session, deny access
    }

    $userRole = strtolower(trim($_SESSION['role'])); // Normalize case and spaces
    $normalizedRoles = array_map('strtolower', $allowedRoles); // Normalize allowed roles

    return in_array($userRole, $normalizedRoles);
}
?>
<?php function double_left_arrow()
{ ?>
    <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
        <path d="M18.41 16.59 13.83 12l4.58-4.59L16 6l-6 6 6 6zM6 6h2v12H6z" />
    </svg>
<?php } ?>
<?php function left_arrow()
{ ?>
    <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
        <path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z" />
    </svg>
<?php } ?>
<?php function right_arrow()
{ ?>
    <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
        <path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z" />
    </svg>
<?php } ?>

<?php function double_right_arrow()
{ ?>
    <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
        <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6zM16 6h2v12h-2z" />
    </svg>
<?php } ?>


<?php function loading($id = 'loading-spinner', $label = 'Loading... Please wait')
{ ?>
    <div id="<?= $id ?>" style="text-align:center; margin-top:10px; display: none;">
        <div class="spinner"></div>
        <p><?= $label ?></p>
    </div>
<?php } ?>

<?php
function acc_no($redirectPath = 'signin.php')
{
    if (!isset($_SESSION['business_info']['acc_no']) || empty($_SESSION['business_info']['acc_no'])) {
        // Destroy session
        session_unset();
        session_destroy();

        // Redirect with flexible path
        header("Location: $redirectPath");
        exit();
    }

    // Return acc_no if valid
    return $_SESSION['business_info']['acc_no'];
}
?>
<?php
function getUsername($redirectPath = 'signin.php')
{
    if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
        // Destroy session
        session_unset();
        session_destroy();

        // Redirect with flexible path
        header("Location: $redirectPath");
        exit();
    }

    // Return acc_no if valid
    return $_SESSION['username'];
}
?>
<?php function color_block($color)
{
    echo "<div class='color-block' style='background: #$color ;'></div>";
} ?>

<?php function dashboard_stat($id, $title, $classes ='')
{ ?>
    <div class="stats-content <?= $classes ?>">
        <div class="number" id="<?= $id ?>">
        </div>
        <div class="title txt-ctr">
            <?= $title ?>
        </div>
    </div>
<?php } ?>
<?php 
function label_data_1($label, $data, $id = '')
{ ?>
    <div class="label-data-1">
        <div class="label">
            <?= $label ?>
        </div>
        <div class="data" id="<?= $id?>">
            <?= $data ?>
        </div>
    </div>
<?php } ?>