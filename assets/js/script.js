// ------------------------------------------------------------------
// Shared date-limit helper: a date can't be before the vehicle's year
// of manufacture, and can't be a future date (used on accidents.php /
// accident_edit.php, based on the currently selected vehicle).
// ------------------------------------------------------------------
function applyAccidentDateLimits(vehicleSelectEl, dateInputId) {
  const dateInput = document.getElementById(dateInputId);
  if (!dateInput) return;

  const today = new Date().toISOString().split('T')[0];
  dateInput.max = today;

  const selectedOption = vehicleSelectEl && vehicleSelectEl.selectedOptions
    ? vehicleSelectEl.selectedOptions[0]
    : null;
  const year = selectedOption ? selectedOption.getAttribute('data-year') : '';
  dateInput.min = year ? (year + '-01-01') : '';
}

// ------------------------------------------------------------------
// Maintenance type & record handling (used on vehicle_detail.php)
// ------------------------------------------------------------------

let currentTypeId = null;
let currentTypeName = '';
let currentRecords = [];

function openTypeModal(typeId, typeName) {
  currentTypeId = typeId;
  currentTypeName = typeName;
  document.getElementById('typeRecordsModalTitle').textContent = typeName + ' - Records';
  document.getElementById('recordTypeId').value = typeId;
  document.getElementById('recordsListContainer').innerHTML = '<p class="text-muted small">Loading...</p>';
  resetRecordForm();

  const modalEl = document.getElementById('typeRecordsModal');
  const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  modal.show();

  fetch('get_maintenance_records.php?type_id=' + encodeURIComponent(typeId))
    .then(r => r.json())
    .then(data => {
      currentRecords = data.records || [];
      renderRecordsList(currentRecords);
    })
    .catch(() => {
      document.getElementById('recordsListContainer').innerHTML =
        '<p class="text-danger small">Failed to load records.</p>';
    });
}

function renderRecordsList(records) {
  const container = document.getElementById('recordsListContainer');
  if (!records.length) {
    container.innerHTML = '<p class="text-muted small">No records yet for this maintenance type.</p>';
    return;
  }
  let html = '<div class="table-responsive"><table class="table table-pfa table-sm">';
  html += '<thead><tr><th>Date</th><th>Repaired At</th><th>Description</th><th>Cost</th><th></th></tr></thead><tbody>';
  records.forEach(rec => {
    html += '<tr>' +
      '<td>' + escapeHtml(rec.work_date_formatted) + '</td>' +
      '<td>' + escapeHtml(rec.workshop || '-') + '</td>' +
      '<td>' + escapeHtml(rec.description || '-') + '</td>' +
      '<td>' + (rec.cost ? 'Rs. ' + escapeHtml(rec.cost) : '-') + '</td>' +
      '<td class="text-nowrap">' +
        '<button class="btn btn-sm btn-outline-success me-1" onclick="editRecord(' + rec.id + ')"><i class="fa-solid fa-pen-to-square"></i></button>' +
        '<button class="btn btn-sm btn-outline-danger" onclick="deleteRecord(' + rec.id + ')"><i class="fa-solid fa-trash"></i></button>' +
      '</td>' +
      '</tr>';
  });
  html += '</tbody></table></div>';
  container.innerHTML = html;
}

function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function editRecord(id) {
  const rec = currentRecords.find(r => parseInt(r.id, 10) === parseInt(id, 10));
  if (!rec) return;

  document.getElementById('editingRecordId').value = rec.id;
  document.getElementById('recordWorkDate').value = rec.work_date;
  document.getElementById('recordWorkshop').value = rec.workshop || '';
  document.getElementById('recordCost').value = rec.cost || '';
  document.getElementById('recordDescription').value = rec.description || '';

  document.getElementById('recordFormHeading').textContent = 'Edit Record';
  document.getElementById('recordSubmitBtn').innerHTML = '<i class="fa-solid fa-check me-1"></i>Update Record';
  document.getElementById('cancelEditRecordBtn').classList.remove('d-none');

  document.getElementById('recordFormHeading').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function resetRecordForm() {
  const form = document.getElementById('addRecordForm');
  if (!form) return;
  form.reset();
  document.getElementById('editingRecordId').value = '';
  document.getElementById('recordFormHeading').textContent = 'Add New Record';
  document.getElementById('recordSubmitBtn').innerHTML = '<i class="fa-solid fa-plus me-1"></i>Add Record';
  document.getElementById('cancelEditRecordBtn').classList.add('d-none');
}

function deleteRecord(id) {
  if (!confirm('Delete this maintenance record?')) return;
  fetch('maintenance_record_delete.php?id=' + id)
    .then(r => r.json())
    .then(() => openTypeModal(currentTypeId, currentTypeName));
}

document.addEventListener('DOMContentLoaded', function () {
  const addTypeForm = document.getElementById('addTypeForm');
  if (addTypeForm) {
    addTypeForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const formData = new FormData(addTypeForm);
      fetch('maintenance_type_save.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            window.location.reload();
          } else {
            alert(data.message || 'Failed to add column.');
          }
        });
    });
  }

  const addRecordForm = document.getElementById('addRecordForm');
  if (addRecordForm) {
    addRecordForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const formData = new FormData(addRecordForm);
      const editingId = document.getElementById('editingRecordId').value;
      const url = editingId ? 'maintenance_record_update.php' : 'maintenance_record_save.php';

      fetch(url, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            resetRecordForm();
            openTypeModal(currentTypeId, currentTypeName);
          } else {
            alert(data.message || 'Failed to save record.');
          }
        });
    });
  }
});
