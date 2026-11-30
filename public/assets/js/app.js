// Select-all checkboxes
document.querySelectorAll('[data-check-all]').forEach(function (master) {
    master.addEventListener('change', function () {
        var table = master.closest('table');
        table.querySelectorAll('input[type=checkbox]:not([data-check-all]):not(:disabled)').forEach(function (cb) {
            cb.checked = master.checked;
        });
    });
});

// Confirm dialogs for delete-like forms / buttons
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
        if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
});
document.querySelectorAll('button[data-confirm-btn]').forEach(function (b) {
    b.addEventListener('click', function (ev) {
        if (!confirm(b.getAttribute('data-confirm-btn'))) ev.preventDefault();
    });
});
