// Shared helpers for the Gym Management System pages.

// Usage: <form onsubmit="return confirmDelete('plan')">
function confirmDelete(itemName = 'item') {
    return confirm(`Are you sure you want to delete this ${itemName}? This cannot be undone.`);
}

function confirmUpdate(itemName = 'item') {
    return confirm(`Save changes to this ${itemName}?`);
}

// Unlocks every field inside the element with this id, and swaps the
// Edit button (data-role="edit") for the Save button (data-role="save").
function enableEdit(containerId) {
    const box = document.getElementById(containerId);
    if (!box) return;
    box.querySelectorAll('input:not([type="hidden"]), textarea, select').forEach(field => {
        field.removeAttribute('readonly');
        field.removeAttribute('disabled');
        field.classList.remove('readonly');
    });
    box.querySelectorAll('[data-role="edit"]').forEach(btn => { btn.style.display = 'none'; });
    box.querySelectorAll('[data-role="save"]').forEach(btn => { btn.style.display = 'inline-block'; });
}

// Shows/hides an element; used for collapsible profile sections.
function toggleVisibility(elementId, button) {
    const el = document.getElementById(elementId);
    if (!el) return;
    const hidden = el.style.display === 'none' || getComputedStyle(el).display === 'none';
    el.style.display = hidden ? 'block' : 'none';
    if (button) button.textContent = hidden ? 'Hide Details' : 'Show Details';
}

// Login page: demo account buttons fill in the form.
document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.demo-btn');
    if (!btn) return;
    document.getElementById('email').value = btn.dataset.demoEmail;
    document.getElementById('password').value = btn.dataset.demoPassword;
    document.querySelectorAll('.demo-btn').forEach(b => {
        const on = b === btn;
        b.classList.toggle('bg-iron-red', on);
        b.classList.toggle('text-on-primary', on);
        b.classList.toggle('border-iron-red', on);
        b.classList.toggle('bg-surface-container-high', !on);
        b.classList.toggle('text-on-surface-muted', !on);
    });
});

// Show/hide the element named in data-toggle (e.g. a member's edit row).
document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-toggle]');
    if (!btn) return;
    const target = document.getElementById(btn.dataset.toggle);
    if (!target) return;
    target.hidden = !target.hidden;
    btn.setAttribute('aria-expanded', String(!target.hidden));
});

// Manage Members: live search over the roster.
document.addEventListener('input', (ev) => {
    if (ev.target.id !== 'memberSearch') return;
    const q = ev.target.value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('.member-row').forEach(row => {
        const hit = row.dataset.search.includes(q);
        row.hidden = !hit;
        if (!hit) row.nextElementSibling.hidden = true; // also close its edit row
        shown += hit;
    });
    document.getElementById('noMatch').hidden = shown > 0;
});

// Generate Receipt: picking a plan fills the amount.
function updateAmount(select) {
    const amount = select.options[select.selectedIndex].dataset.amount;
    if (amount) document.getElementById('amount_paid').value = amount;
}

// Generate Receipt: keep the receipt preview in sync with the form.
function syncReceipt() {
    const member = document.getElementById('receiptMember');
    if (!member) return;
    const plan = document.getElementById('receiptPlan');
    const m = member.options[member.selectedIndex];
    const p = plan.options[plan.selectedIndex];
    const amount = Number(document.getElementById('amount_paid').value || 0);
    const taka = '৳' + amount.toLocaleString('en-US', { maximumFractionDigits: 2 });
    const date = document.getElementById('receiptDate').value;
    document.getElementById('previewName').textContent = m.value ? m.textContent.replace(/\s*\(ID \d+\)$/, '') : 'Select a member';
    document.getElementById('previewEmail').textContent = m.dataset.email || '';
    document.getElementById('previewPlan').textContent = p.value ? p.textContent.replace(/\s*\(৳.*\)$/, '') : 'Select a plan';
    document.getElementById('previewDays').textContent = p.dataset.days ? p.dataset.days + ' days' : '';
    document.getElementById('previewRowAmount').textContent = amount ? taka : '';
    document.getElementById('previewTotal').textContent = taka;
    document.getElementById('previewDate').textContent = date
        ? new Date(date + 'T00:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
}
document.addEventListener('input', (ev) => { if (ev.target.closest('#receiptForm')) syncReceipt(); });
document.addEventListener('change', (ev) => { if (ev.target.closest('#receiptForm')) syncReceipt(); });
document.addEventListener('DOMContentLoaded', () => {
    const plan = document.getElementById('receiptPlan');
    if (plan && plan.value && !document.getElementById('amount_paid').value) updateAmount(plan);
    syncReceipt();
});

// Generic live search: <input data-search-target="#box"> hides .search-row elements inside #box
// whose data-search text doesn't contain the query, and shows [data-no-match] when nothing is left.
document.addEventListener('input', (ev) => {
    const sel = ev.target.dataset && ev.target.dataset.searchTarget;
    if (!sel) return;
    const box = document.querySelector(sel);
    const q = ev.target.value.trim().toLowerCase();
    let shown = 0;
    box.querySelectorAll('.search-row').forEach(row => {
        row.hidden = !row.dataset.search.includes(q);
        shown += !row.hidden;
    });
    const empty = box.querySelector('[data-no-match]');
    if (empty) empty.hidden = shown > 0;
});

// Staff form: show only the fields for the picked role.
document.addEventListener('change', (ev) => {
    if (ev.target.id !== 'staffRole') return;
    document.querySelectorAll('[data-role-fields]').forEach(box => {
        const on = box.dataset.roleFields === ev.target.value;
        box.hidden = !on;
        box.disabled = !on; // a disabled fieldset is skipped by validation and not submitted
    });
});
