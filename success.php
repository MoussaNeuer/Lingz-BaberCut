<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
setSecurityHeaders();

$code  = clean($_GET['code']  ?? '');
$token = $_GET['token'] ?? '';
if (!$code) {
  header('Location: index.php');
  exit;
}

$pdo  = getDB();
$stmt = $pdo->prepare("SELECT * FROM reservations WHERE reservation_code = ?");
$stmt->execute([$code]);
$res  = $stmt->fetch();
if (!$res) {
  header('Location: index.php');
  exit;
}

// Capacité max du jour
$slotStmt = $pdo->prepare("SELECT max_reservations FROM daily_slots WHERE day_date = ?");
$slotStmt->execute([$res['selected_day']]);
$maxSlots = (int)($slotStmt->fetchColumn() ?: 40);

// Ticket code et numéro de passage (compatibilité anciennes résa)
$ticketCode  = $res['ticket_code']  ?? $res['reservation_code'];
$queueNumber = (int)($res['queue_number'] ?? 0);

$typeLabels   = ['child' => 'Enfant', 'adult' => 'Adulte', 'vip' => 'VIP'];
$statusLabels = STATUSES;

$waNum = $pdo->query(
  "SELECT setting_value FROM settings WHERE setting_key='whatsapp_number'"
)->fetchColumn() ?: '221700000000';
$waMsg = urlencode(
  "Bonjour Lingz BarberCut !\n" .
    "Ticket : {$ticketCode}\n" .
    "Nom : {$res['full_name']}\n" .
    "Service : {$res['service_name']}\n" .
    "Jour : " . formatDay($res['selected_day']) . "\n" .
    "Numéro : #{$queueNumber}"
);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#0A0A0A">
  <title>Mon Ticket — Lingz BarberCut</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&family=Source+Code+Pro:wght@500;700&display=swap');

    :root {
      --gold: #C9913A;
      --gold-light: #E8C06A;
      --gold-dark: #8B6020;
      --bg: #0A0A0A;
      --bg-card: #111;
      --bg-raised: #181818;
      --bg-border: #252525;
      --text: #F0EDE8;
      --text-muted: #7A7570;
      --text-secondary: #B0AAA2;
      --white: #fff;
      --danger: #C0392B;
      --success: #27AE60;
      --warning: #F39C12;
      --vip: #B8860B;
      --radius: 12px;
      --radius-sm: 8px;
      --font-display: 'Cormorant Garamond', serif;
      --font-ui: 'Syne', sans-serif;
      --font-body: 'DM Sans', sans-serif;
      --font-mono: 'Source Code Pro', monospace
    }

    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0
    }

    html {
      -webkit-text-size-adjust: 100%
    }

    body {
      font-family: var(--font-body);
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      line-height: 1.5
    }

    /* Header */
    .site-header {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 100;
      padding: 14px 20px;
      background: rgba(10, 10, 10, .94);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--bg-border);
      display: flex;
      align-items: center;
      justify-content: space-between
    }

    .logo {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none
    }

    .logo-icon {
      width: 34px;
      height: 34px;
      background: linear-gradient(135deg, var(--gold), var(--gold-light));
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 17px
    }

    .logo-text {
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: 1rem;
      color: var(--text)
    }

    .logo-text span {
      color: var(--gold)
    }

    /* Page */
    .page {
      padding: 78px 16px 40px;
      display: flex;
      flex-direction: column;
      align-items: center;
      min-height: 100vh
    }

    /* Success icon */
    .success-icon {
      width: 70px;
      height: 70px;
      background: rgba(39, 174, 96, .12);
      border: 2px solid var(--success);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.8rem;
      margin-bottom: 14px;
      animation: popIn .45s cubic-bezier(.34, 1.56, .64, 1)
    }

    @keyframes popIn {
      from {
        transform: scale(0);
        opacity: 0
      }

      to {
        transform: scale(1);
        opacity: 1
      }
    }

    .success-title {
      font-family: var(--font-display);
      font-size: 1.9rem;
      font-weight: 400;
      color: var(--white);
      text-align: center;
      margin-bottom: 4px
    }

    .success-title em {
      font-style: italic;
      color: var(--gold)
    }

    .success-sub {
      font-size: .82rem;
      color: var(--text-muted);
      text-align: center;
      margin-bottom: 26px
    }

    /* ── TICKET ────────────────────────────────────────────── */
    .ticket-wrap {
      width: 100%;
      max-width: 350px;
      margin-bottom: 22px
    }

    .ticket {
      background: var(--bg-card);
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 8px 40px rgba(0, 0, 0, .6), 0 0 0 1px rgba(201, 145, 58, .15);
      position: relative;
    }

    /* Perforation simulée entre header et code */
    .ticket-perf {
      position: relative;
      height: 20px;
      background: var(--bg-card);
      display: flex;
      align-items: center;
      overflow: visible;
    }

    .ticket-perf::before,
    .ticket-perf::after {
      content: '';
      position: absolute;
      width: 20px;
      height: 20px;
      background: var(--bg);
      border-radius: 50%;
      z-index: 2;
    }

    .ticket-perf::before {
      left: -10px
    }

    .ticket-perf::after {
      right: -10px
    }

    .ticket-perf-line {
      flex: 1;
      border-top: 2px dashed var(--bg-border);
      margin: 0 14px;
    }

    /* Header ticket */
    .ticket-head {
      background: linear-gradient(160deg, #1a1008 0%, #2d1f0a 50%, #1a1008 100%);
      padding: 20px 20px 20px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .ticket-head::after {
      content: '';
      position: absolute;
      inset: 0;
      background: repeating-linear-gradient(45deg, transparent, transparent 12px, rgba(201, 145, 58, .04) 12px, rgba(201, 145, 58, .04) 24px);
      pointer-events: none;
    }

    .ticket-brand {
      font-family: var(--font-ui);
      font-size: .65rem;
      font-weight: 700;
      letter-spacing: .2em;
      color: var(--gold-dark);
      text-transform: uppercase;
      margin-bottom: 8px;
      display: block
    }

    .ticket-scissors {
      font-size: 1.9rem;
      display: block;
      margin-bottom: 6px;
      filter: drop-shadow(0 0 8px rgba(201, 145, 58, .4))
    }

    .ticket-salon {
      font-family: var(--font-display);
      font-size: 1.5rem;
      font-weight: 600;
      color: var(--white);
      letter-spacing: .02em;
      line-height: 1
    }

    .ticket-salon span {
      color: var(--gold);
      font-style: italic
    }

    /* Code ticket */
    .ticket-code-section {
      background: linear-gradient(135deg, var(--gold-dark), var(--gold), var(--gold-light), var(--gold));
      padding: 12px 20px;
      text-align: center;
    }

    .ticket-code-label {
      font-family: var(--font-ui);
      font-size: .6rem;
      font-weight: 700;
      letter-spacing: .2em;
      text-transform: uppercase;
      color: rgba(0, 0, 0, .5);
      display: block;
      margin-bottom: 3px
    }

    .ticket-code-value {
      font-family: var(--font-mono);
      font-size: 1.3rem;
      font-weight: 700;
      color: #000;
      letter-spacing: .06em
    }

    <?php if ($res['client_type'] === 'vip'): ?>.ticket-code-section {
      background: linear-gradient(135deg, #8B6020, #C9913A, #FFD700, #C9913A)
    }

    <?php endif; ?>

    /* Body */
    .ticket-body {
      padding: 16px 18px 8px
    }

    /* Numéro de passage */
    .queue-block {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: var(--bg-raised);
      border: 1px solid var(--bg-border);
      border-radius: var(--radius);
      padding: 12px 14px;
      margin-bottom: 14px;
    }

    .queue-left {}

    .queue-label {
      font-family: var(--font-ui);
      font-size: .65rem;
      font-weight: 700;
      letter-spacing: .1em;
      text-transform: uppercase;
      color: var(--text-muted)
    }

    .queue-number {
      font-family: var(--font-display);
      font-size: 2.2rem;
      font-weight: 600;
      color: var(--gold);
      line-height: 1.1
    }

    .queue-of {
      font-size: .72rem;
      color: var(--text-muted);
      font-family: var(--font-ui);
      margin-top: 1px
    }

    .queue-pill {
      background: linear-gradient(135deg, var(--gold-dark), var(--gold));
      color: #000;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .72rem;
      letter-spacing: .08em;
      padding: 8px 14px;
      border-radius: 20px;
      text-transform: uppercase;
      white-space: nowrap
    }

    <?php if ($res['client_type'] === 'vip'): ?>.queue-block {
      border-color: var(--vip);
      background: rgba(184, 134, 11, .06)
    }

    .queue-pill {
      background: linear-gradient(135deg, var(--vip), #FFD700)
    }

    <?php endif; ?>

    /* Info rows */
    .info-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid var(--bg-border);
      gap: 8px
    }

    .info-row:last-child {
      border-bottom: none
    }

    .info-key {
      font-family: var(--font-ui);
      font-size: .65rem;
      font-weight: 700;
      letter-spacing: .1em;
      text-transform: uppercase;
      color: var(--text-muted);
      flex-shrink: 0
    }

    .info-val {
      font-family: var(--font-ui);
      font-size: .88rem;
      font-weight: 700;
      color: var(--text);
      text-align: right
    }

    .info-val.gold {
      color: var(--gold);
      font-family: var(--font-display);
      font-size: 1.1rem
    }

    /* Status badge */
    .status-badge {
      display: inline-flex;
      align-items: center;
      padding: 3px 8px;
      border-radius: 12px;
      font-size: .65rem;
      font-family: var(--font-ui);
      font-weight: 700;
      letter-spacing: .05em;
      text-transform: uppercase
    }

    .status-pending {
      background: rgba(243, 156, 18, .15);
      color: var(--warning)
    }

    .status-confirmed {
      background: rgba(39, 174, 96, .15);
      color: var(--success)
    }

    .status-cancelled {
      background: rgba(192, 57, 43, .15);
      color: var(--danger)
    }

    .status-done {
      background: rgba(122, 117, 112, .15);
      color: var(--text-muted)
    }

    /* Footer ticket */
    .ticket-footer {
      padding: 14px 18px 18px;
      border-top: 2px dashed var(--bg-border);
      text-align: center
    }

    .barcode-wrap {
      display: flex;
      justify-content: center;
      margin-bottom: 6px
    }

    .ticket-code-small {
      font-family: var(--font-mono);
      font-size: .65rem;
      color: var(--text-muted);
      letter-spacing: .15em;
      display: block;
      margin-bottom: 6px
    }

    .ticket-note {
      font-size: .7rem;
      color: var(--text-muted);
      font-family: var(--font-ui);
      font-weight: 600;
      letter-spacing: .05em
    }

    /* ── Buttons ─────────────────────────────────────────────── */
    .actions {
      width: 100%;
      max-width: 350px;
      display: flex;
      flex-direction: column;
      gap: 10px
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 14px 20px;
      border-radius: var(--radius);
      font-family: var(--font-ui);
      font-size: .85rem;
      font-weight: 700;
      letter-spacing: .05em;
      text-transform: uppercase;
      text-decoration: none;
      cursor: pointer;
      border: none;
      min-height: 50px;
      width: 100%;
      transition: all .25s;
      -webkit-tap-highlight-color: transparent
    }

    .btn-download {
      background: linear-gradient(135deg, var(--gold-dark), var(--gold), var(--gold-light));
      color: #000;
      box-shadow: 0 4px 20px rgba(201, 145, 58, .35);
      font-size: .9rem
    }

    .btn-download:active {
      transform: translateY(2px)
    }

    .btn-download.loading {
      opacity: .7;
      pointer-events: none
    }

    .btn-wa {
      background: linear-gradient(135deg, #1A8C3E, #25D366);
      color: #fff
    }

    .btn-outline {
      background: transparent;
      color: var(--text);
      border: 1px solid var(--bg-border)
    }

    .btn-outline:hover {
      border-color: var(--gold);
      color: var(--gold)
    }

    .btn-cancel {
      background: transparent;
      color: var(--danger);
      border: 1px solid rgba(192, 57, 43, .35);
      font-size: .8rem
    }

    .spinner {
      width: 18px;
      height: 18px;
      border: 2px solid rgba(0, 0, 0, .2);
      border-top-color: #000;
      border-radius: 50%;
      animation: spin .7s linear infinite;
      display: inline-block
    }

    @keyframes spin {
      to {
        transform: rotate(360deg)
      }
    }

    .footer-note {
      font-size: .72rem;
      color: var(--text-muted);
      text-align: center;
      margin-top: 18px;
      max-width: 300px;
      line-height: 1.5
    }

    /* Print */
    @media print {

      .site-header,
      .actions,
      .footer-note {
        display: none !important
      }

      body {
        background: #fff
      }

      .ticket {
        box-shadow: none;
        border: 2px solid #C9913A
      }

      .ticket-head,
      .ticket-code-section {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact
      }
    }
  </style>
</head>

<body>

  <header class="site-header">
    <a href="index.php" class="logo">
      <div class="logo-icon">✂️</div>
      <span class="logo-text">Lingz <span>BarberCut</span></span>
    </a>
  </header>

  <div class="page">

    <div class="success-icon">✅</div>
    <h1 class="success-title">Réservation<br><em>confirmée !</em></h1>
    <p class="success-sub">Votre ticket numérique est prêt</p>

    <!-- ══ TICKET À CAPTURER ══ -->
    <div class="ticket-wrap">
      <div class="ticket" id="ticket-to-download">

        <div class="ticket-head">
          <span class="ticket-brand">✦ Korité 2026 ✦</span>
          <span class="ticket-scissors">✂️</span>
          <div class="ticket-salon">Lingz <span>BarberCut</span></div>
        </div>

        <div class="ticket-code-section">
          <span class="ticket-code-label">Ticket</span>
          <div class="ticket-code-value"><?= clean($ticketCode) ?></div>
        </div>

        <!-- Perforation -->
        <div class="ticket-perf">
          <div class="ticket-perf-line"></div>
        </div>

        <div class="ticket-body">

          <!-- Numéro de passage -->
          <div class="queue-block">
            <div class="queue-left">
              <div class="queue-label">Numéro de passage</div>
              <div class="queue-number"><?= $queueNumber ?: '—' ?></div>
              <div class="queue-of">sur <?= $maxSlots ?> places</div>
            </div>
            <div class="queue-pill">
              <?= $queueNumber ?: '—' ?> / <?= $maxSlots ?>
            </div>
          </div>

          <div class="info-row">
            <span class="info-key">Nom</span>
            <span class="info-val"><?= clean($res['full_name']) ?></span>
          </div>
          <div class="info-row">
            <span class="info-key">Service</span>
            <span class="info-val"><?= clean($res['service_name']) ?></span>
          </div>
          <div class="info-row">
            <span class="info-key">Type</span>
            <span class="info-val" <?= $res['client_type'] === 'vip' ? 'style="color:var(--vip)"' : '' ?>>
              <?= $res['client_type'] === 'vip' ? '👑 VIP Priority' : ($typeLabels[$res['client_type']] ?? clean($res['client_type'])) ?>
            </span>
          </div>
          <div class="info-row">
            <span class="info-key">Jour</span>
            <span class="info-val" style="color:var(--gold)"><?= formatDay($res['selected_day']) ?></span>
          </div>
          <div class="info-row">
            <span class="info-key">Prix</span>
            <span class="info-val gold"><?= formatPrice($res['price']) ?></span>
          </div>
          <div class="info-row">
            <span class="info-key">Statut</span>
            <span class="status-badge status-<?= $res['status'] ?>"><?= $statusLabels[$res['status']] ?? $res['status'] ?></span>
          </div>

        </div>

        <div class="ticket-footer">
          <div class="barcode-wrap">
            <svg width="178" height="34" viewBox="0 0 178 34" xmlns="http://www.w3.org/2000/svg">
              <?php srand(crc32($ticketCode));
              $x = 0;
              while ($x < 178) {
                $w = rand(1, 4);
                $g = rand(1, 3);
                echo "<rect x='{$x}' y='2' width='{$w}' height='30' fill='#F0EDE8' rx='0.5'/>";
                $x += $w + $g;
              } ?>
            </svg>
          </div>
          <span class="ticket-code-small"><?= clean($ticketCode) ?></span>
          <div class="ticket-note">Présentez ce ticket au salon ✂️</div>
        </div>

      </div>
    </div>

    <!-- Boutons -->
    <div class="actions">
      <button class="btn btn-download" id="btn-download" onclick="downloadTicket()">
        📥 Télécharger mon ticket
      </button>
      <a href="https://wa.me/<?= $waNum ?>?text=<?= $waMsg ?>" target="_blank" class="btn btn-wa">
        📲 Partager sur WhatsApp
      </a>
      <button onclick="window.print()" class="btn btn-outline">🖨️ Imprimer</button>
      <?php if (!empty($token) && $token === $res['cancel_token']): ?>
        <a href="cancel.php?code=<?= clean($res['reservation_code']) ?>&token=<?= htmlspecialchars($token) ?>" class="btn btn-cancel">
          ✕ Annuler cette réservation
        </a>
      <?php endif; ?>
      <a href="index.php" class="btn btn-outline">← Retour à l'accueil</a>
    </div>

    <p class="footer-note">
      Conservez ce ticket sur votre téléphone.<br>
      Réf : <strong style="color:var(--gold);font-family:var(--font-mono)"><?= clean($res['reservation_code']) ?></strong>
    </p>

  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"
    integrity="sha512-BNaRQnYJYiPSqHHDb58B0yaPfCu+Wgds8Gp/gU33kqBtgNS4tSPHuGibyoeqMV/TJlSKda6FXzoEyYGjTe+vXA=="
    crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <script>
    function downloadTicket() {
      const btn = document.getElementById('btn-download');
      const ticket = document.getElementById('ticket-to-download');
      const filename = 'ticket-<?= clean($ticketCode) ?>.png';
      const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;

      btn.classList.add('loading');
      btn.innerHTML = '<span class="spinner"></span> Génération...';

      html2canvas(ticket, {
          scale: 2,
          useCORS: true,
          allowTaint: true,
          backgroundColor: '#111111',
          logging: false,
          imageTimeout: 8000,
          onclone: function(doc) {
            // Injecter les polices dans le clone pour un rendu fidèle
            const s = doc.createElement('style');
            s.textContent = "@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Syne:wght@700;800&family=DM+Sans:wght@400;500&family=Source+Code+Pro:wght@500;700&display=swap');";
            doc.head.appendChild(s);
          }
        })
        .then(function(canvas) {
          const dataURL = canvas.toDataURL('image/png', 1.0);

          if (isIOS) {
            // iOS Safari : ouvrir dans un nouvel onglet → appuyer longuement pour sauvegarder
            const w = window.open('');
            if (w) {
              w.document.write(
                '<!DOCTYPE html><html><head><meta charset="UTF-8">' +
                '<meta name="viewport" content="width=device-width,initial-scale=1">' +
                '<title>Ticket <?= clean($ticketCode) ?></title></head>' +
                '<body style="margin:0;background:#0A0A0A;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;padding:20px">' +
                '<img src="' + dataURL + '" style="max-width:100%;border-radius:16px;box-shadow:0 8px 40px rgba(0,0,0,.6)">' +
                '<p style="color:#7A7570;font-family:sans-serif;font-size:13px;margin-top:16px;text-align:center">' +
                '👆 Appuyez longuement sur l\'image → <strong style="color:#C9913A">Enregistrer</strong></p>' +
                '</body></html>'
              );
            }
          } else {
            // Android / Desktop : téléchargement direct
            const a = document.createElement('a');
            a.download = filename;
            a.href = dataURL;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
          }

          btn.classList.remove('loading');
          btn.innerHTML = '✅ Ticket téléchargé !';
          setTimeout(() => btn.innerHTML = '📥 Télécharger mon ticket', 3000);
        })
        .catch(function(err) {
          console.error('html2canvas:', err);
          btn.classList.remove('loading');
          btn.innerHTML = '📥 Télécharger mon ticket';
          alert('Impossible de générer l\'image. Utilisez "Imprimer" à la place.');
        });
    }
  </script>

</body>

</html>