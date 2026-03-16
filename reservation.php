<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
setSecurityHeaders();
$pdo  = getDB();
$days = $pdo->query("SELECT * FROM daily_slots ORDER BY day_date")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0A0A0A">
<title>Réservation — Lingz BarberCut</title>
<link rel="manifest" href="pwa/manifest.json">
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');
:root{--gold:#C9913A;--gold-light:#E8C06A;--gold-dark:#8B6020;--bg:#0A0A0A;--bg-card:#111;--bg-raised:#181818;--bg-border:#252525;--text:#F0EDE8;--text-muted:#7A7570;--text-secondary:#B0AAA2;--white:#fff;--danger:#C0392B;--success:#27AE60;--warning:#F39C12;--vip:#B8860B;--radius:12px;--radius-sm:8px;--transition:all .25s cubic-bezier(.4,0,.2,1);--font-display:'Cormorant Garamond',serif;--font-ui:'Syne',sans-serif;--font-body:'DM Sans',sans-serif}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;line-height:1.6}
.site-header{position:fixed;top:0;left:0;right:0;z-index:100;padding:16px 20px;background:rgba(10,10,10,.92);backdrop-filter:blur(12px);border-bottom:1px solid var(--bg-border);display:flex;align-items:center;justify-content:space-between}
.logo{display:flex;align-items:center;gap:10px;text-decoration:none}
.logo-icon{width:36px;height:36px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:18px}
.logo-text{font-family:var(--font-ui);font-weight:800;font-size:1.1rem;color:var(--text);letter-spacing:-.02em}
.logo-text span{color:var(--gold)}
.header-badge{font-size:.7rem;font-family:var(--font-ui);font-weight:600;letter-spacing:.1em;color:var(--gold);border:1px solid var(--gold-dark);padding:4px 10px;border-radius:20px;text-transform:uppercase}
.progress-wrap{padding:76px 20px 0}
.flow-steps{display:flex;gap:4px;margin-bottom:8px}
.flow-step{flex:1;height:4px;background:var(--bg-raised);border-radius:2px;transition:var(--transition)}
.flow-step.active{background:var(--gold)}
.flow-step.done{background:var(--gold-dark)}
.step-label{font-size:.7rem;font-family:var(--font-ui);font-weight:700;letter-spacing:.08em;color:var(--text-muted);text-transform:uppercase;margin-bottom:20px}
.step-panel{display:none}
.step-panel.active{display:block;animation:fadeUp .3s ease}
@keyframes fadeUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
.section{padding:24px 20px}
h2{font-family:var(--font-display);font-size:1.8rem;font-weight:400;line-height:1.15;color:var(--white);margin-bottom:8px}
.subtitle{font-size:.85rem;color:var(--text-muted);margin-bottom:20px}
/* Type cards */
.type-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px}
.type-card{border:2px solid var(--bg-border);border-radius:var(--radius);padding:20px 16px;text-align:center;cursor:pointer;transition:var(--transition);background:var(--bg-card);position:relative;overflow:hidden;user-select:none}
.type-card:hover{border-color:var(--gold);transform:translateY(-2px)}
.type-card.selected{border-color:var(--gold);background:rgba(201,145,58,.08)}
.type-card.selected::after{content:'✓';position:absolute;top:8px;right:10px;font-size:.75rem;color:var(--gold);font-family:var(--font-ui);font-weight:700}
.type-card-icon{font-size:2rem;display:block;margin-bottom:8px}
.type-card-name{font-family:var(--font-ui);font-weight:700;font-size:.9rem;color:var(--text);display:block}
.type-card-desc{font-size:.75rem;color:var(--text-muted);margin-top:4px}
.type-card-vip{grid-column:1/-1;background:linear-gradient(135deg,rgba(184,134,11,.1),rgba(255,215,0,.05));border-color:var(--vip);display:flex;align-items:center;gap:16px;text-align:left;padding:20px}
.vip-badge{background:linear-gradient(135deg,var(--vip),#FFD700);color:#000;font-family:var(--font-ui);font-weight:800;font-size:.65rem;letter-spacing:.15em;padding:4px 10px;border-radius:20px;text-transform:uppercase;white-space:nowrap}
/* Services */
.service-list{display:flex;flex-direction:column;gap:10px}
.service-item{border:2px solid var(--bg-border);border-radius:var(--radius);padding:16px;cursor:pointer;transition:var(--transition);background:var(--bg-card);display:flex;align-items:center;justify-content:space-between}
.service-item:hover{border-color:var(--gold);transform:translateX(4px)}
.service-item.selected{border-color:var(--gold);background:rgba(201,145,58,.06)}
.service-name{font-family:var(--font-ui);font-weight:700;font-size:.95rem;color:var(--text)}
.service-desc{font-size:.78rem;color:var(--text-muted);margin-top:2px}
.service-price{font-family:var(--font-display);font-size:1.3rem;font-weight:600;color:var(--gold);white-space:nowrap}
/* Days */
.day-card{border:2px solid var(--bg-border);border-radius:var(--radius);padding:16px 20px;cursor:pointer;transition:var(--transition);background:var(--bg-card);display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.day-card:hover:not(.full):not(.closed){border-color:var(--gold);transform:translateX(4px)}
.day-card.selected{border-color:var(--gold);background:rgba(201,145,58,.06)}
.day-card.full,.day-card.closed{opacity:.4;cursor:not-allowed;pointer-events:none}
.day-name{font-family:var(--font-ui);font-weight:700;font-size:.95rem;color:var(--text)}
.day-slots{font-size:.78rem;color:var(--text-muted);margin-top:2px}
.day-badge{font-family:var(--font-ui);font-size:.7rem;font-weight:700;letter-spacing:.08em;padding:4px 10px;border-radius:20px;text-transform:uppercase;white-space:nowrap}
.badge-available{background:rgba(39,174,96,.15);color:var(--success)}
.badge-low{background:rgba(243,156,18,.15);color:var(--warning)}
.badge-full{background:rgba(192,57,43,.15);color:var(--danger)}
.badge-closed{background:rgba(122,117,112,.15);color:var(--text-muted)}
/* Form */
.form-group{margin-bottom:16px}
.form-label{display:block;font-family:var(--font-ui);font-size:.75rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);margin-bottom:8px}
.form-input{width:100%;background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius-sm);padding:14px 16px;font-size:1rem;font-family:var(--font-body);color:var(--text);transition:var(--transition);outline:none;-webkit-appearance:none}
.form-input:focus{border-color:var(--gold);box-shadow:0 0 0 3px rgba(201,145,58,.12)}
.form-input::placeholder{color:var(--text-muted)}
/* Summary */
.summary-box{background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius);padding:20px;margin-bottom:20px}
.summary-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--bg-border)}
.summary-row:last-child{border-bottom:none}
.summary-label{font-size:.8rem;font-family:var(--font-ui);font-weight:600;letter-spacing:.06em;color:var(--text-muted);text-transform:uppercase}
.summary-value{font-size:.9rem;font-family:var(--font-ui);font-weight:700;color:var(--text);text-align:right}
.summary-price{font-family:var(--font-display);font-size:1.4rem;color:var(--gold)}
/* Buttons */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:16px 32px;border-radius:var(--radius);font-size:.9rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;text-decoration:none;cursor:pointer;border:none;transition:var(--transition);min-height:54px;width:100%;font-family:var(--font-ui)}
.btn-gold{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:#000;box-shadow:0 4px 20px rgba(201,145,58,.3)}
.btn-gold:hover{transform:translateY(-2px);box-shadow:0 8px 32px rgba(201,145,58,.45)}
.btn-gold:disabled{opacity:.6;transform:none;cursor:not-allowed}
.btn-outline{background:transparent;color:var(--text);border:1px solid var(--bg-border)}
.btn-outline:hover{border-color:var(--gold);color:var(--gold)}
.btn-back{background:transparent;border:1px solid var(--bg-border);color:var(--text-muted);padding:10px 20px;font-size:.8rem;min-height:40px;width:auto;margin-bottom:16px;border-radius:var(--radius-sm);cursor:pointer;font-family:var(--font-ui);font-weight:700;letter-spacing:.05em;text-transform:uppercase;transition:var(--transition)}
.btn-back:hover{color:var(--text);border-color:var(--text)}
/* Shimmer */
.shimmer{background:linear-gradient(90deg,var(--bg-raised) 25%,var(--bg-border) 50%,var(--bg-raised) 75%);background-size:200% auto;animation:shimmer 1.5s infinite;border-radius:var(--radius-sm);margin-bottom:10px}
@keyframes shimmer{0%{background-position:-200% center}100%{background-position:200% center}}
/* Toast */
.toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(100px);background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius);padding:14px 24px;font-family:var(--font-ui);font-size:.85rem;font-weight:600;color:var(--text);z-index:9000;transition:transform .3s cubic-bezier(.34,1.56,.64,1);box-shadow:0 4px 24px rgba(0,0,0,.5);min-width:260px;text-align:center;white-space:nowrap}
.toast.show{transform:translateX(-50%) translateY(0)}
.toast.error{border-color:var(--danger);color:var(--danger)}
.toast.success{border-color:var(--success);color:var(--success)}
/* Spinner */
.spinner{width:22px;height:22px;border:2px solid rgba(201,145,58,.2);border-top-color:var(--gold);border-radius:50%;animation:spin .8s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}
</style>
</head>
<body>

<header class="site-header">
  <a href="index.php" class="logo">
    <div class="logo-icon">✂️</div>
    <span class="logo-text">Lingz <span>BarberCut</span></span>
  </a>
  <span class="header-badge">Réservation</span>
</header>

<div class="progress-wrap">
  <div class="flow-steps">
    <div class="flow-step active" id="s1"></div>
    <div class="flow-step" id="s2"></div>
    <div class="flow-step" id="s3"></div>
    <div class="flow-step" id="s4"></div>
  </div>
  <div class="step-label" id="step-label">Étape 1/4 — Type de client</div>
</div>

<!-- STEP 1 — TYPE -->
<div class="step-panel active" id="panel-1">
  <div class="section">
    <h2>Qui vient se faire coiffer ?</h2>
    <p class="subtitle">Le tarif s'adapte automatiquement.</p>
    <div class="type-grid">
      <div class="type-card" data-type="child">
        <span class="type-card-icon">👦</span>
        <span class="type-card-name">Enfant</span>
        <div class="type-card-desc">Moins de 16 ans<br>Dès 2 000 FCFA</div>
      </div>
      <div class="type-card" data-type="adult">
        <span class="type-card-icon">🧔</span>
        <span class="type-card-name">Adulte</span>
        <div class="type-card-desc">16 ans et +<br>Dès 2 500 FCFA</div>
      </div>
      <div class="type-card type-card-vip" data-type="vip">
        <span style="font-size:2rem">👑</span>
        <div style="flex:1">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px">
            <span class="type-card-name">Accès VIP</span>
            <span class="vip-badge">Premium</span>
          </div>
          <div class="type-card-desc">Priorité absolue · Zéro attente · 5 000 FCFA</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- STEP 2 — SERVICE -->
<div class="step-panel" id="panel-2">
  <div class="section">
    <button class="btn-back" id="back-1">← Retour</button>
    <h2>Quel service ?</h2>
    <p class="subtitle" id="type-label-s2">Choisissez une prestation</p>
    <div class="service-list" id="service-list">
      <div class="shimmer" style="height:64px"></div>
      <div class="shimmer" style="height:64px"></div>
      <div class="shimmer" style="height:64px"></div>
    </div>
    <div style="margin-top:20px">
      <button class="btn btn-gold" id="next-3">Continuer →</button>
    </div>
  </div>
</div>

<!-- STEP 3 — JOUR -->
<div class="step-panel" id="panel-3">
  <div class="section">
    <button class="btn-back" id="back-2">← Retour</button>
    <h2>Quel jour ?</h2>
    <p class="subtitle">Semaine de la Korité — 17 au 21 Mars</p>
    <div id="day-grid">
      <?php foreach($days as $d):
        $rem  = $d['max_reservations'] - $d['current_reservations'];
        $full = $rem<=0 || $d['is_closed'];
        $low  = !$full && $rem<=10;
      ?>
      <div class="day-card <?= $full?($d['is_closed']?'closed':'full'):'' ?>"
           data-day="<?= clean($d['day_date']) ?>"
           data-label="<?= clean($d['day_label']) ?>">
        <div>
          <div class="day-name"><?= clean($d['day_label']) ?></div>
          <div class="day-slots">
            <?= $d['is_closed']?'Fermé':($full?'Complet':"{$rem} place".($rem>1?'s':'')." restante".($rem>1?'s':'')) ?>
          </div>
        </div>
        <span class="day-badge <?= $d['is_closed']?'badge-closed':($full?'badge-full':($low?'badge-low':'badge-available')) ?>">
          <?= $d['is_closed']?'Fermé':($full?'Complet':($low?'Dernières':'Dispo')) ?>
        </span>
      </div>
      <?php endforeach; ?>
    </div>
    <button class="btn btn-gold" id="next-4" style="margin-top:10px">Continuer →</button>
  </div>
</div>

<!-- STEP 4 — COORDONNÉES -->
<div class="step-panel" id="panel-4">
  <div class="section">
    <button class="btn-back" id="back-3">← Retour</button>
    <h2>Vos coordonnées</h2>
    <p class="subtitle">Récapitulatif avant confirmation</p>

    <div class="summary-box">
      <div class="summary-row"><span class="summary-label">Type</span><span class="summary-value" id="s-type">—</span></div>
      <div class="summary-row"><span class="summary-label">Service</span><span class="summary-value" id="s-service">—</span></div>
      <div class="summary-row"><span class="summary-label">Jour</span><span class="summary-value" id="s-day">—</span></div>
      <div class="summary-row"><span class="summary-label">Tarif</span><span class="summary-value summary-price" id="s-price">—</span></div>
    </div>

    <form id="reservation-form">
      <div class="form-group">
        <label class="form-label" for="full_name">Nom complet</label>
        <input type="text" id="full_name" name="full_name" class="form-input" placeholder="Ex: Moussa Diallo" autocomplete="name" required maxlength="150">
      </div>
      <div class="form-group">
        <label class="form-label" for="phone">Numéro WhatsApp</label>
        <input type="tel" id="phone" name="phone" class="form-input" placeholder="Ex: 77 123 45 67" autocomplete="tel" required maxlength="20">
        <p style="font-size:.75rem;color:var(--text-muted);margin-top:6px">📱 Pour recevoir votre confirmation</p>
      </div>
      <button type="submit" class="btn btn-gold" id="submit-btn">✓ Confirmer ma réservation</button>
    </form>
  </div>
</div>

<div id="toast" class="toast"></div>

<script>
'use strict';
// ── State ────────────────────────────────────────────────────
const state = { clientType:null, serviceId:null, serviceName:null, servicePrice:null, selectedDay:null, selectedDayLabel:null, currentStep:1 };
const stepLabels = ['Type de client','Service','Jour','Vos coordonnées'];

// ── Goto step ────────────────────────────────────────────────
function goToStep(n) {
  document.querySelectorAll('.step-panel').forEach((p,i) => p.classList.toggle('active', i+1===n));
  document.querySelectorAll('.flow-step').forEach((s,i) => {
    s.classList.toggle('active', i+1===n);
    s.classList.toggle('done', i+1<n);
  });
  document.getElementById('step-label').textContent = `Étape ${n}/4 — ${stepLabels[n-1]}`;
  state.currentStep = n;
  window.scrollTo({top:0,behavior:'smooth'});
}

// ── Validate ─────────────────────────────────────────────────
function validate(step) {
  if (step===1 && !state.clientType)  { showToast('Choisissez votre type de client','error'); return false; }
  if (step===2 && !state.serviceId)   { showToast('Choisissez un service','error'); return false; }
  if (step===3 && !state.selectedDay) { showToast('Choisissez un jour','error'); return false; }
  return true;
}

// ── Type cards ───────────────────────────────────────────────
document.querySelectorAll('.type-card').forEach(c => {
  c.addEventListener('click', () => {
    document.querySelectorAll('.type-card').forEach(x => x.classList.remove('selected'));
    c.classList.add('selected');
    state.clientType = c.dataset.type;
    const labels = {child:'👦 Enfant — tarifs enfant', adult:'🧔 Adulte — tarifs adulte', vip:'👑 VIP — accès prioritaire'};
    document.getElementById('type-label-s2').textContent = labels[state.clientType] || '';
    loadServices(state.clientType);
    setTimeout(() => goToStep(2), 300);
  });
});

// ── Load services ────────────────────────────────────────────
function loadServices(type) {
  const list = document.getElementById('service-list');
  list.innerHTML = '<div class="shimmer" style="height:64px"></div>'.repeat(3);
  state.serviceId = null; state.serviceName = null; state.servicePrice = null;
  // API call — chemin relatif depuis lingzbarber/
  fetch('api/get-services.php?type=' + type)
    .then(r => r.json())
    .then(data => {
      if (!data.success || !data.services.length) {
        list.innerHTML = '<p style="color:var(--text-muted);text-align:center;padding:20px">Aucun service disponible.</p>';
        return;
      }
      list.innerHTML = data.services.map(s => `
        <div class="service-item" data-id="${s.id}" data-name="${esc(s.name)}" data-price="${s.price}">
          <div>
            <div class="service-name">${esc(s.name)}</div>
            ${s.description ? `<div class="service-desc">${esc(s.description)}</div>` : ''}
          </div>
          <div class="service-price">${fmtPrice(s.price)}</div>
        </div>`).join('');
      initServiceItems();
    })
    .catch(() => list.innerHTML = '<p style="color:var(--danger);text-align:center;padding:20px">Erreur de chargement.</p>');
}

function initServiceItems() {
  document.querySelectorAll('.service-item').forEach(item => {
    item.addEventListener('click', () => {
      document.querySelectorAll('.service-item').forEach(x => x.classList.remove('selected'));
      item.classList.add('selected');
      state.serviceId    = item.dataset.id;
      state.serviceName  = item.dataset.name;
      state.servicePrice = parseInt(item.dataset.price);
    });
  });
}

// ── Day cards ────────────────────────────────────────────────
document.querySelectorAll('.day-card').forEach(c => {
  c.addEventListener('click', () => {
    if (c.classList.contains('full') || c.classList.contains('closed')) return;
    document.querySelectorAll('.day-card').forEach(x => x.classList.remove('selected'));
    c.classList.add('selected');
    state.selectedDay      = c.dataset.day;
    state.selectedDayLabel = c.dataset.label;
  });
});

// ── Navigation ───────────────────────────────────────────────
document.getElementById('back-1').addEventListener('click', () => goToStep(1));
document.getElementById('back-2').addEventListener('click', () => goToStep(2));
document.getElementById('back-3').addEventListener('click', () => goToStep(3));

document.getElementById('next-3').addEventListener('click', () => {
  if (validate(2)) goToStep(3);
});

document.getElementById('next-4').addEventListener('click', () => {
  if (validate(3)) { updateSummary(); goToStep(4); }
});

function updateSummary() {
  const typeMap = {child:'👦 Enfant', adult:'🧔 Adulte', vip:'👑 VIP'};
  document.getElementById('s-type').textContent    = typeMap[state.clientType] || '—';
  document.getElementById('s-service').textContent = state.serviceName || '—';
  document.getElementById('s-day').textContent     = state.selectedDayLabel || '—';
  document.getElementById('s-price').textContent   = state.servicePrice ? fmtPrice(state.servicePrice) : '—';
}

// ── Form submit ──────────────────────────────────────────────
document.getElementById('reservation-form').addEventListener('submit', async e => {
  e.preventDefault();
  const name  = document.getElementById('full_name').value.trim();
  const phone = document.getElementById('phone').value.trim();
  if (!name || name.length < 2)         { showToast('Entrez votre nom complet','error'); return; }
  if (!phone || !/^(\+?221)?[0-9]{8,9}$/.test(phone.replace(/\s/g,''))) {
    showToast('Numéro WhatsApp invalide','error'); return;
  }
  const btn = document.getElementById('submit-btn');
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span>';

  try {
    // API — chemin relatif
    const res  = await fetch('api/create-reservation.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ client_type:state.clientType, service_id:state.serviceId, selected_day:state.selectedDay, full_name:name, phone:phone })
    });
    const data = await res.json();
    if (data.success) {
      window.location.href = `success.php?code=${data.reservation_code}&token=${data.cancel_token}`;
    } else {
      showToast(data.message || 'Erreur. Réessayez.', 'error');
      btn.disabled = false; btn.innerHTML = orig;
    }
  } catch {
    showToast('Erreur réseau. Vérifiez votre connexion.', 'error');
    btn.disabled = false; btn.innerHTML = orig;
  }
});

// ── Helpers ──────────────────────────────────────────────────
function fmtPrice(n) { return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA'; }
function esc(s) { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }
function showToast(msg, type='info') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = `toast ${type} show`;
  clearTimeout(t._timer);
  t._timer = setTimeout(() => t.classList.remove('show'), 3000);
}
// Service Worker
if ('serviceWorker' in navigator) navigator.serviceWorker.register('pwa/service-worker.js').catch(()=>{});
</script>
</body>
</html>
