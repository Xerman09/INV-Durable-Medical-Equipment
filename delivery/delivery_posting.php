<?php

$parent = '../'; // Adjust the path as needed

$delivered_by = ['', 'LF', 'RD', 'SK', 'WL'];
$deliver_truck = ['', 'ASTRO', 'FORD', 'HONDA', 'WALK IN'];

require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
require_login();

// new include
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

$gender = ['Male', 'Female'];
if (isset($_POST['submit'])) {
    print_r($_POST);
}

$error = $success = [];
if (isset($_GET['error']) and isset($_GET['code'])) {
    if ($_GET['error'] == 'duplicate') {
        $code = $_GET['code'];
        array_push($error, "Procedure Code <strong>$code</strong> is already used!");
    }
}
if (isset($_GET['id']) and isset($_GET['iid'])) {
    $hashed_id = htmlspecialchars($_GET['id']);
    // Verify
    if (password_verify('admin@dm3system.com_delivery_posting', $hashed_id)) {
        $barcode = htmlspecialchars($_GET['iid']);
    } else {
        header('location: ../dashboard.php');
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <?= link_list() ?>
    <title>DELIVERY POSTING</title>
    <Style>
        .alert {
            padding: 20px;
            background-color: #f44336;
            color: white;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .closebtn {
            margin-left: 15px;
            color: white;
            font-weight: bold;
            float: right;
            font-size: 22px;
            line-height: 20px;
            cursor: pointer;
            transition: 0.3s;
        }

        .closebtn:hover {
            color: black;
        }
    </Style>
    <style>
        .cols {
            grid-template-columns: 8rem auto;
        }

        #upload-delivery-barcode,
        #new-delivery-barcode,
        #view-delivery-barcode {
            display: none;
        }

        .submit-button {
            width: 7rem;
        }

        .container-1 {
            background: white;
            box-shadow: var(--box-shadow);
        }

        .container-1 .header {
            position: relative;
            margin: 1rem 0;
            padding: 1rem 1rem;
            border: 0px;
            box-shadow: none;
        }

        .container-1 .header .header-title {
            font-size: 1.5rem;
            font-weight: 700;
            padding: 0 1rem;
            background: white;
            z-index: 1;
            margin-left: 5rem;
            color: var(--dark-color);
        }

        .container-1 .header .line {
            position: absolute;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--dark-color);
            width: calc(100% - 2rem);
        }

        .container-1 .body {
            padding: 0 1rem 1rem;
        }

        .width-15rem {
            width: 15rem;
        }
    </style>
    <style>
        .wrap {
            max-width: 560px;
            margin: 0 auto;
        }

        .title {
            font-size: 20px;
            margin-bottom: 8px;
        }

        .pad {
            border: 2px dashed #888;
            border-radius: 8px;
            touch-action: none;
        }

        .row {
            margin-top: 12px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        button {
            padding: 8px 14px;
            cursor: pointer;
        }

        .note {
            color: #666;
            font-size: 12px;
            margin-top: 8px;
        }
    </style>

</head>

<body>
    <div class="dashboard-container" id="dashboardContainer">
        <div class="mobile-overlay" id="mobileOverlay"></div>
        <?= sidebar('delivery', 'delivery-posting') ?>
        <?= navbar() ?>
        <main class="main-content">
            <div class="page-header">
                <?php !empty($error) && array_map('alert_error', $error); ?>
                <h1 class="page-title">DELIVERY POSTING</h1>
            </div>

            <div>
                <form id="deliveryForm">
                    <div class="grid cols-2">
                        <?= input_4('barcode', 'Barcode:', '', 'Required'); ?>
                        <?= input_4('note', 'PORTAL NO.:', '', '', 'barcode-note'); ?>
                    </div>
                </form>
                <br>
                <div class="container-2">
                    <div class="header">
                        DELIVERY INFORMATION
                    </div>
                    <div class="body">
                        <?= label_data_1('PATIENT NAME:', '', 'patient-name') ?>
                        <?= label_data_1('PATIENT ADDRESS:', '', 'patient-address') ?>
                        <?= label_data_1('DELIVERY STATUS:', '', 'delivery-status'); ?>
                        <?= label_data_1('DELIVERED BY:', '', 'delivered-by') ?>
                        <?= label_data_1('DELIVERY DATE:', '', 'delivery-date'); ?>
                    </div>
                </div>
                <div class="res-table">
                    <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                        id="list-of-items">
                        <thead>
                            <tr style="background: #f4f6fa;">
                                <th style="border:1px solid #ccc; padding:5px 8px;">Code</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Description</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Qty</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Updated</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Delivered</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Serial#/Lot#</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Exp Date</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">DB</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">DT</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Serial Number</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="12"
                                    style="border:1px solid #ccc; padding:10px 8px; text-align: center; font-size: 1.25rem;">
                                    Please Input Barcode</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <form id="update-item-form">
                    <div class="grid cols-2" style="margin-top: 2rem;">
                        <div id='item-add-detials' style="display: none;">
                            <input class="hidden" id="item-id" name="id">
                            <?= input_2('lot', 'Lot Number:', '', '', '', '', '', 'cols') ?>
                            <?= input_2('serial_number', 'Serial Number:', '', '', '', '', '', 'cols') ?>
                            <?= input_2('exp_date', 'Expiration Date:', 'date', '', '', '', '', 'cols') ?>
                            <div class="flex-right">
                                <?= submit_button('update-item-info', 'SAVE', '', 'submit') ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="signature-pad" id="signature-pad">
                <div class="title">Please sign below</div>
                <canvas id="sig" class="pad" height="240"></canvas>

                <div class="row">
                    <?= submit_button('clearBtn', 'CLEAR') ?>
                    <?= submit_button('', 'ACCEPT', "openModal('confirm-delivered-modal')") ?>
                </div>
                <div id="result" class="note"></div>

            </div>
        </main>
    </div>
    <div id="delivered-modal" class="modal">
        <div class="modal-content" style="width: 25rem;">
            <div class="modal-header">
                <p>DELIVERED</p>
                <span class="close" onclick="closeModal('delivered-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <div id="success-result"></div>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <div></div>
                    <?= submit_button('save-patient-swo', 'OK', "closeModal('delivered-modal')") ?>
                </div>
            </div>
        </div>
    </div>
    <!-- CONFIRM DELIVERED -->
    <div id="confirm-delivered-modal" class="modal">
        <div class="modal-content" style="width: 25rem;">
            <div class="modal-header">
                <p>MARK AS DELIVERED<span id="patient_name_notes"></span></p>
                <span class="close" onclick="closeModal('confirm-delivered-modal')">&times;</span>
            </div>
            <div class="modal-body">
                ARE YOU SURE YOU WANT TO MARK IT AS DELIVERED?
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('confirm-delivered-modal')") ?>
                    <?= submit_button('saveBtn', 'CONFIRM', "saveDelivery()", '') ?>
                </div>
            </div>
        </div>
    </div>
    <?php include_once '../modules/modals/upload_barcode_files.php'; ?>
    <!-- LIST OF SCRIPT -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <?php script_list() ?>
    <script src="<?= $parent ?>/assets/js/delivered/delivered.js?key=<?= time(); ?>"></script>
    <script src="<?= $parent ?>/assets/js/delivered/posting.js?key=<?= time(); ?>"></script>
    <script src="<?= $parent ?>/assets/js/others/barcode_files.js?key=<?= time(); ?>"></script>
    <!-- LIST OF SCRIPT -->
    <script>
        <?php if (!$barcode == '') { ?>
            fetchBarcodeItem('<?= $barcode ?>');
        <?php } ?>
    </script>
    <script>
        const signature_pad = get('#signature-pad');
        const succes_delivered_modal = get('#delivered-modal');
        const confirm_deliver_modal = get('#confirm-delivered-modal');
        const success_note = get('#success-result');
        (() => {
            const canvas = document.getElementById('sig');
            const ctx = canvas.getContext('2d');
            // Ensure a sensible width (optional — you can also set width attr in HTML)
            if (!canvas.getAttribute('width')) canvas.width = 520;
            if (!canvas.getAttribute('height')) canvas.height = 240;

            ctx.lineWidth = 2;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#111';

            let drawing = false,
                lastX = 0,
                lastY = 0;
            const getPos = (e) => {
                const r = canvas.getBoundingClientRect();
                return e.touches && e.touches.length ? {
                    x: e.touches[0].clientX - r.left,
                    y: e.touches[0].clientY - r.top
                } : {
                    x: e.clientX - r.left,
                    y: e.clientY - r.top
                };
            };

            const start = (e) => {
                e.preventDefault();
                drawing = true;
                ({
                    x: lastX,
                    y: lastY
                } = getPos(e));
            };
            const move = (e) => {
                if (!drawing) return;
                e.preventDefault();
                const {
                    x,
                    y
                } = getPos(e);
                ctx.beginPath();
                ctx.moveTo(lastX, lastY);
                ctx.lineTo(x, y);
                ctx.stroke();
                lastX = x;
                lastY = y;
            };
            const end = () => {
                drawing = false;
            };

            canvas.addEventListener('mousedown', start);
            canvas.addEventListener('mousemove', move);
            window.addEventListener('mouseup', end);
            canvas.addEventListener('touchstart', start, {
                passive: false
            });
            canvas.addEventListener('touchmove', move, {
                passive: false
            });
            canvas.addEventListener('touchend', end);

            const resultEl = document.getElementById('result');

            document.getElementById('clearBtn').onclick = () => {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                resultEl.textContent = '';
            };

            document.getElementById('saveBtn').onclick = async (ev) => {
                ev.preventDefault();

                // 1) Check canvas has ink
                const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
                let hasInk = false;
                for (let i = 3; i < pixels.length; i += 4) {
                    if (pixels[i] !== 0) {
                        hasInk = true;
                        break;
                    }
                }
                if (!hasInk) {
                    resultEl.textContent = 'Please draw a signature first.';
                    return;
                }

                // 2) Save signature PNG to disk
                const dataUrl = canvas.toDataURL('image/png');
                resultEl.textContent = 'Saving signature...';
                let filePath;
                try {
                    const barcode = document.querySelector('input[name="barcode"]')?.value?.trim() || '';
                    if (!barcode) {
                        resultEl.textContent = 'Missing barcode.';
                        return;
                    }

                    const sigRes = await fetch('../modules/save_signature.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            image_data_url: dataUrl,
                            barcode: barcode
                        })
                    });

                    const sigData = await sigRes.json();
                    if (!sigRes.ok || !sigData.success) {
                        resultEl.textContent = 'Failed saving signature: ' + (sigData.message || 'Server error');
                        return;
                    }
                    filePath = sigData.file_path; // relative path to saved PNG
                } catch (e) {
                    resultEl.textContent = 'Network error while saving signature.';
                    return;
                }

                // 3) Send update to barcodes
                // collect the form values you care about
                const barcode = document.querySelector('input[name="barcode"]')?.value?.trim() || '';
                const note = document.querySelector('input[name="note"]')?.value?.trim() || '';
                if (!barcode) {
                    resultEl.textContent = 'Missing barcode.';
                    return;
                }

                const formData = new FormData();
                formData.append('barcode', barcode);
                if (note) formData.append('note', note);
                formData.append('esignature', filePath); // this is the path to the PNG

                resultEl.textContent = 'Updating delivery...';
                try {
                    const updRes = await fetch('../modules/delivery/updateBarcodeInfo.php', {
                        method: 'POST',
                        body: formData
                    });
                    const updData = await updRes.json();
                    if (!updRes.ok || !updData.success) {
                        resultEl.textContent = 'Update failed: ' + (updData.error || 'Server error');

                        return;
                    }
                    console.log(updData);
                    const updated_data = updData.data;
                    get('#delivery-status').textContent = checkNull(updated_data.status);
                    get('#delivered-by').textContent = checkNull(updated_data.delivered_by);
                    get('#delivery-date').textContent = formatDateTimeToDDMMYYYY(updated_data.deliver_date);
                    success_note.innerHTML = 'Success! Marked as <b>DELIVERED</b>.';
                    signature_pad.style.display = 'none';
                    succes_delivered_modal.style.display = 'block';
                    confirm_deliver_modal.style.display = 'none';

                    // optional: disable Accept button, or refresh item details here.
                } catch (e) {
                    resultEl.textContent = 'Network error while updating delivery.';
                }
            };
        })();
    </script>


</body>

</html>

<!-- 
Lot Number:
Serial Number:
Expiration Date:

-->