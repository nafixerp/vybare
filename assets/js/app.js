// Vybare ERP - Main JavaScript

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

// Auto-dismiss alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(function() { alert.remove(); }, 500);
        }, 5000);
    });
});

// Modal functions
function openModal(id) {
    document.getElementById(id).classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

// Invoice detail row management
function addDetailRow(tableId) {
    var table = document.getElementById(tableId);
    var tbody = table.querySelector('tbody');
    var template = tbody.querySelector('tr:last-child');
    var newRow = template.cloneNode(true);
    newRow.querySelectorAll('input').forEach(function(input) {
        input.value = '';
    });
    newRow.querySelectorAll('select').forEach(function(select) {
        select.selectedIndex = 0;
    });
    tbody.appendChild(newRow);
    recalculate(tableId);
}

function removeDetailRow(btn, tableId) {
    var row = btn.closest('tr');
    var tbody = row.parentElement;
    if (tbody.children.length > 1) {
        row.remove();
        recalculate(tableId);
    }
}

function recalculate(tableId) {
    var table = document.getElementById(tableId);
    var rows = table.querySelectorAll('tbody tr');
    var grandTotal = 0;

    rows.forEach(function(row) {
        var qty = parseFloat(row.querySelector('.qty')?.value) || 0;
        var rate = parseFloat(row.querySelector('.rate')?.value) || 0;
        var discPerc = parseFloat(row.querySelector('.disc-perc')?.value) || 0;
        var amount = qty * rate;
        var discAmt = amount * discPerc / 100;
        amount -= discAmt;

        var amountField = row.querySelector('.amount');
        if (amountField) amountField.value = amount.toFixed(2);
        grandTotal += amount;
    });

    var totalEl = document.getElementById('grand-total');
    if (totalEl) totalEl.textContent = grandTotal.toFixed(2);
    var totalInput = document.getElementById('grand-total-input');
    if (totalInput) totalInput.value = grandTotal.toFixed(2);
}

// Confirm delete
function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this record?');
}

// Search/filter table rows
function filterTable(inputId, tableId) {
    var input = document.getElementById(inputId);
    var filter = input.value.toUpperCase();
    var table = document.getElementById(tableId);
    var rows = table.querySelectorAll('tbody tr');

    rows.forEach(function(row) {
        var text = row.textContent.toUpperCase();
        row.style.display = text.indexOf(filter) > -1 ? '' : 'none';
    });
}
