<?php function add_doctor_modal()
{ ?>
    <div class="alert alert-doctor" id="alertBox" style="display: none;">
        <span class="closebtn" onclick="this.parentElement.style.display='none';">×</span>
        Doctor already exists
    </div>
    <span>
        <input type="checkbox" id="status" name="status" style="margin-right: 5px;">
        <label for="status" style="font-size: 15px; cursor: pointer;">Doctor Inactive</label>
    </span>

    <div class="doctor-information">
        <div class="information-box">
            <div class="line-1 gap-2">
                <?= input_1('last-name', 'Last Name:', 'text', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required') ?>
                <?= input_1('first-name', 'First Name:', 'text', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required') ?>
                <?= input_1('middle-name', 'MI:', 'text', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();"') ?>
                <?= input_1('taxonomy', 'Taxonomy:', 'text') ?>
            </div>
            <div class="line-2 gap-2">
                <?= input_1('street_add', 'Street Address:', 'text', '') ?>
            </div>
            <div class="line-3 gap-2">
                <?= input_1('city', 'City:', 'text', '') ?>
                <?= input_1('state', 'State:', 'text', '') ?>
                <?= input_1('zip', 'Zip:', 'text', '') ?>
            </div>
            <div class="line-4 gap-2">
                <?= input_1('phone', 'Phone:', 'text', '', '', '', 'phone-format') ?>
                <?= input_1('fax', 'Fax:', 'text', '', '', '', 'fax-format') ?>
            </div>
            <div class="line-5 gap-2">
                <?= input_1('initials', 'Initials:', 'text') ?>
                <?= input_1('type', 'Doctor Type:', 'text') ?>
                <?= input_1('email', 'Email Address:', 'email') ?>
            </div>
            <div class="line-6 gap-2">
                <?= input_1('upin', 'UPIN:', 'text') ?>
                <?= input_1('medicaid', 'Medicaid #:', 'text') ?>
                <?= input_1('npi', 'NPI:', 'text', 'required') ?>
            </div>
            <div class="line-7 gap-2">
                <?= input_1('tax_id', 'Tax ID:', 'text') ?>
                <?= input_1('other_id', 'Other ID:', 'text') ?>
                <?= input_1('qual', 'Qual:', 'text') ?>
            </div>
        </div>
        <div class="information-box">
            <?= textarea_1('comments', 'Comments:', 'text', 'rows="10"') ?>
        </div>
    </div>
<?php } ?>

<?php function add_insurance_modal()
{
    global $insurance_claim_type, $fee_schedule, $payment_source;
    ?>
    <style>
        .grid-2-s60-s40 {
            display: grid;
            grid-template-columns: 58% 40%;
            gap: 2%
        }
    </style>
    <div class="alert alert-insurance" id="alertBox" style="display: none;">
        <span class="closebtn" onclick="this.parentElement.style.display='none';">×</span>
        Insurance company already exists
    </div>
    <div class="grid-2-s60-s40">
        <div class="drop-body-1">
            <div class="line-s100">
                <?= input_1('insurance_name', 'Insurance Name', 'text', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required') ?>
            </div>
            <div class="line-s100">
                <?= input_1('street_address', 'Street Address', 'text', '') ?>
            </div>
            <div class="line-s50-s10-s25 gap-2">
                <?= input_1('city', 'City:', 'text') ?>
                <?= input_1('state', 'State:', 'text') ?>
                <?= input_1('zip', 'Zip', 'text') ?>
            </div>
            <div>
                <?= input_1('phone', 'Phone:', '', '', '', '', 'phone-format'); ?>
            </div>
            <div class="line-s25-s60 gap-2">
                <?= input_1('payer_id', 'Payer ID:', '') ?>
                <?= select_1('claim_type', 'Claim Type:', $insurance_claim_type) ?>
            </div>
            <div class="line-s25-s60 gap-2">
                <?= select_1('fee_schedule', 'Fee Schedule:', $fee_schedule); ?>
                <?= select_1('payment_source', 'Payment Source:', $payment_source) ?>
            </div>
            <div class="line-s24-s24-s24-s24 gap-2">
                <?= input_1('npi', 'NPI:', 'number'); ?>
                <?= input_1('tax_id', 'Tax ID:') ?>
                <?= input_1('legacy_num', 'Legacy Num:', 'number') ?>
                <?= input_1('taxonomy', 'Taxonomy:') ?>
            </div>
            <div class="line-s100" style="padding-top: 1rem;">
                <span>
                    <input type="checkbox" id="using_evv" name="using_evv" style="margin-right: 5px;">
                    <label for="using_evv" style="font-size: 15px; cursor: pointer;">Using
                        EVV</label>
                </span>
            </div>
        </div>
        <div class="drop-body-1">
            <div class="line-s50-s50 gap-2">
                <div>
                    <span>
                        <input type="checkbox" id="allow_legacy" name="allow_legacy" style="margin-right: 5px;">
                        <label for="allow_legacy" style="font-size: 15px; cursor: pointer;">Allow
                            Legacy
                            Inactive</label>
                    </span>
                </div>
                <div>
                    <span>
                        <input type="checkbox" id="insurance_inactive" name="insurance_inactive" style="margin-right: 5px;">
                        <label for="insurance_inactive" style="font-size: 15px; cursor: pointer;">Insurance
                            Inactive</label>
                    </span>
                </div>
            </div>
            <div class="line-s100" style="height: 10rem;">
                <?= textarea_1('comment', 'Comments') ?>
            </div>
            <b>Claim Defaults</b>
            <div class="grid cols-2">
                <div>
                    <p>Federal Tax ID</p>
                    <span>
                        <input type="radio" id="" name="federal_tax_id" value='SSN' style="margin-right: 5px;" checked>
                        <label for="patient-status" style="font-size: 15px; cursor: pointer;">SSN</label>
                    </span>
                    <span>
                        <input type="radio" id="" name="federal_tax_id" value="EIN" style="margin-right: 5px;">
                        <label for="patient-status" style="font-size: 15px; cursor: pointer;">EIN</label>
                    </span>
                </div>
                <div>
                    <span>
                        <input type="checkbox" id="accept_assignment" name="accept_assignment" style="margin-right: 5px;">
                        <label for="accept_assignment" style="font-size: 15px; cursor: pointer;">Accept
                            Assignment</label>
                    </span>
                </div>
            </div>
        </div>
    </div>
<?php } ?>


<?php function proc_code_modal()
{ ?>
    <div class="drop-body-1">
        <div class="line-s-m-s gap-2">
            <?= input_1('code', 'HCPCS Code:', 'text', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required'); ?>
            <?= input_1('desc', 'Description:', 'text', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required'); ?>
            <?= input_1('cos', 'COS', '', 'required') ?>
        </div>
        <br>
        <div>
            <?= checkbox_1('medicare_covered', 'Medicare Covered') ?>
        </div>
        <div class="grid cols-2">
            <?= input_1('purchase_price', 'Purchase Price', 'number', 'step="0.01" value="0.00"') ?>
            <?= input_1('reduced_purchase_price', 'Reduced Purchase Price:', 'number', 'step="1" value="0.00"') ?>
        </div>
        <div class="grid cols-2">
            <?= input_1('rental_price', 'Rental Price:', 'number', 'step="0.01" value="0.00"') ?>
            <?= input_1('reduced_rental_price', 'Reduced Purchase Price:', 'number', 'step="1" value="0.00"') ?>
        </div>
        <div class="grid cols-2">
            <?= input_1('max_qty', 'Maximum Quantity', 'number') ?>
            <?= input_1('max_days', 'Maximum Days:', 'number') ?>
        </div>
        <br>
        <?= checkbox_1('pa_req', 'Prior Authorization Required', '', '') ?><br>
        <?= checkbox_1('h_p', 'Home or Portable') ?><br>
        <?= checkbox_1('ltc', 'Long-Term Care') ?><br>
        <?= checkbox_1('pai_req', 'Prior Authorization Indicator Required', '', '') ?><br>
    </div>
<?php } ?>