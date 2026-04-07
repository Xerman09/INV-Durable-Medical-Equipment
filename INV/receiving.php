<?php
$parent = '../'; // Adjust the path as needed

require_once $parent . 'modules/auth.php';
include $parent . 'modules/navigationBar.php';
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
  <title>DELIVERY DASHBOARD</title>
  <style>
    .form-container { max-width: 35rem; margin: 0 auto; }

    /* Inputs: BARCODE | DESCRIPTION | QTY | UC | ADD */
    .bar-desc-qty-add {
      display: grid;
      grid-template-columns: 19% 37% 12% 16% 14%;
      gap: 2%;
    }

    .actions-col button { margin: 0 2px; }

    .modal { display: none; }
    .modal.show { display: block; }
  </style>
</head>

<body>
  <div class="dashboard-container" id="dashboardContainer">
    <div class="mobile-overlay" id="mobileOverlay"></div>
    <?= sidebar('receiving') ?>
    <?= navbar() ?>
    <main class="main-content">
      <div class="page-header">
        <h1 class="page-title">RECEIVING</h1>
      </div>

      <div>
        <div class="grid cols-3">
          <?= select_with_add_button('supplier', 'SUPPLIER', 'supplier', "openAddCategoryModal('supplier')") ?>
          <?= input_4('invoice_no', 'INVOICE NO.', '', 'required') ?>
          <?= input_4('date', 'DATE', 'date', 'required') ?>
        </div>
        <br>

        <div class="grid cols-5">
          <button class="submit-button" style="width: 100%;" id="add-product-btn" onclick="openSearchProduct()">
            SEARCH PRODUCT
          </button>
        </div>
        <br>

        <div class="bar-desc-qty-add">
          <?= input_4('barcode', 'BARCODE') ?>
          <?= input_4('description', 'DESCRIPTION') ?>
          <?= input_4('qty', 'QTY', 'number') ?>
          <?= input_4('uc', 'UNIT COST (UC)', 'number') ?>
          <?= submit_button('add-product', 'ADD', 'addProduct()') ?>
        </div>

        <div class="table-wrapper">
          <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;" id="list-of-product-items">
            <thead>
              <tr style="background: #f4f6fa;">
                <th style="border:1px solid #ccc; padding:5px 8px;">Barcode</th>
                <th style="border:1px solid #ccc; padding:5px 8px;">Description</th>
                <th style="border:1px solid #ccc; padding:5px 8px;">Qty</th>
                <th style="border:1px solid #ccc; padding:5px 8px;">UC</th>
                <th style="border:1px solid #ccc; padding:5px 8px; width:140px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr data-placeholder="1">
                <td colspan="5" style="border:1px solid #ccc; padding:10px 8px; text-align: center; font-size: 1.25rem;">
                  PLEASE INPUT INVOICE NO
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <!-- SEARCH PRODUCT -->
  <div id="search-product-modal" class="modal">
    <div class="modal-content" style="top: -8rem;">
      <div class="modal-header">
        <p>SEARCH PRODUCT</p>
        <span class="close" onclick="closeModal('search-product-modal')">&times;</span>
      </div>
      <div class="modal-body">
        <div class="grid cols-2">
          <div class="grid cols-2">
            <?= select_4_sameval('product-brand', 'PRODUCT BRAND', []) ?>
            <?= select_4_sameval('product-type', 'PRODUCT TYPE', []) ?>
          </div>
          <div class="search-container" style="padding-top: 1.1rem;">
            <input type="text" class="search-input" id="searchBar"
                   placeholder="Search for a product's information..." onkeyup="filterProducts()">
          </div>
        </div>
        <div class="res-table">
          <!-- ✅ Correct id for the search table -->
          <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-products">
            <thead>
              <tr>
                <th style="border:1px solid #ccc; padding:8px;">BARCODE</th>
                <th style="border:1px solid #ccc; padding:8px;">CODE</th>
                <th style="border:1px solid #ccc; padding:8px;">DESCRIPTION</th>
                <th style="border:1px solid #ccc; padding:8px;">BRAND</th>
                <th style="border:1px solid #ccc; padding:8px;">PRODUCT TYPE</th>
                <th style="border:1px solid #ccc; padding:8px;">ADD</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer"></div>
    </div>
  </div>

  <!-- ADD CATEGORY -->
  <div id="add-product-category" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <p>ADD <span id="category-name-modal"></span> CATEGORY</p>
        <span class="close" onclick="closeModal('add-product-category')">&times;</span>
      </div>
      <div class="modal-body">
        <input class="hidden" name="category" id="product-category-input">
        <?= input_4('value', 'VALUE:', 'maxlength="50" required') ?>
      </div>
      <div class="modal-footer">
        <div class="two-button">
          <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('add-product-category')") ?>
          <?= submit_button('save-patient-swo', 'SAVE', "saveDelivery()") ?>
        </div>
      </div>
    </div>
  </div>

  <!-- NO EXISTING PRODUCT -->
  <div id="no-existing-product-modal" class="modal">
    <div class="modal-content" style="width: 25rem;">
      <div class="modal-header">
        <p>NO PRODUCT EXIST<span id="patient_name_notes"></span></p>
        <span class="close" onclick="closeModal('no-existing-product-modal')">&times;</span>
      </div>
      <div class="modal-body">
        Do you want to add <span id="no-existing-barcode"></span>
      </div>
      <div class="modal-footer">
        <div class="two-button">
          <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('no-existing-product-modal')") ?>
          <a href="" id="add-new-product">
            <?= submit_button('save-patient-swo', 'ADD', "") ?>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- EDIT ITEM (QTY + UC only) -->
  <div id="edit-product-info-modal" class="modal">
    <div class="modal-content" style="width: 25rem;">
      <div class="modal-header">
        <p>EDIT INVOICE ITEM</p>
        <span class="close" onclick="closeModal('edit-product-info-modal')">&times;</span>
      </div>
      <div class="modal-body">
        <input class="hidden" name="product-id" id="product-id">
        <?= input_4('edit-qty', 'QTY', 'number') ?>
        <?= input_4('edit-uc', 'UNIT COST (UC)', 'number') ?>
      </div>
      <div class="modal-footer">
        <div class="two-button">
          <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('edit-product-info-modal')") ?>
          <?= submit_button('save-patient-swo', 'SAVE', "saveProductOrderInfo()") ?>
        </div>
      </div>
    </div>
  </div>

  <!-- DELETE ITEM -->
  <div id="delete-product-item-modal" class="modal">
    <div class="modal-content" style="width: 25rem;">
      <div class="modal-header del-header">
        DELETE PRODUCT
        <span class="close" onclick="closeModal('delete-product-item-modal')">&times;</span>
      </div>
      <div class="modal-body">
        <div class="msg-1">
          Are you sure you want to remove <b><span id="delete-product-barcode"></span></b> from this invoice?
        </div>
        <input type="hidden" id="del-item-id" value="">
      </div>
      <div class="modal-footer">
        <div class="two-button">
          <button type="button" onclick="closeModal('delete-product-item-modal')">CANCEL</button>
          <input type="submit" name="delete" onclick="confirmDelete()" value="DELETE">
        </div>
      </div>
    </div>
  </div>

  <?= script_list() ?>

  <script>
    /* =========================
       Tiny modal fallbacks
       ========================= */
    if (typeof window.openModal !== 'function') {
      window.openModal = function (id) { var m = document.getElementById(id); if (m) m.classList.add('show'); };
    }
    if (typeof window.closeModal !== 'function') {
      window.closeModal = function (id) { var m = document.getElementById(id); if (m) m.classList.remove('show'); };
    }

    /* ============= Helpers ============= */
    function money(v){ var n = Number(v); return Number.isFinite(n) ? n.toFixed(2) : '0.00'; }
    function uid(){ return 'tmp_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 8); }
    function escapeHtml(v){ return String(v == null ? '' : v).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'","&#039;"); }
    function asKey(x){ return String(x); }
    function normBarcode(v){ return String(v||'').trim().toUpperCase(); }

    /* ============ Category mapping (backend -> select IDs) ============ */
    var CATEGORY_TO_SELECT_ID = {
      brand: 'product-brand',
      type: 'product-type',
      supplier_name: 'supplier' // backend key maps to the supplier select id
    };

    /* ============ Open Search Product with header guard ============ */
    function openSearchProduct(){
      var inv = document.getElementById('invoice_no');
      var sup = document.getElementById('supplier');
      var dat = document.getElementById('date');
      var ok = true;

      if (!inv || !inv.value){ if (inv) inv.style.border = '1px solid darkred'; ok = false; }
      if (!sup || !sup.value){ if (sup) sup.style.border = '1px solid darkred'; ok = false; }
      if (!dat || !dat.value){ if (dat) dat.style.border = '1px solid darkred'; ok = false; }
      if (!ok) return;

      openModal('search-product-modal');
    }

    /* ============ Category loader (brand/type/supplier_name) ============ */
    function setOptions(selectId, list, placeholderText){
      var sel = document.getElementById(selectId);
      if (!sel) return;
      sel.innerHTML = '';
      var ph = document.createElement('option');
      ph.value = ''; ph.textContent = placeholderText || '-- Select --';
      ph.disabled = true; ph.selected = true;
      sel.appendChild(ph);

      (list || []).forEach(function(it){
        var label, val, dataId;
        if (it && typeof it === 'object'){
          label = String(it.value || '');
          val   = String(it.value || '');
          dataId = it.id;
        } else {
          label = String(it || '');
          val   = label;
        }
        if (!label) return;
        var opt = document.createElement('option');
        opt.value = val; opt.textContent = label;
        if (dataId != null) opt.dataset.id = dataId;
        sel.appendChild(opt);
      });
    }

    function loadProductInfoCategories(){
      var cats = Object.keys(CATEGORY_TO_SELECT_ID);
      if (!cats.length) return;
      var url = '../modules/inventory/getProductCategory.php?categories=' + encodeURIComponent(cats.join(','));
      fetch(url, { headers: { 'Accept':'application/json' } })
        .then(function(r){ return r.json().then(function(j){ return {ok:r.ok, j:j}; }); })
        .then(function(res){
          if (!res.ok || !res.j || !res.j.success){ console.error('Category fetch failed:', res.j); return; }
          var map = res.j.data || {};
          if (cats.indexOf('brand') > -1) setOptions(CATEGORY_TO_SELECT_ID.brand, map.brand || [], '-- Select BRAND --');
          if (cats.indexOf('type')  > -1) setOptions(CATEGORY_TO_SELECT_ID.type, map.type || [], '-- Select PRODUCT TYPE --');
          if (cats.indexOf('supplier_name') > -1) setOptions(CATEGORY_TO_SELECT_ID.supplier_name, map.supplier_name || [], '-- Select SUPPLIER --');
        })
        .catch(function(e){ console.error('Network error loading categories:', e); });
    }

    function refreshCategory(catKey, preselectValue){
      if (!catKey) return;
      var url = '../modules/inventory/getProductCategory.php?categories=' + encodeURIComponent(catKey);
      fetch(url, { headers:{'Accept':'application/json'} })
        .then(function(r){ return r.json().then(function(j){ return {ok:r.ok, j:j}; }); })
        .then(function(res){
          if (!res.ok || !res.j || !res.j.success) return;
          var list = (res.j.data && res.j.data[catKey]) ? res.j.data[catKey] : [];
          var selId = CATEGORY_TO_SELECT_ID[catKey];
          var ph = '-- Select ' + catKey.replace(/_/g, ' ').toUpperCase() + ' --';
          setOptions(selId, list, ph);
          if (preselectValue){
            var sel = document.getElementById(selId);
            if (sel){
              var wanted = String(preselectValue).toLowerCase();
              var opts = sel.options;
              for (var i=0;i<opts.length;i++){
                if (opts[i].value && opts[i].value.toLowerCase() === wanted){
                  sel.value = opts[i].value;
                  break;
                }
              }
            }
          }
        })
        .catch(function(e){ console.error('refreshCategory failed:', e); });
    }

    function openAddCategoryModal(type){
      var backendKey = (type === 'supplier') ? 'supplier_name' : type;
      openModal('add-product-category');
      var hidden = document.getElementById('product-category-input');
      var val = document.getElementById('value');
      var lbl = document.getElementById('category-name-modal');
      if (hidden) hidden.value = backendKey;
      if (val) val.value = '';
      if (lbl) lbl.textContent = (type || backendKey).toUpperCase();
    }

    function saveDelivery(){
      var btn = document.getElementById('save-patient-swo');
      var categoryEl = document.getElementById('product-category-input');
      var valueEl = document.getElementById('value');

      var category = (categoryEl && categoryEl.value || '').trim();
      var value    = (valueEl && valueEl.value    || '').trim();
      if (!category) return alert('Category is required.');
      if (!value)    return alert('Value is required.');

      var selId = CATEGORY_TO_SELECT_ID[category];
      var sel = document.getElementById(selId);
      if (sel){
        var wanted = value.toLowerCase();
        for (var i=0;i<sel.options.length;i++){
          var o = sel.options[i];
          if (o.value && o.value.toLowerCase() === wanted){
            sel.value = o.value;
            sel.dispatchEvent(new Event('change'));
            closeModal('add-product-category');
            alert('Value already exists. Selected it for you.');
            return;
          }
        }
      }

      if (btn){ btn.disabled = true; btn.textContent = 'Saving...'; }
      fetch('../modules/inventory/addProductCategory.php', {
        method:'POST',
        headers:{ 'Content-Type':'application/json', 'Accept':'application/json' },
        body: JSON.stringify({ category:category, value:value })
      })
      .then(function(r){ return r.json().catch(function(){return {};}).then(function(j){ return {ok:r.ok, j:j}; }); })
      .then(function(res){
        if (!res.ok || !res.j || !res.j.success){
          alert('Save failed: ' + (res.j && (res.j.error || res.j.details) || 'Unknown error'));
          return;
        }
        refreshCategory(category, value);
        if (valueEl) valueEl.value = '';
        closeModal('add-product-category');
      })
      .catch(function(e){ console.error(e); alert('Network error while saving.'); })
      .finally(function(){ if (btn){ btn.disabled=false; btn.textContent='SAVE'; } });
    }

    /* ============ Receiving table placeholders ============ */
    function getReceivingColCount(){
      var ths = document.querySelectorAll('#list-of-product-items thead th');
      return (ths && ths.length) ? ths.length : 5;
    }
    function ensureTbody(){
      var table = document.getElementById('list-of-product-items');
      if (!table) return null;
      var tbody = table.querySelector('tbody');
      if (!tbody) { tbody = document.createElement('tbody'); table.appendChild(tbody); }
      var phCell = tbody.querySelector('tr[data-placeholder="1"] td[colspan]');
      if (phCell) phCell.colSpan = getReceivingColCount();
      return tbody;
    }
    function showPlaceholder(message){
      var tbody = ensureTbody(); if (!tbody) return;
      var colCount = getReceivingColCount();
      tbody.innerHTML = '<tr data-placeholder="1"><td colspan="'+colCount+'" style="border:1px solid #ccc; padding:10px 8px; text-align:center; font-size:1rem;">'+escapeHtml(message)+'</td></tr>';
    }
    function showNeedInvoicePlaceholder(){ showPlaceholder('PLEASE INPUT INVOICE NO'); }
    function showNoProductsPlaceholder(){ showPlaceholder('No products in this invoice'); }
    function removePlaceholderIfAny(){
      var tbody = ensureTbody(); if (!tbody) return;
      var ph = tbody.querySelector('tr[data-placeholder="1"]'); if (ph) ph.remove();
    }

    /* ============ Fetch invoice info ============ */
    function findSupplierSelect(){
      return document.getElementById('supplier') ||
             document.querySelector('select[name="supplier"]') ||
             document.querySelector('[data-field="supplier"] select') ||
             document.querySelector('[data-id="supplier"] select') ||
             document.querySelector('.supplier select');
    }
    function ensureOption(select, value, label){
      if (!select) return;
      var v = String(value == null ? '' : value);
      var options = Array.prototype.slice.call(select.options || []);
      var existing = options.find(function(o){ return String(o.value) === v; });
      if (existing){ select.value = v; return; }
      var opt = new Option(label || value, v, true, true);
      select.add(opt); select.value = v;
    }

    function fetchInvoiceInfo(){
      var invInput = document.getElementById('invoice_no');
      var invoiceNo = invInput && invInput.value ? invInput.value.trim() : '';
      if (!invoiceNo){ showNeedInvoicePlaceholder(); return; }

      showNoProductsPlaceholder();

      fetch('../modules/inventory/getInvoiceInfo.php?invoice_no=' + encodeURIComponent(invoiceNo))
        .then(function(r){ return r.json().then(function(j){ return {ok:r.ok, j:j}; }); })
        .then(function(res){
          if (!res.ok || !res.j || res.j.error) return;

          if (invInput){ invInput.readOnly = true; invInput.value = (res.j.invoice && res.j.invoice.invoice_no) || invInput.value; }

          var supplierEl = findSupplierSelect();
          var supVal = res.j.invoice && res.j.invoice.supplier;
          if (supplierEl && supVal != null){ ensureOption(supplierEl, supVal, supVal); }

          var dateInput = document.getElementById('date');
          if (dateInput){ dateInput.value = (res.j.invoice && res.j.invoice.date) || dateInput.value; }

          var tbody = ensureTbody(); if (!tbody) return;
          tbody.innerHTML = '';

          var items = Array.isArray(res.j.items) ? res.j.items : [];
          if (!items.length){ showNoProductsPlaceholder(); return; }

          invoiceItemsMap.clear();
          for (var i=0;i<items.length;i++){
            var it = items[i];
            var actualIdRaw = it.id || it.item_id || it.line_id || it.invoice_item_id || null;
            var actualId = (actualIdRaw != null) ? Number(actualIdRaw) : null;
            var rowId = asKey(actualId || uid());
            var normalized = {
              item_id: actualId,
              rowId: rowId,
              product_barcode: it.product_barcode,
              description: it.description,
              qty: Number(it.qty || 1),
              uc: Number(it.uc != null ? it.uc : (it.unit_cost != null ? it.unit_cost : 0))
            };
            invoiceItemsMap.set(rowId, normalized);
            appendItemRowToReceivingTable(normalized);
          }
        })
        .catch(function(e){ console.error('Error fetching invoice info:', e); });
    }

    var invoiceItemsMap = new Map();

    /* ============ Barcode quick add ============ */
    var _fetchingBarcode = false;
    function fetchByBarcode(barcode){
      if (!barcode || _fetchingBarcode) return;
      _fetchingBarcode = true;
      fetch('../modules/inventory/getProductByBarcode.php?barcode=' + encodeURIComponent(barcode), { headers:{'Accept':'application/json'} })
        .then(function(r){
          return r.json().catch(function(){ return {}; }).then(function(j){ return {ok:r.ok, j:j, status:r.status}; });
        })
        .then(function(res){
          if (!res.ok || !res.j || !res.j.success){
            fillProductForm(null);
            if (res.status !== 404) console.warn('Lookup failed:', res.j);
            openModal('no-existing-product-modal');
            var span = document.getElementById('no-existing-barcode'); if (span) span.innerText = barcode;
            var link = document.getElementById('add-new-product'); if (link) link.href = 'add_product.php?barcode=' + encodeURIComponent(barcode);
            var bc = document.getElementById('barcode'); if (bc) bc.value = '';
            return;
          }
          fillProductForm(res.j.data);
        })
        .catch(function(e){
          console.error('Network error:', e);
          openModal('no-existing-product-modal');
          var span = document.getElementById('no-existing-barcode'); if (span) span.innerText = barcode;
          var link = document.getElementById('add-new-product'); if (link) link.href = 'add_product.php?barcode=' + encodeURIComponent(barcode);
          var bc = document.getElementById('barcode'); if (bc) bc.value = '';
        })
        .finally(function(){ _fetchingBarcode = false; });
    }
    function fillProductForm(row){
      var descEl = document.getElementById('description');
      var qtyEl  = document.getElementById('qty');
      var ucEl   = document.getElementById('uc');
      if (!row){
        if (descEl) descEl.value = '';
        if (qtyEl)  qtyEl.value  = '';
        if (ucEl)   ucEl.value   = '';
        return;
      }
      if (descEl) descEl.value = row.description || '';
      if (qtyEl)  qtyEl.value  = '1';
      if (ucEl)   ucEl.value   = (row.uc != null ? row.uc : (row.unit_cost != null ? row.unit_cost : ''));
    }
    (function attachBarcodeListeners(){
      var input = document.getElementById('barcode');
      if (!input) return;
      var last = '';
      input.addEventListener('keydown', function(e){
        if (e.key === 'Enter'){
          var val = input.value.trim();
          if (val && val !== last){ last = val; fetchByBarcode(val); }
          else if (val){ fetchByBarcode(val); }
        }
      });
      input.addEventListener('blur', function(){
        var val = input.value.trim();
        if (val && val !== last){ last = val; fetchByBarcode(val); }
      });
    })();

    /* ============ Validation helpers ============ */
    function markError(el){ if (el) el.style.borderColor = 'red'; }
    function clearError(el){ if (el) el.style.borderColor = 'var(--primary)'; }

    function validateHeaderFields(){
      var invoiceNoEl = document.getElementById('invoice_no');
      var supplierEl  = document.getElementById('supplier') || findSupplierSelect();
      var dateEl      = document.getElementById('date');
      var firstInvalid = null;

      if (!invoiceNoEl || !invoiceNoEl.value.trim()){ markError(invoiceNoEl); firstInvalid = firstInvalid || invoiceNoEl; } else { clearError(invoiceNoEl); }
      var supplierVal = (supplierEl && supplierEl.value && supplierEl.value.trim()) || '';
      if (!supplierVal || (supplierEl && (supplierEl.selectedIndex === 0 || (supplierEl.options[supplierEl.selectedIndex] && supplierEl.options[supplierEl.selectedIndex].disabled)))){
        markError(supplierEl); firstInvalid = firstInvalid || supplierEl;
      } else { clearError(supplierEl); }
      if (!dateEl || !dateEl.value.trim()){ markError(dateEl); firstInvalid = firstInvalid || dateEl; } else { clearError(dateEl); }

      if (firstInvalid){ if (firstInvalid.focus) firstInvalid.focus(); return { ok:false }; }
      return { ok:true, invoice_no: invoiceNoEl.value.trim(), supplier: supplierVal, date: dateEl.value.trim() };
    }

    function validateLineFields(){
      var barcodeEl = document.getElementById('barcode');
      var descEl    = document.getElementById('description');
      var qtyEl     = document.getElementById('qty');
      var ucEl      = document.getElementById('uc');

      var barcode = (barcodeEl && barcodeEl.value || '').trim();
      if (!barcode){ markError(barcodeEl); if (barcodeEl) barcodeEl.focus(); return { ok:false }; } else { clearError(barcodeEl); }

      var description = (descEl && descEl.value || '').trim();

      var qty = parseInt(qtyEl && qtyEl.value, 10);
      if (isNaN(qty) || qty <= 0){ qty = 1; if (qtyEl) qtyEl.value = '1'; }

      var uc = Number(ucEl && ucEl.value);
      if (!Number.isFinite(uc) || uc < 0){ uc = 0; if (ucEl) ucEl.value = ''; }

      return { ok:true, barcode:barcode, description:description, qty:qty, uc:uc };
    }

    /* ============ Backend helpers ============ */
    function postAddInvoiceItem(payload){
      return fetch('../modules/inventory/addInvoiceItem.php', {
        method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify(payload)
      }).then(function(r){ return r.json().then(function(j){ return {ok:r.ok, j:j}; }); })
        .then(function(res){
          if (!res.ok || !res.j || res.j.error){ throw new Error(res.j && res.j.error || 'Request failed'); }
          return res.j;
        });
    }

    /* ============ Row render & map helpers ============ */
    function findExistingRowKeyByBarcode(barcode){
      var nb = normBarcode(barcode);
      for (var it of invoiceItemsMap.entries()){
        var rowId = it[0], item = it[1];
        if (normBarcode(item.product_barcode) === nb) return rowId;
      }
      return null;
    }

    function refreshRowDisplay(rowId){
      var item = invoiceItemsMap.get(rowId); if (!item) return;
      var tr = document.querySelector('tr[data-rowid="'+rowId+'"]'); if (!tr) return;
      tr.children[2].innerText = Number(item.qty || 0);
      if (tr.children[3]) tr.children[3].innerText = money(item.uc);
    }

    function appendItemRowToReceivingTable(item){
      var tbody = ensureTbody(); if (!tbody) return;
      removePlaceholderIfAny();

      var tr = document.createElement('tr');
      tr.dataset.rowid = item.rowId;
      tr.innerHTML =
        '<td style="border:1px solid #ccc; padding:5px 8px;">'+escapeHtml(item.product_barcode)+'</td>'+
        '<td style="border:1px solid #ccc; padding:5px 8px;">'+escapeHtml(item.description)+'</td>'+
        '<td style="border:1px solid #ccc; padding:5px 8px; text-align:right;">'+Number(item.qty||0)+'</td>'+
        '<td style="border:1px solid #ccc; padding:5px 8px; text-align:right;">'+money(item.uc)+'</td>'+
        '<td class="actions-col" style="border:1px solid #ccc; padding:5px 8px; text-align:center;">'+
          '<button type="button" onclick="openEditItem(\''+String(item.rowId)+'\')">Edit</button>'+
          '<button type="button" onclick=\'openDeleteItem("'+String(item.rowId)+'", '+JSON.stringify(String(item.product_barcode||""))+')\'>Delete</button>'+
        '</td>';
      tbody.appendChild(tr);
    }

    /* ============ Add product (MERGE by barcode) ============ */
    async function addProduct(){
      var addBtn = document.getElementById('add-product') || document.getElementById('add-product-btn');
      var header = validateHeaderFields(); if (!header.ok) return;
      var line   = validateLineFields();   if (!line.ok)   return;

      if (addBtn) addBtn.disabled = true;
      try{
        var existingKey = findExistingRowKeyByBarcode(line.barcode);
        if (existingKey){
          var item = invoiceItemsMap.get(existingKey);
          var newQty = Number(item.qty||0) + Number(line.qty||0);
          var ucProvided = Number.isFinite(line.uc) && line.uc > 0;
          var newUc = ucProvided ? Number(line.uc) : Number(item.uc||0);

          // Optimistic UI
          item.qty = newQty; item.uc = newUc; invoiceItemsMap.set(existingKey, item);
          refreshRowDisplay(existingKey);

          if (item.item_id){
            await fetch('../modules/inventory/updateInvoiceItem.php', {
              method:'POST', headers:{'Content-Type':'application/json'},
              body: JSON.stringify({
                item_id: item.item_id, invoice_no: header.invoice_no, qty: newQty, ...(ucProvided ? { uc: newUc } : {})
              })
            }).then(r=>r.json()).then(j=>{ if (j && j.error) console.warn('Merge update error:', j.error); })
              .catch(e=>console.warn('Merge update failed:', e));
          }
        } else {
          // New line
          var data = await postAddInvoiceItem({
            invoice_no: header.invoice_no, supplier: header.supplier, date: header.date,
            barcode: line.barcode, description: line.description, qty: line.qty, uc: line.uc
          });

          var newIdRaw = data.item && (data.item.id || data.item.item_id || data.item.line_id) || null;
          var newId    = (newIdRaw != null) ? Number(newIdRaw) : null;
          var rowKey   = asKey(newId || uid());
          var itemNew = {
            item_id: newId,
            rowId: rowKey,
            product_barcode: (data.item && data.item.product_barcode) || line.barcode,
            description: (data.item && data.item.description) || line.description,
            qty: Number((data.item && data.item.qty) || line.qty),
            uc: Number((data.item && (data.item.uc != null ? data.item.uc : data.item.unit_cost)) || line.uc || 0)
          };
          invoiceItemsMap.set(rowKey, itemNew);
          appendItemRowToReceivingTable(itemNew);
        }

        // Clear inputs, lock invoice, refocus barcode
        var bc = document.getElementById('barcode'); if (bc) bc.value='';
        var de = document.getElementById('description'); if (de) de.value='';
        var q  = document.getElementById('qty'); if (q) q.value='';
        var uc = document.getElementById('uc'); if (uc) uc.value='';
        var inv= document.getElementById('invoice_no'); if (inv) inv.readOnly = true;
        if (bc) bc.focus();

      }catch(e){ console.error('Add/Merge error:', e); }
      finally { if (addBtn) addBtn.disabled = false; }
    }

    /* ============ Add from search table (MERGE by barcode) ============ */
    async function addProductToBarcodeFromBtn(btn){
      var header = validateHeaderFields(); if (!header.ok) return;

      var row = btn.closest('tr');
      var barcode = (btn.getAttribute('data-pbarcode') || btn.getAttribute('data-barcode') || '').trim();
      if (!barcode && row){ var firstCell = row.querySelector('td'); barcode = (firstCell && firstCell.innerText || '').trim(); }
      var description = (btn.getAttribute('data-desc') || btn.getAttribute('data-description') || '').trim();
      if (!description && row){ var cells = row.querySelectorAll('td'); if (cells.length >= 3) description = (cells[2].innerText || '').trim(); }
      if (!barcode){ console.warn('No barcode on row.'); return; }

      var ucEl = document.getElementById('uc');
      var ucVal = Number(ucEl && ucEl.value);
      var ucProvided = Number.isFinite(ucVal) && ucVal > 0;

      try{
        var existingKey = findExistingRowKeyByBarcode(barcode);
        if (existingKey){
          var item = invoiceItemsMap.get(existingKey);
          var newQty = Number(item.qty||0) + 1;
          var newUc  = ucProvided ? ucVal : Number(item.uc||0);

          item.qty = newQty; item.uc = newUc; invoiceItemsMap.set(existingKey, item);
          refreshRowDisplay(existingKey);

          if (item.item_id){
            await fetch('../modules/inventory/updateInvoiceItem.php', {
              method:'POST', headers:{'Content-Type':'application/json'},
              body: JSON.stringify({
                item_id: item.item_id, invoice_no: header.invoice_no, qty: newQty, ...(ucProvided ? { uc: newUc } : {})
              })
            }).then(r=>r.json()).then(j=>{ if (j && j.error) console.warn('Merge update error:', j.error); })
              .catch(e=>console.warn('Merge update failed:', e));
          }
        } else {
          var data = await postAddInvoiceItem({
            invoice_no: header.invoice_no, supplier: header.supplier, date: header.date,
            barcode: barcode, description: description, qty: 1, uc: ucProvided ? ucVal : 0
          });

          var newIdRaw = data.item && (data.item.id || data.item.item_id || data.item.line_id) || null;
          var newId    = (newIdRaw != null) ? Number(newIdRaw) : null;
          var rowKey   = asKey(newId || uid());
          var itemNew = {
            item_id: newId,
            rowId: rowKey,
            product_barcode: (data.item && data.item.product_barcode) || barcode,
            description: (data.item && data.item.description) || description,
            qty: Number((data.item && data.item.qty) || 1),
            uc: Number((data.item && (data.item.uc != null ? data.item.uc : data.item.unit_cost)) || (ucProvided ? ucVal : 0))
          };
          invoiceItemsMap.set(rowKey, itemNew);
          appendItemRowToReceivingTable(itemNew);
        }

        var inv = document.getElementById('invoice_no'); if (inv) inv.readOnly = true;

      }catch(err){ console.error('Error adding/merging from list:', err); }
    }

    /* ============ Edit / Update / Delete ============ */
    function openEditItem(rowId){
      var key = asKey(rowId);
      var item = invoiceItemsMap.get(key);
      if (!item) return;
      var hid = document.getElementById('product-id');
      var q = document.getElementById('edit-qty');
      var u = document.getElementById('edit-uc');
      if (hid) hid.value = key;
      if (q) q.value = item.qty;
      if (u) u.value = (item.uc != null ? item.uc : 0);
      openModal('edit-product-info-modal');
    }

    function saveProductOrderInfo(){
      var key = asKey(document.getElementById('product-id') && document.getElementById('product-id').value);
      var item = invoiceItemsMap.get(key);
      if (!item){ closeModal('edit-product-info-modal'); return; }

      var qtyEl = document.getElementById('edit-qty');
      var ucEl  = document.getElementById('edit-uc');
      var qty = parseInt(qtyEl && qtyEl.value, 10); if (isNaN(qty) || qty <= 0) qty = 1;
      var uc  = Number(ucEl && ucEl.value);        if (!Number.isFinite(uc) || uc < 0) uc = 0;

      item.qty = qty; item.uc = uc; invoiceItemsMap.set(key, item);
      var tr = document.querySelector('tr[data-rowid="'+key+'"]');
      if (tr){ tr.children[2].innerText = qty; tr.children[3].innerText = money(uc); }
      closeModal('edit-product-info-modal');

      var invoice_no = (document.getElementById('invoice_no') && document.getElementById('invoice_no').value || '').trim();
      if (!item.item_id){ console.warn('Missing item_id; skipping API update.'); return; }

      fetch('../modules/inventory/updateInvoiceItem.php', {
        method:'POST', headers:{ 'Content-Type':'application/json' },
        body: JSON.stringify({ item_id:item.item_id, invoice_no:invoice_no, qty:qty, uc:uc })
      })
      .then(function(r){ return r.json().catch(function(){return {};}); })
      .then(function(j){ if (j && j.error) console.warn('Update error:', j.error); })
      .catch(function(e){ console.warn('Update request failed:', e); });
    }

    function openDeleteItem(rowId, barcode){
      var hid = document.getElementById('del-item-id'); if (hid) hid.value = asKey(rowId);
      var span = document.getElementById('delete-product-barcode'); if (span) span.innerText = barcode || '';
      openModal('delete-product-item-modal');
    }

    function confirmDelete(){
      var key = asKey(document.getElementById('del-item-id') && document.getElementById('del-item-id').value);
      var item = invoiceItemsMap.get(key);
      if (!item){ closeModal('delete-product-item-modal'); return; }

      var tr = document.querySelector('tr[data-rowid="'+key+'"]'); if (tr) tr.remove();
      invoiceItemsMap.delete(key);
      closeModal('delete-product-item-modal');

      var tbody = ensureTbody();
      if (!tbody || !tbody.children.length){
        var inv = document.getElementById('invoice_no');
        if (inv && inv.value && inv.value.trim()) showNoProductsPlaceholder();
        else showNeedInvoicePlaceholder();
      }

      if (!item.item_id){ console.warn('Missing item_id; skipping delete API.'); return; }
      var invoice_no = (document.getElementById('invoice_no') && document.getElementById('invoice_no').value || '').trim();

      fetch('../modules/inventory/deleteInvoiceItem.php', {
        method:'POST', headers:{ 'Content-Type':'application/json' },
        body: JSON.stringify({ item_id:item.item_id, invoice_no:invoice_no })
      })
      .then(function(r){ return r.json().catch(function(){return {};}); })
      .then(function(j){ if (j && j.error) console.warn('Delete error:', j.error); })
      .catch(function(e){ console.warn('Delete request failed:', e); });
    }

    /* ============ Harden clickables ============ */
    function hardenClickables(){
      var clickable = document.querySelectorAll('input[type="submit"][onclick], button[onclick]');
      clickable.forEach(function(el){ el.setAttribute('type', 'button'); });
      ['add-product','save-patient-swo','cancel-edit-swo'].forEach(function(id){
        var el = document.getElementById(id);
        if (el && (el.tagName === 'INPUT' || el.tagName === 'BUTTON')) el.setAttribute('type', 'button');
      });
    }

    /* ============ Product search (normalize/filter/paginate) ============ */
    function normalizeProduct(raw){
      if (!raw || typeof raw !== 'object') raw = {};
      var n = {
        id:          raw.id ?? raw.product_id ?? raw.item_id ?? '',
        barcode:     raw.barcode ?? raw.product_barcode ?? raw.sku ?? '',
        code:        raw.code ?? raw.product_code ?? '',
        description: raw.description ?? raw.desc ?? raw.name ?? '',
        brand:       raw.brand ?? raw.brand_name ?? raw.manufacturer ?? '',
        type:        raw.type ?? raw.product_type ?? raw.category ?? ''
      };
      if (!n.brand && raw.brand && raw.brand.value) n.brand = raw.brand.value;
      if (!n.type  && raw.type  && raw.type.value ) n.type  = raw.type.value;
      return n;
    }

    let allProducts = [];
    let filteredProducts = [];
    let currentPage = 1;
    const productsPerPage = 10;

    async function fetchAllProducts(){
      try{
        const res  = await fetch('../modules/inventory/getAllProduct.php?all=true', { headers:{'Accept':'application/json'}});
        const json = await res.json();
        if (!json || json.success !== true){ console.error('getAllProduct failed:', json); safeProductEmptyState('Could not load products.'); return; }
        const rows = Array.isArray(json.data) ? json.data : [];
        allProducts = rows.map(normalizeProduct);
        filteredProducts = allProducts.slice();
        renderPaginatedProducts(1);
      }catch(err){
        console.error('fetchAllProducts error:', err);
        safeProductEmptyState('Network error while loading products.');
      }
    }

    function safeProductEmptyState(message){
      const tbody = document.querySelector('#list-of-products tbody'); if (!tbody) return;
      tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:12px;">'+escapeHtml(message || 'No products found.')+'</td></tr>';
    }

    function filterProducts(){
      const searchEl = document.getElementById('searchBar');
      const brandEl  = document.getElementById('product-brand');
      const typeEl   = document.getElementById('product-type');

      const search = (searchEl && searchEl.value || '').trim().toUpperCase();
      const brand  = (brandEl  && brandEl.value  || '').trim();
      const type   = (typeEl   && typeEl.value   || '').trim();

      filteredProducts = allProducts.filter(p=>{
        if (brand && String(p.brand||'') !== brand) return false;
        if (type  && String(p.type ||'') !== type ) return false;

        if (search){
          const vals = [p.barcode, p.code, p.description, p.brand, p.type].map(v=>String(v==null?'':v).toUpperCase());
          if (!vals.some(v=>v.includes(search))) return false;
        }
        return true;
      });

      renderPaginatedProducts(1);
    }

    function renderPaginatedProducts(page){
      currentPage = Math.max(1, parseInt(page,10) || 1);
      const start = (currentPage-1)*productsPerPage;
      const end   = start + productsPerPage;
      renderProductTable(filteredProducts.slice(start,end));

      const totalPages = Math.max(1, Math.ceil(filteredProducts.length/productsPerPage));
      renderProductPagination(currentPage, totalPages, filteredProducts.length);
    }

    function renderProductTable(list){
      const tbody = document.querySelector('#list-of-products tbody'); if (!tbody) return;
      tbody.innerHTML = '';
      if (!list.length){
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:12px;">No products found.</td></tr>';
        return;
      }
      list.forEach(p=>{
        const tr = document.createElement('tr');
        tr.innerHTML = '\
          <td style="border:1px solid #ccc; padding:0 0.25rem;">'+escapeHtml(p.barcode)+'</td>\
          <td style="border:1px solid #ccc; padding:0 0.25rem;">'+escapeHtml(p.code)+'</td>\
          <td style="border:1px solid #ccc; padding:0 0.25rem;">'+escapeHtml(String(p.description||"").toUpperCase())+'</td>\
          <td style="border:1px solid #ccc; padding:0 0.25rem;">'+escapeHtml(p.brand)+'</td>\
          <td style="border:1px solid #ccc; padding:0 0.25rem;">'+escapeHtml(p.type)+'</td>\
          <td style="border:1px solid #ccc; padding:0 0.25rem; text-align:center;">\
            <button type="button" class="btn-add"\
              data-id="'+encodeURIComponent(p.id)+'"\
              data-code="'+encodeURIComponent(p.code||'')+'"\
              data-desc="'+encodeURIComponent(p.description||'')+'"\
              data-pbarcode="'+encodeURIComponent(p.barcode||'')+'"\
              onclick="addProductToBarcodeFromBtn(this)">Add</button>\
          </td>';
        tbody.appendChild(tr);
      });
    }

    function renderProductPagination(page,totalPages,total){
      let footer = document.querySelector('.container-footer');
      const anchor = document.getElementById('list-of-products');
      if (!footer){
        footer = document.createElement('div');
        footer.className = 'container-footer';
        if (anchor) anchor.after(footer);
      }
      footer.innerHTML = '\
        <div class="grid cols-3 table-footer-page" style="display:grid; grid-template-columns: 1fr auto 1fr; align-items:center; gap:8px; padding-top:8px;">\
          <div></div>\
          <div style="text-align:center;">\
            <div class="paging" style="display:inline-flex; gap:6px; align-items:center;">\
              <button type="button" onclick="renderPaginatedProducts(1)" '+(page==1?'disabled':'')+' title="First">⏮</button>\
              <button type="button" onclick="renderPaginatedProducts('+(page-1)+')" '+(page==1?'disabled':'')+' title="Prev">◀</button>\
              <button type="button" onclick="renderPaginatedProducts('+(page+1)+')" '+(page==totalPages?'disabled':'')+' title="Next">▶</button>\
              <button type="button" onclick="renderPaginatedProducts('+totalPages+')" '+(page==totalPages?'disabled':'')+' title="Last">⏭</button>\
            </div>\
          </div>\
          <div style="text-align:right; white-space:nowrap;">\
            page <input type="number" min="1" max="'+totalPages+'" value="'+page+'" style="width:50px; text-align:center;" onchange="renderPaginatedProducts(this.value)">\
            of '+totalPages+' (total '+total+')\
          </div>\
        </div>';
    }

    /* ============ Bootstrapping ============ */
    function hardenAll(){
      hardenClickables();

      // Receiving placeholder at start
      var inv = document.getElementById('invoice_no');
      if (!inv || !inv.value || !inv.value.trim()) showNeedInvoicePlaceholder();
      else showNoProductsPlaceholder();

      // Load categories and products
      loadProductInfoCategories();
      fetchAllProducts();

      // Wire search filters (avoid double-binding)
      var brandSel = document.getElementById('product-brand'); if (brandSel) brandSel.addEventListener('change', filterProducts);
      var typeSel  = document.getElementById('product-type');  if (typeSel)  typeSel.addEventListener('change', filterProducts);
      var sb       = document.getElementById('searchBar');     if (sb)       sb.addEventListener('input', filterProducts);

      // Fetch invoice info when invoice no changes / enter
      var invEl = document.getElementById('invoice_no');
      if (invEl){
        invEl.addEventListener('change', fetchInvoiceInfo);
        invEl.addEventListener('keydown', function(e){ if (e.key === 'Enter') fetchInvoiceInfo(); });
        invEl.addEventListener('input', function(e){ if (!e.target.value.trim()) showNeedInvoicePlaceholder(); });
      }
    }

    document.addEventListener('DOMContentLoaded', hardenAll);
  </script>
</body>
</html>
