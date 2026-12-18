/**
 * Radinfo Tech - Admin Dashboard Client Scripts
 */

function togglePasswordVisibility() {
  const pwInput = document.getElementById('password');
  const eyeIcon = document.getElementById('eye-icon');
  if (!pwInput) return;

  if (pwInput.type === 'password') {
    pwInput.type = 'text';
    eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
  } else {
    pwInput.type = 'password';
    eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
  }
}

let currentFilter = 'all';

function setFilter(status, btnElement) {
  currentFilter = status;
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  btnElement.classList.add('active');
  applyFilters();
}

function filterInquiries() {
  applyFilters();
}

function applyFilters() {
  const searchQuery = (document.getElementById('inquirySearch')?.value || '').toLowerCase().trim();
  const rows = document.querySelectorAll('.inquiry-row');
  let visibleCount = 0;

  rows.forEach(row => {
    const rowStatus = row.getAttribute('data-status');
    const textContent = row.textContent.toLowerCase();

    const matchesStatus = (currentFilter === 'all' || rowStatus === currentFilter);
    const matchesSearch = (!searchQuery || textContent.includes(searchQuery));

    if (matchesStatus && matchesSearch) {
      row.style.display = '';
      visibleCount++;
    } else {
      row.style.display = 'none';
    }
  });

  const countElem = document.getElementById('visible-count');
  if (countElem) countElem.textContent = visibleCount;
}

async function updateInquiryStatus(id, newStatus, selectElement) {
  const oldClass = Array.from(selectElement.classList).find(c => c.startsWith('status-'));
  
  try {
    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('id', id);
    formData.append('status', newStatus);

    const res = await fetch('/admin/api.php', {
      method: 'POST',
      body: formData
    });
    const result = await res.json();

    if (result.status === 'success') {
      if (oldClass) selectElement.classList.remove(oldClass);
      selectElement.classList.add('status-' + newStatus);

      // Update row data-status
      const row = selectElement.closest('.inquiry-row');
      if (row) row.setAttribute('data-status', newStatus);

      // Update metrics if visible
      recalcMetrics();
    } else {
      alert('Failed to update status: ' + (result.message || 'Unknown error'));
    }
  } catch (err) {
    alert('Network error while updating status');
  }
}

function recalcMetrics() {
  const rows = document.querySelectorAll('.inquiry-row');
  let total = rows.length;
  let newCount = 0;
  let progCount = 0;
  let repCount = 0;

  rows.forEach(r => {
    const s = r.getAttribute('data-status');
    if (s === 'new') newCount++;
    else if (s === 'in_progress') progCount++;
    else if (s === 'replied') repCount++;
  });

  const elTotal = document.getElementById('stat-total');
  const elNew = document.getElementById('stat-new');
  const elProg = document.getElementById('stat-in-progress');
  const elRep = document.getElementById('stat-replied');

  if (elTotal) elTotal.textContent = total;
  if (elNew) elNew.textContent = newCount;
  if (elProg) elProg.textContent = progCount;
  if (elRep) elRep.textContent = repCount;
}

async function deleteInquiry(id) {
  if (!confirm(`Are you sure you want to permanently delete inquiry #${id}?`)) {
    return;
  }

  try {
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    const res = await fetch('/admin/api.php', {
      method: 'POST',
      body: formData
    });
    const result = await res.json();

    if (result.status === 'success') {
      const row = document.querySelector(`.inquiry-row[data-id="${id}"]`);
      if (row) {
        row.style.opacity = '0';
        setTimeout(() => {
          row.remove();
          recalcMetrics();
          applyFilters();
        }, 200);
      }
    } else {
      alert('Failed to delete: ' + (result.message || 'Unknown error'));
    }
  } catch (err) {
    alert('Error connecting to server.');
  }
}

async function viewInquiry(id) {
  try {
    const res = await fetch(`/admin/api.php?action=get_inquiry&id=${id}`);
    const result = await res.json();

    if (result.status === 'success' && result.data) {
      const item = result.data;
      const fullPhone = (item.country_code || '+91') + ' ' + (item.phone || '');

      document.getElementById('modalClientName').textContent = item.full_name || 'Client Inquiry';
      document.getElementById('modalTimestamp').textContent = `Received on ${item.created_at || ''} (IP: ${item.ip_address || 'N/A'})`;
      document.getElementById('modalService').textContent = item.service || 'N/A';
      document.getElementById('modalStatusBadge').innerHTML = `<span class="service-pill" style="text-transform: capitalize;">${item.status}</span>`;
      
      const emailLink = document.getElementById('modalEmailLink');
      emailLink.textContent = item.email || '';
      emailLink.href = `mailto:${item.email}?subject=Re:%20Inquiry%20from%20Radinfo%20Tech`;

      const phoneLink = document.getElementById('modalPhoneLink');
      phoneLink.textContent = fullPhone;
      phoneLink.href = `tel:${fullPhone.replace(/\s+/g, '')}`;

      document.getElementById('modalMessage').textContent = item.message || '';

      const replyBtn = document.getElementById('modalReplyBtn');
      replyBtn.href = `mailto:${item.email}?subject=Re:%20Inquiry%20regarding%20${encodeURIComponent(item.service)}&body=Hello%20${encodeURIComponent(item.full_name)}%2C%0A%0AThank%20you%20for%20reaching%20out%20to%20Radinfo%20Tech.`;

      document.getElementById('detailModal').classList.add('open');
    } else {
      alert('Could not load inquiry details.');
    }
  } catch (e) {
    alert('Network error loading details.');
  }
}

function closeModal() {
  document.getElementById('detailModal')?.classList.remove('open');
}

// Close modal on escape key
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') closeModal();
});
