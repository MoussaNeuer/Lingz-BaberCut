// ============================================================
// LINGZ BARBERCUT — Main JavaScript
// ============================================================

'use strict';

// ── STATE ───────────────────────────────────────────────────
const state = {
  clientType: null,
  serviceId: null,
  serviceName: null,
  servicePrice: null,
  selectedDay: null,
  selectedDayLabel: null,
  currentStep: 1,
  totalSteps: 4,
};

// ── DOM READY ───────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initTypeCards();
  initServiceItems();
  initDayCards();
  initStepNavigation();
  initForm();
  loadDaySlots();
});

// ── STEP MANAGEMENT ─────────────────────────────────────────
function goToStep(n) {
  document.querySelectorAll('.step-panel').forEach((p, i) => {
    p.classList.toggle('active', i + 1 === n);
  });
  document.querySelectorAll('.flow-step').forEach((s, i) => {
    s.classList.toggle('active', i + 1 === n);
    s.classList.toggle('done', i + 1 < n);
  });
  state.currentStep = n;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function initStepNavigation() {
  // Next buttons
  document.querySelectorAll('[data-next]').forEach(btn => {
    btn.addEventListener('click', () => {
      const target = parseInt(btn.dataset.next);
      if (validateStep(state.currentStep)) goToStep(target);
    });
  });

  // Back buttons
  document.querySelectorAll('[data-back]').forEach(btn => {
    btn.addEventListener('click', () => {
      goToStep(parseInt(btn.dataset.back));
    });
  });
}

function validateStep(step) {
  if (step === 1 && !state.clientType) {
    showToast('Veuillez choisir votre type de client', 'error');
    return false;
  }
  if (step === 2 && !state.serviceId) {
    showToast('Veuillez choisir un service', 'error');
    return false;
  }
  if (step === 3 && !state.selectedDay) {
    showToast('Veuillez choisir un jour', 'error');
    return false;
  }
  return true;
}

// ── TYPE CARDS ───────────────────────────────────────────────
function initTypeCards() {
  document.querySelectorAll('.type-card').forEach(card => {
    card.addEventListener('click', () => {
      document.querySelectorAll('.type-card').forEach(c => c.classList.remove('selected'));
      card.classList.add('selected');
      state.clientType = card.dataset.type;

      // Load services for this type
      loadServices(state.clientType);

      // Auto-advance after slight delay
      setTimeout(() => {
        if (validateStep(1)) goToStep(2);
      }, 300);
    });
  });
}

// ── SERVICES ─────────────────────────────────────────────────
function loadServices(type) {
  const list = document.getElementById('service-list');
  if (!list) return;

  list.innerHTML = '<div class="shimmer" style="height:60px;margin-bottom:10px"></div>'.repeat(3);

  fetch(`/lingz-barbercut/api/services.php?type=${type}`)
    .then(r => r.json())
    .then(data => {
      if (!data.success || !data.services.length) {
        list.innerHTML = '<p class="text-muted text-center mt-2">Aucun service disponible.</p>';
        return;
      }
      list.innerHTML = data.services.map(s => `
        <div class="service-item" data-id="${s.id}" data-name="${esc(s.name)}" data-price="${s.price}">
          <div class="service-item-left">
            <div class="service-item-name">${esc(s.name)}</div>
            ${s.description ? `<div class="service-item-desc">${esc(s.description)}</div>` : ''}
          </div>
          <div class="service-item-price">${formatPrice(s.price)}</div>
        </div>
      `).join('');
      initServiceItems();
    })
    .catch(() => {
      list.innerHTML = '<p style="color:var(--danger);text-align:center">Erreur de chargement.</p>';
    });
}

function initServiceItems() {
  document.querySelectorAll('.service-item').forEach(item => {
    item.addEventListener('click', () => {
      document.querySelectorAll('.service-item').forEach(i => i.classList.remove('selected'));
      item.classList.add('selected');
      state.serviceId    = item.dataset.id;
      state.serviceName  = item.dataset.name;
      state.servicePrice = parseInt(item.dataset.price);
    });
  });
}

// ── DAYS ─────────────────────────────────────────────────────
function loadDaySlots() {
  const grid = document.getElementById('day-grid');
  if (!grid) return;

  fetch('/lingz-barbercut/api/slots.php')
    .then(r => r.json())
    .then(data => {
      if (!data.success) return;
      data.slots.forEach(slot => {
        const card = grid.querySelector(`[data-day="${slot.day_date}"]`);
        if (!card) return;
        const slotsEl = card.querySelector('.day-card-slots');
        const badge   = card.querySelector('.day-badge');
        const rem = slot.max_reservations - slot.current_reservations;

        if (slot.is_closed || rem <= 0) {
          card.classList.add(slot.is_closed ? 'closed' : 'full');
          if (slotsEl) slotsEl.textContent = slot.is_closed ? 'Fermé' : 'Complet';
          if (badge) { badge.textContent = slot.is_closed ? 'Fermé' : 'Complet'; badge.className = 'day-badge badge-full'; }
        } else {
          if (slotsEl) slotsEl.textContent = `${rem} place${rem > 1 ? 's' : ''} restante${rem > 1 ? 's' : ''}`;
          if (badge) {
            badge.textContent = rem <= 10 ? 'Dernières places' : 'Disponible';
            badge.className = `day-badge ${rem <= 10 ? 'badge-low' : 'badge-available'}`;
          }
        }
      });
    })
    .catch(console.error);
}

function initDayCards() {
  document.querySelectorAll('.day-card').forEach(card => {
    card.addEventListener('click', () => {
      if (card.classList.contains('full') || card.classList.contains('closed')) return;
      document.querySelectorAll('.day-card').forEach(c => c.classList.remove('selected'));
      card.classList.add('selected');
      state.selectedDay      = card.dataset.day;
      state.selectedDayLabel = card.dataset.label;
    });
  });
}

// ── FORM ──────────────────────────────────────────────────────
function initForm() {
  const form = document.getElementById('reservation-form');
  if (!form) return;

  // Update summary on step 4 load
  document.querySelectorAll('[data-next="4"]').forEach(btn => {
    btn.addEventListener('click', updateSummary);
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!validateForm()) return;

    const submitBtn = form.querySelector('[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner"></span>';

    const formData = {
      client_type:  state.clientType,
      service_id:   state.serviceId,
      selected_day: state.selectedDay,
      full_name:    document.getElementById('full_name').value.trim(),
      phone:        document.getElementById('phone').value.trim(),
    };

    try {
      const res  = await fetch('/lingz-barbercut/api/reserve.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(formData),
      });
      const data = await res.json();

      if (data.success) {
        window.location.href = `/lingz-barbercut/success.php?code=${data.reservation_code}&token=${data.cancel_token}`;
      } else {
        showToast(data.message || 'Erreur lors de la réservation.', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      }
    } catch {
      showToast('Erreur réseau. Vérifiez votre connexion.', 'error');
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalText;
    }
  });
}

function validateForm() {
  const name  = document.getElementById('full_name')?.value.trim();
  const phone = document.getElementById('phone')?.value.trim();
  if (!name || name.length < 2) {
    showToast('Veuillez entrer votre nom complet', 'error');
    return false;
  }
  if (!phone || !/^(\+?221)?[0-9]{8,9}$/.test(phone.replace(/\s/g, ''))) {
    showToast('Numéro WhatsApp invalide', 'error');
    return false;
  }
  return true;
}

function updateSummary() {
  const fields = {
    's-type':    state.clientType === 'child' ? '👦 Enfant' : state.clientType === 'vip' ? '👑 VIP' : '🧔 Adulte',
    's-service': state.serviceName,
    's-day':     state.selectedDayLabel,
    's-price':   state.servicePrice ? formatPrice(state.servicePrice) : '',
  };
  Object.entries(fields).forEach(([id, val]) => {
    const el = document.getElementById(id);
    if (el) el.textContent = val || '—';
  });
}

// ── CANCEL RESERVATION ───────────────────────────────────────
async function cancelReservation(code, token) {
  if (!confirm('Êtes-vous sûr de vouloir annuler cette réservation ?')) return;

  showLoading(true);
  try {
    const res  = await fetch('/lingz-barbercut/api/cancel.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ code, token }),
    });
    const data = await res.json();
    showLoading(false);
    if (data.success) {
      showToast('Réservation annulée.', 'success');
      setTimeout(() => window.location.href = '/lingz-barbercut/', 2000);
    } else {
      showToast(data.message || 'Impossible d\'annuler.', 'error');
    }
  } catch {
    showLoading(false);
    showToast('Erreur réseau.', 'error');
  }
}

// ── HELPERS ──────────────────────────────────────────────────
function formatPrice(amount) {
  return new Intl.NumberFormat('fr-FR').format(amount) + ' FCFA';
}

function esc(str) {
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}

function showToast(msg, type = 'info') {
  let toast = document.getElementById('toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toast';
    toast.className = 'toast';
    document.body.appendChild(toast);
  }
  toast.textContent = msg;
  toast.className = `toast ${type} show`;
  setTimeout(() => toast.classList.remove('show'), 3000);
}

function showLoading(show) {
  let overlay = document.getElementById('loading-overlay');
  if (show && !overlay) {
    overlay = document.createElement('div');
    overlay.id = 'loading-overlay';
    overlay.className = 'loading-overlay';
    overlay.innerHTML = '<div class="spinner" style="width:40px;height:40px;border-width:3px"></div>';
    document.body.appendChild(overlay);
  } else if (!show && overlay) {
    overlay.remove();
  }
}

// ── PWA INSTALL PROMPT ───────────────────────────────────────
let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  deferredPrompt = e;
  const banner = document.getElementById('pwa-banner');
  if (banner) banner.style.display = 'flex';
});

function installPWA() {
  if (!deferredPrompt) return;
  deferredPrompt.prompt();
  deferredPrompt.userChoice.then(() => {
    deferredPrompt = null;
    const banner = document.getElementById('pwa-banner');
    if (banner) banner.style.display = 'none';
  });
}

// Register service worker
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/lingz-barbercut/pwa/service-worker.js')
      .catch(console.error);
  });
}
