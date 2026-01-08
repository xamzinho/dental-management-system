// You can add custom JS here later if needed
document.addEventListener('DOMContentLoaded', () => {
  // Highlight active link based on query param
  const params = new URLSearchParams(window.location.search);
  const bodyPage = document.body?.dataset?.page || '';
  const page = params.get('page') || bodyPage || 'dashboard';
  document.querySelectorAll('.sidebar .nav-link').forEach(a => {
    if (a.href.includes('page=' + page) || (page === 'dashboard' && a.getAttribute('href') === 'index.php?page=dashboard')) {
      a.classList.add('active');
    }
  });

  // Enhance Patients page: AJAX create + list refresh
  if (page === 'patients') {
    const form = document.getElementById('patientForm');
    const alertBox = document.getElementById('patients-alert');
    const tbody = document.getElementById('patients-list');

    const showAlert = (msg, type = 'success') => {
      if (!alertBox) return;
      alertBox.innerHTML = `<div class="alert alert-${type} mb-2">${msg}</div>`;
      setTimeout(() => { if (alertBox) alertBox.innerHTML = ''; }, 3500);
    };

    const renderRows = (rows) => {
      if (!tbody) return;
      if (!rows || rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center text-secondary">No patients yet.</td></tr>';
        return;
      }
      tbody.innerHTML = rows.map((p, idx) => `
        <tr>
          <td>${idx + 1}</td>
          <td>${(p.first_name || '') + ' ' + (p.last_name || '')}</td>
          <td>${p.gender || ''}</td>
          <td>${p.phone || ''}</td>
          <td>${p.email || ''}</td>
          <td>${p.address || ''}</td>
          <td>${p.created_at || ''}</td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-light" href="index.php?page=patients&edit_id=${p.patient_id}"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete this patient?');">
              <input type="hidden" name="delete_patient" value="${p.patient_id}" />
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      `).join('');
    };

    const loadList = async () => {
      try {
        const res = await fetch('api/patients.php?action=list');
        const data = await res.json();
        if (data.success) renderRows(data.patients);
      } catch (e) {
        console.error('Failed to load patients', e);
      }
    };

    // If in create mode (no edit_id), intercept submit for AJAX
    if (form && form.dataset.mode === 'create') {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('button[type="submit"], button:not([type])') || form.querySelector('button');
        if (btn) { btn.disabled = true; }
        try {
          const fd = new FormData(form);
          // API expects POST to create
          const res = await fetch('api/patients.php?action=create', { method: 'POST', body: fd });
          const data = await res.json();
          if (data && data.success) {
            showAlert('Patient created successfully.', 'success');
            form.reset();
            // Refresh list (sorted oldest -> newest so new row appears at bottom)
            await loadList();
          } else {
            showAlert(data?.error || 'Failed to save patient.', 'danger');
          }
        } catch (err) {
          console.error(err);
          showAlert('An unexpected error occurred.', 'danger');
        } finally {
          if (btn) { btn.disabled = false; }
        }
      });
    }

    // Ensure list is fresh on load
    loadList();
  }
});
