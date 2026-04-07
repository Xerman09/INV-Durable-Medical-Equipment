<!-- Example HTML -->
<label>Phone:</label>
<input type="tel" class="phone-format" placeholder="(123) 456-7890" maxlength="14">

<label>Fax:</label>
<input type="tel" class="fax-format" placeholder="(123) 456-7890" maxlength="14">

<script>
// Generic formatter for US phone/fax numbers
function formatUSPhone(value) {
    let numbers = value.replace(/\D/g, ''); // remove non-digits
    let formatted = '';

    if (numbers.length > 0) {
        formatted = '(' + numbers.substring(0, 3);
    }
    if (numbers.length >= 4) {
        formatted += ') ' + numbers.substring(3, 6);
    }
    if (numbers.length >= 7) {
        formatted += '-' + numbers.substring(6, 10);
    }
    return formatted;
}

// Apply formatting to all phone and fax fields
function setupPhoneFaxFormatting() {
    document.querySelectorAll('.phone-format, .fax-format').forEach(input => {
        input.addEventListener('input', function () {
            this.value = formatUSPhone(this.value);
        });
    });
}

// Initialize after DOM loads
document.addEventListener('DOMContentLoaded', setupPhoneFaxFormatting);
</script>
