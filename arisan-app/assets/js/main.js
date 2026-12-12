/**
 * ARISAN GEN Z - MAIN JAVASCRIPT
 * Interactive helpers, mobile drawer, modals, client-side table filter & confetti
 */

document.addEventListener('DOMContentLoaded', () => {
  // Mobile Sidebar Toggle
  const sidebar = document.querySelector('.app-sidebar');
  const toggleBtn = document.querySelector('.sidebar-toggle-btn');
  const overlay = document.querySelector('.sidebar-overlay');

  if (toggleBtn && sidebar && overlay) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('show');
      overlay.classList.toggle('show');
    });

    overlay.addEventListener('click', () => {
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
    });
  }

  // Password Visibility Toggle
  const togglePasswordBtns = document.querySelectorAll('.toggle-password-btn');
  togglePasswordBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (input) {
        if (input.type === 'password') {
          input.type = 'text';
          btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
        } else {
          input.type = 'password';
          btn.innerHTML = '<i class="fas fa-eye"></i>';
        }
      }
    });
  });

  // Client-Side Live Table Filter
  const liveSearchInputs = document.querySelectorAll('.live-table-search');
  liveSearchInputs.forEach(searchInput => {
    const tableId = searchInput.getAttribute('data-table');
    const table = document.getElementById(tableId);
    if (!table) return;

    searchInput.addEventListener('input', (e) => {
      const term = e.target.value.toLowerCase().trim();
      const rows = table.querySelectorAll('tbody tr');
      
      rows.forEach(row => {
        // Skip empty-state rows
        if (row.classList.contains('empty-row')) return;
        
        const text = row.innerText.toLowerCase();
        if (text.includes(term)) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
    });
  });

  // Auto Dismiss Alert Toasts
  const alerts = document.querySelectorAll('.auto-dismiss-alert');
  alerts.forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-10px)';
      setTimeout(() => alert.remove(), 400);
    }, 4500);
  });
});

// Modal Management
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }
}

// Global Delete Confirmation Modal Handler
function confirmDelete(url, itemName = 'data ini') {
  let modal = document.getElementById('globalDeleteModal');
  if (!modal) {
    const modalHtml = `
      <div class="modal-overlay" id="globalDeleteModal">
        <div class="modal-dialog-genz">
          <div class="modal-header-genz">
            <h3 class="modal-title-genz"><i class="fas fa-exclamation-triangle text-danger" style="color: var(--danger); margin-right: 8px;"></i> Konfirmasi Hapus</h3>
            <button type="button" class="modal-close-btn" onclick="closeModal('globalDeleteModal')">&times;</button>
          </div>
          <div class="modal-body-genz">
            <p style="font-size: 14.5px; color: var(--navy-muted); margin-bottom: 8px;">Apakah kamu yakin ingin menghapus <strong id="deleteItemName">${itemName}</strong>?</p>
            <p style="font-size: 12.5px; color: var(--slate-light);">Tindakan ini permanen dan tidak dapat dibatalkan.</p>
          </div>
          <div class="modal-footer-genz">
            <button type="button" class="btn-genz btn-outline-genz" onclick="closeModal('globalDeleteModal')">Batal</button>
            <a href="#" id="deleteConfirmBtn" class="btn-genz btn-danger-genz">Hapus Sekarang</a>
          </div>
        </div>
      </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    modal = document.getElementById('globalDeleteModal');
  }

  document.getElementById('deleteItemName').innerText = itemName;
  document.getElementById('deleteConfirmBtn').setAttribute('href', url);
  openModal('globalDeleteModal');
}

// Launch Celebratory Confetti (using Canvas Confetti)
function triggerConfetti() {
  if (typeof confetti === 'function') {
    confetti({
      particleCount: 120,
      spread: 70,
      origin: { y: 0.6 },
      colors: ['#38bdf8', '#0ea5e9', '#bae6fd', '#34d399', '#fbbf24']
    });
  }
}
