// ---------- Notification bell ----------
document.addEventListener('DOMContentLoaded', () => {
  const bellBtn = document.getElementById('bellBtn');
  const dropdown = document.getElementById('bellDropdown');
  if (bellBtn && dropdown) {
    bellBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      dropdown.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (!dropdown.contains(e.target) && e.target !== bellBtn) {
        dropdown.classList.remove('open');
      }
    });
  }
});

// ---------- Modal helpers ----------
function openModal(html) {
  closeModal();
  const overlay = document.createElement('div');
  overlay.className = 'modal-overlay';
  overlay.id = 'modalOverlay';
  overlay.innerHTML = `<div class="modal">${html}</div>`;
  overlay.addEventListener('click', (e) => { if (e.target === overlay) closeModal(); });
  document.body.appendChild(overlay);
}
function closeModal() {
  const el = document.getElementById('modalOverlay');
  if (el) el.remove();
}

// ---------- Confirm before destructive actions ----------
document.addEventListener('click', (e) => {
  const btn = e.target.closest('[data-confirm]');
  if (btn && !confirm(btn.dataset.confirm)) {
    e.preventDefault();
  }
});

// ---------- AJAX: mark a bill as paid without a full page reload ----------
function markBillPaid(billId, rowEl) {
  fetch('/api/mark_bill_paid.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ bill_id: billId })
  })
    .then(res => res.json())
    .then(data => {
      if (data.error) { alert(data.error); return; }
      if (rowEl) {
        const statusCell = rowEl.querySelector('.bill-status-cell');
        if (statusCell) statusCell.innerHTML = '<span class="badge badge-paid">paid</span>';
        const actionCell = rowEl.querySelector('.bill-action-cell');
        if (actionCell) actionCell.innerHTML = '';
      }
      if (data.next_bill_created) {
        alert('Payment recorded. Next billing cycle (due ' + data.next_due_date + ') was generated automatically.');
      }
    })
    .catch(() => alert('Something went wrong recording this payment.'));
}
