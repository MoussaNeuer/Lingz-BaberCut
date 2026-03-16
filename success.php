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

$slotStmt = $pdo->prepare("SELECT max_reservations FROM daily_slots WHERE day_date = ?");
$slotStmt->execute([$res['selected_day']]);
$maxSlots = (int)($slotStmt->fetchColumn() ?: 40);

$ticketCode  = $res['ticket_code']  ?? $res['reservation_code'];
$queueNumber = (int)($res['queue_number'] ?? 0);
$isVip       = $res['client_type'] === 'vip';
$typeLabels  = ['child' => 'Enfant', 'adult' => 'Adulte', 'vip' => 'VIP'];

$waMsg = urlencode(
  "Bonjour Lingz Barber Cut !\n" .
    "Ticket : {$ticketCode}\n" .
    "Nom : {$res['full_name']}\n" .
    "Service : {$res['service_name']}\n" .
    "Date : " . formatDay($res['selected_day']) . "\n" .
    "Numero : #{$queueNumber}"
);

$calDate8 = str_replace('-', '', $res['selected_day']);
$calUrl   = "https://calendar.google.com/calendar/render?action=TEMPLATE"
  . "&text=" . urlencode("Lingz Barber Cut — {$res['service_name']}")
  . "&dates={$calDate8}/{$calDate8}"
  . "&details=" . urlencode("Ticket: {$ticketCode} | +221 78 831 14 30")
  . "&location=" . urlencode("Keur Massar, Cite Ainoumady, Dakar");

// Données PHP → JS (JSON safe)
$statusLabels = ['pending' => 'En attente', 'confirmed' => 'Confirmée', 'cancelled' => 'Annulée', 'done' => 'Terminée'];
$jsData = json_encode([
  'ticket'  => $ticketCode,
  'nom'     => $res['full_name'],
  'service' => $res['service_name'],
  'type'    => $isVip ? 'VIP Priority' : ($typeLabels[$res['client_type']] ?? ''),
  'date'    => formatDay($res['selected_day']),
  'prix'    => formatPrice($res['price']),
  'statut'  => $statusLabels[$res['status']] ?? $res['status'],
  'queue'   => $queueNumber,
  'max'     => $maxSlots,
  'isVip'   => $isVip,
  'phone'   => '+221 78 831 14 30',
  'adresse' => 'Keur Massar, Cite Ainoumady, Dakar',
], JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#080808">
  <title>Ticket — Lingz Barber Cut</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&family=Source+Code+Pro:wght@500;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --gold: #C9913A;
      --gold-light: #E8C06A;
      --gold-dark: #8B6020;
      --bg: #080808;
      --bg-card: #101010;
      --bg-raised: #161616;
      --bg-border: #212121;
      --text: #F0EDE8;
      --text-muted: #6A6560;
      --text-secondary: #A8A29C;
      --white: #fff;
      --danger: #C0392B;
      --success: #27AE60;
      --vip: #B8860B;
      --radius: 14px;
      --radius-sm: 8px;
      --radius-lg: 22px;
      --transition: all .28s cubic-bezier(.4, 0, .2, 1);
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

    .site-header {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 200;
      height: 60px;
      padding: 0 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: rgba(8, 8, 8, .95);
      backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--bg-border)
    }

    .logo {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none
    }

    .logo-mark {
      width: 34px;
      height: 34px;
      background: linear-gradient(145deg, var(--gold-dark), var(--gold), var(--gold-light));
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      flex-shrink: 0
    }

    .logo-name {
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .95rem;
      color: var(--text);
      letter-spacing: -.03em
    }

    .logo-name span {
      color: var(--gold)
    }

    .page {
      padding: 76px 16px 48px;
      display: flex;
      flex-direction: column;
      align-items: center
    }

    .success-anim {
      width: 68px;
      height: 68px;
      border-radius: 50%;
      background: rgba(39, 174, 96, .12);
      border: 2px solid var(--success);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.9rem;
      margin-bottom: 14px;
      animation: popIn .5s cubic-bezier(.34, 1.56, .64, 1)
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
      font-weight: 300;
      color: var(--white);
      text-align: center;
      margin-bottom: 4px
    }

    .success-title em {
      font-style: italic;
      color: var(--gold)
    }

    .success-sub {
      font-size: .8rem;
      color: var(--text-muted);
      text-align: center;
      margin-bottom: 26px
    }

    /* TICKET VISUEL — design screenshot plein écran */
    .ticket-wrap {
      width: 100%;
      max-width: 420px;
      margin-bottom: 24px;
      animation: slideUp .5s .1s cubic-bezier(.22, 1, .36, 1) both
    }

    @keyframes slideUp {
      from {
        opacity: 0;
        transform: translateY(22px)
      }

      to {
        opacity: 1;
        transform: none
      }
    }

    .ticket {
      background: #111;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 16px 60px rgba(0, 0, 0, .8), 0 0 0 1px rgba(201, 145, 58, .15);
      width: 100%;
    }

    /* Header sombre doré */
    .ticket-head {
      background: linear-gradient(170deg, #241810 0%, #1a1108 50%, #120d04 100%);
      padding: 28px 24px 22px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .ticket-head::before {
      content: '';
      position: absolute;
      inset: 0;
      background: repeating-linear-gradient(45deg, transparent, transparent 18px, rgba(201, 145, 58, .05) 18px, rgba(201, 145, 58, .05) 36px);
      pointer-events: none;
    }

    .th-eyebrow {
      font-family: var(--font-ui);
      font-size: .6rem;
      font-weight: 700;
      letter-spacing: .22em;
      color: var(--gold-dark);
      text-transform: uppercase;
      display: block;
      margin-bottom: 12px;
      position: relative;
      z-index: 1;
    }

    .th-scissors {
      font-size: 2.8rem;
      display: block;
      margin-bottom: 10px;
      filter: drop-shadow(0 0 8px rgba(201, 145, 58, .3));
      position: relative;
      z-index: 1;
    }

    .th-name {
      font-family: var(--font-display);
      font-size: clamp(1.7rem, 6vw, 2.2rem);
      font-weight: 300;
      color: var(--white);
      position: relative;
      z-index: 1;
      line-height: 1;
    }

    .th-name span {
      color: var(--gold);
      font-style: italic
    }

    /* Bande ticket */
    .ticket-band {
      padding: 14px 24px 16px;
      text-align: center;
      background: linear-gradient(135deg, #7a5018, #C9913A, #E8C06A);
    }

    <?php if ($isVip): ?>.ticket-band {
      background: linear-gradient(135deg, #5a3c08, #C9913A, #FFD700)
    }

    <?php endif; ?>.tb-lbl {
      font-family: var(--font-ui);
      font-size: .58rem;
      font-weight: 700;
      letter-spacing: .22em;
      text-transform: uppercase;
      color: rgba(0, 0, 0, .5);
      display: block;
      margin-bottom: 3px;
    }

    .tb-code {
      font-family: var(--font-mono);
      font-size: clamp(1rem, 4.5vw, 1.4rem);
      font-weight: 700;
      color: #000;
      letter-spacing: .04em;
      word-break: break-all;
    }

    /* Perforation */
    .ticket-perf {
      position: relative;
      height: 22px;
      background: #111;
      display: flex;
      align-items: center;
      overflow: visible
    }

    .ticket-perf::before,
    .ticket-perf::after {
      content: '';
      position: absolute;
      width: 22px;
      height: 22px;
      background: var(--bg);
      border-radius: 50%;
      z-index: 2;
    }

    .ticket-perf::before {
      left: -11px
    }

    .ticket-perf::after {
      right: -11px
    }

    .perf-line {
      flex: 1;
      border-top: 2px dashed #2a2a2a;
      margin: 0 16px
    }

    /* Corps */
    .ticket-body {
      padding: 18px 20px 14px;
      background: #111
    }

    /* Bloc numéro de passage */
    .queue-block {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: #1c1c1c;
      border: 1px solid <?= $isVip ? 'rgba(184,134,11,.5)' : '#2e2e2e' ?>;
      border-radius: 14px;
      padding: 16px 18px;
      margin-bottom: 18px;
    }

    <?php if ($isVip): ?>.queue-block {
      background: rgba(184, 134, 11, .07)
    }

    <?php endif; ?>.ql {
      font-family: var(--font-ui);
      font-size: .6rem;
      font-weight: 700;
      letter-spacing: .14em;
      text-transform: uppercase;
      color: var(--text-muted);
      margin-bottom: 2px;
    }

    .qnum {
      font-family: var(--font-display);
      font-size: clamp(2.4rem, 9vw, 3rem);
      font-weight: 300;
      font-style: italic;
      color: var(--gold);
      line-height: 1;
    }

    .qof {
      font-size: .75rem;
      color: var(--text-muted);
      font-family: var(--font-ui);
      margin-top: 2px
    }

    .qpill {
      background: linear-gradient(135deg, <?= $isVip ? 'var(--vip),#FFD700' : 'var(--gold-dark),var(--gold)' ?>);
      color: #000;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: clamp(.75rem, 3vw, .9rem);
      letter-spacing: .04em;
      padding: 10px 18px;
      border-radius: 24px;
      text-transform: uppercase;
      white-space: nowrap;
      flex-shrink: 0;
    }

    /* Lignes info */
    .info-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 13px 0;
      border-bottom: 1px solid #2a2a2a;
      gap: 10px;
    }

    .info-row:last-child {
      border-bottom: none
    }

    .ik {
      font-family: var(--font-ui);
      font-size: .6rem;
      font-weight: 700;
      letter-spacing: .14em;
      text-transform: uppercase;
      color: var(--text-muted);
      flex-shrink: 0;
    }

    .iv {
      font-family: var(--font-ui);
      font-size: clamp(.88rem, 3.5vw, 1rem);
      font-weight: 700;
      color: var(--text);
      text-align: right;
      word-break: break-word;
      max-width: 65%;
    }

    .iv-gold {
      color: var(--gold)
    }

    .iv-price {
      color: var(--gold-light);
      font-family: var(--font-display);
      font-size: clamp(1rem, 4vw, 1.2rem)
    }

    .status-badge {
      display: inline-flex;
      align-items: center;
      padding: 5px 14px;
      border-radius: 20px;
      font-size: .62rem;
      font-family: var(--font-ui);
      font-weight: 700;
      letter-spacing: .06em;
      text-transform: uppercase;
      white-space: nowrap;
    }

    .status-pending {
      background: rgba(139, 96, 32, .25);
      border: 1px solid var(--gold-dark);
      color: var(--gold)
    }

    .status-confirmed {
      background: rgba(39, 174, 96, .15);
      border: 1px solid #27AE60;
      color: #2ECC71
    }

    /* Footer ticket */
    .ticket-foot {
      padding: 14px 20px 18px;
      border-top: 2px dashed #2a2a2a;
      text-align: center;
      background: #111;
    }

    .tf-code {
      font-family: var(--font-mono);
      font-size: .6rem;
      color: var(--text-muted);
      letter-spacing: .14em;
      display: block;
      margin-bottom: 5px;
    }

    .tf-note {
      font-size: .7rem;
      color: var(--text-muted);
      font-family: var(--font-ui);
      font-weight: 600
    }

    .tf-addr {
      font-size: .58rem;
      color: #333;
      margin-top: 4px;
      font-family: var(--font-ui)
    }

    /* ACTIONS */
    .actions {
      width: 100%;
      max-width: 340px;
      display: flex;
      flex-direction: column;
      gap: 10px;
      animation: slideUp .5s .25s cubic-bezier(.22, 1, .36, 1) both
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 14px 18px;
      border-radius: var(--radius);
      font-family: var(--font-ui);
      font-size: .82rem;
      font-weight: 700;
      letter-spacing: .05em;
      text-transform: uppercase;
      text-decoration: none;
      cursor: pointer;
      border: none;
      min-height: 50px;
      width: 100%;
      transition: var(--transition)
    }

    .btn-download {
      background: linear-gradient(135deg, var(--gold-dark), var(--gold), var(--gold-light));
      color: #000;
      box-shadow: 0 4px 20px rgba(201, 145, 58, .35)
    }

    .btn-download:disabled {
      opacity: .6;
      cursor: wait
    }

    .btn-wa {
      background: linear-gradient(135deg, #1A8C3E, #25D366);
      color: #fff
    }

    .btn-cal {
      background: var(--bg-raised);
      border: 1px solid var(--bg-border);
      color: var(--text)
    }

    .btn-cal:hover {
      border-color: var(--gold);
      color: var(--gold)
    }

    .btn-outline {
      background: transparent;
      color: var(--text-secondary);
      border: 1px solid var(--bg-border)
    }

    .btn-outline:hover {
      border-color: var(--gold);
      color: var(--gold)
    }

    .btn-cancel {
      background: transparent;
      color: var(--danger);
      border: 1px solid rgba(192, 57, 43, .3);
      font-size: .76rem
    }

    .footer-note {
      font-size: .7rem;
      color: var(--text-muted);
      text-align: center;
      margin-top: 18px;
      max-width: 300px;
      line-height: 1.6;
      animation: slideUp .5s .4s cubic-bezier(.22, 1, .36, 1) both
    }

    .spinner {
      width: 18px;
      height: 18px;
      border: 2.5px solid rgba(0, 0, 0, .25);
      border-top-color: #000;
      border-radius: 50%;
      animation: spin .7s linear infinite;
      display: inline-block;
      vertical-align: middle
    }

    @keyframes spin {
      to {
        transform: rotate(360deg)
      }
    }

    /* MODAL IMAGE (iOS / mobile) */
    .img-modal {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .94);
      z-index: 9999;
      flex-direction: column;
      align-items: center;
      justify-content: flex-start;
      padding: 20px;
      overflow-y: auto;
      gap: 16px
    }

    .img-modal.open {
      display: flex
    }

    .img-modal img {
      max-width: 100%;
      width: 320px;
      border-radius: 14px;
      box-shadow: 0 12px 48px rgba(0, 0, 0, .8);
      margin-top: 10px
    }

    .img-modal-tip {
      background: #161616;
      border: 1px solid var(--gold);
      border-radius: 12px;
      padding: 14px 18px;
      text-align: center;
      max-width: 320px;
      width: 100%
    }

    .img-modal-tip h3 {
      color: var(--gold);
      font-family: var(--font-ui);
      font-size: .9rem;
      font-weight: 700;
      margin-bottom: 8px
    }

    .img-modal-tip p {
      color: var(--text-secondary);
      font-size: .82rem;
      line-height: 1.5
    }

    .img-modal-tip strong {
      color: var(--gold-light)
    }

    .img-modal-close {
      background: var(--bg-raised);
      border: 1px solid var(--bg-border);
      color: var(--text-secondary);
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .8rem;
      padding: 12px 28px;
      border-radius: 10px;
      cursor: pointer;
      margin-bottom: 20px
    }

    /* WA FLOAT */
    .wa-float {
      position: fixed;
      bottom: 24px;
      right: 20px;
      z-index: 500
    }

    .wa-float-btn {
      width: 52px;
      height: 52px;
      background: linear-gradient(135deg, #1A8C3E, #25D366);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      box-shadow: 0 4px 18px rgba(37, 211, 102, .4);
      transition: var(--transition)
    }

    .wa-float-btn:hover {
      transform: scale(1.1)
    }

    .wa-svg {
      width: 26px;
      height: 26px;
      fill: white
    }

    @media print {

      .site-header,
      .actions,
      .footer-note,
      .wa-float,
      .img-modal {
        display: none !important
      }

      body {
        background: #fff
      }

      .ticket {
        box-shadow: none;
        border: 1px solid var(--gold)
      }

      .ticket-head {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact
      }
    }
  </style>
</head>

<body>

  <header class="site-header">
    <a href="index.php" class="logo">
      <div class="logo-mark">✂️</div>
      <div class="logo-name">Lingz <span>Barber Cut</span></div>
    </a>
    <a href="tel:+221788311430" style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;color:var(--text-muted);text-decoration:none">+221 78 831 14 30</a>
  </header>

  <!-- MODAL IMAGE (iOS + Android) -->
  <div class="img-modal" id="img-modal">
    <img id="modal-img" src="" alt="Ticket Lingz Barber Cut">
    <div class="img-modal-tip">
      <h3 id="modal-title">📲 Enregistrer dans votre galerie</h3>
      <p id="modal-text">Appuyez <strong>longuement</strong> sur l'image ci-dessus, puis choisissez <strong>« Enregistrer l'image »</strong></p>
    </div>
    <button class="img-modal-close" onclick="closeModal()">✕ Fermer</button>
  </div>

  <div class="page">

    <div class="success-anim">✅</div>
    <h1 class="success-title">Réservation<br><em>confirmée !</em></h1>
    <p class="success-sub">Votre ticket numérique · Lingz Barber Cut</p>

    <!-- TICKET VISUEL -->
    <div class="ticket-wrap">
      <div class="ticket">

        <div class="ticket-head">
          <span class="th-eyebrow">✦ Korité 2026 ✦</span>
          <span class="th-scissors">✂️</span>
          <div class="th-name">Lingz <span>BarberCut</span></div>
        </div>

        <div class="ticket-band">
          <span class="tb-lbl">Ticket</span>
          <div class="tb-code"><?= clean($ticketCode) ?></div>
        </div>

        <div class="ticket-perf">
          <div class="perf-line"></div>
        </div>

        <div class="ticket-body">

          <div class="queue-block">
            <div>
              <div class="ql">Numéro de passage</div>
              <div class="qnum"><?= $queueNumber ?: '1' ?></div>
              <div class="qof">sur <?= $maxSlots ?> places</div>
            </div>
            <div class="qpill"><?= $queueNumber ?: '1' ?> / <?= $maxSlots ?></div>
          </div>

          <div class="info-row">
            <span class="ik">Nom</span>
            <span class="iv"><?= clean($res['full_name']) ?></span>
          </div>
          <div class="info-row">
            <span class="ik">Service</span>
            <span class="iv"><?= clean($res['service_name']) ?></span>
          </div>
          <div class="info-row">
            <span class="ik">Type</span>
            <span class="iv" <?= $isVip ? 'style="color:var(--vip)"' : '' ?>>
              <?= $isVip ? '👑 VIP Priority' : ($typeLabels[$res['client_type']] ?? '') ?>
            </span>
          </div>
          <div class="info-row">
            <span class="ik">Jour</span>
            <span class="iv iv-gold"><?= formatDay($res['selected_day']) ?></span>
          </div>
          <div class="info-row">
            <span class="ik">Prix</span>
            <span class="iv iv-price"><?= formatPrice($res['price']) ?></span>
          </div>
          <div class="info-row">
            <span class="ik">Statut</span>
            <span class="status-badge status-<?= $res['status'] ?>">
              <?= $res['status'] === 'confirmed' ? '✓ Confirmée' : 'En attente' ?>
            </span>
          </div>

        </div>

        <div class="ticket-foot">
          <svg width="100%" height="40" viewBox="0 0 280 40" preserveAspectRatio="xMidYMid meet" xmlns="http://www.w3.org/2000/svg" style="display:block;margin:0 auto 8px">
            <?php
            srand(crc32($ticketCode));
            $bx = 0;
            while ($bx < 280) {
              $bw = rand(1, 5);
              $bg = rand(1, 4);
              echo "<rect x='{$bx}' y='4' width='{$bw}' height='32' fill='#F0EDE8' rx='0.5'/>";
              $bx += $bw + $bg;
            }
            ?>
          </svg>
          <span class="tf-code"><?= clean($ticketCode) ?></span>
          <div class="tf-note">Présentez ce ticket au salon ✂️</div>
          <div class="tf-addr">Keur Massar · Cité Ainoumady, Dakar · +221 78 831 14 30</div>
        </div>

      </div>
    </div>

    <!-- ACTIONS -->
    <div class="actions">
      <button class="btn btn-download" id="btn-download" onclick="downloadTicket()">
        📥 Enregistrer mon ticket
      </button>
      <a href="https://wa.me/221788311430?text=<?= $waMsg ?>" target="_blank" class="btn btn-wa">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
          <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
        </svg>
        Partager sur WhatsApp
      </a>
      <a href="<?= $calUrl ?>" target="_blank" rel="noopener" class="btn btn-cal">📅 Ajouter au calendrier</a>
      <button onclick="window.print()" class="btn btn-outline">🖨️ Imprimer</button>
      <?php if (!empty($token) && $token === $res['cancel_token']): ?>
        <a href="cancel.php?code=<?= clean($res['reservation_code']) ?>&token=<?= htmlspecialchars($token) ?>" class="btn btn-cancel">✕ Annuler cette réservation</a>
      <?php endif; ?>
      <a href="index.php" class="btn btn-outline">← Retour à l'accueil</a>
    </div>

    <p class="footer-note">
      Référence : <strong style="color:var(--gold);font-family:var(--font-mono)"><?= clean($res['reservation_code']) ?></strong><br>
      📍 Lingz Barber Cut · Keur Massar, Cité Ainoumady, Dakar
    </p>

  </div>

  <div class="wa-float">
    <a href="https://wa.me/221788311430" target="_blank" rel="noopener" class="wa-float-btn" aria-label="WhatsApp">
      <svg class="wa-svg" viewBox="0 0 24 24">
        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
      </svg>
    </a>
  </div>

  <script>
    'use strict';

    // Données ticket injectées depuis PHP — pas de fetch, pas de réseau
    const T = <?= $jsData ?>;

    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    const isAndroid = /Android/.test(navigator.userAgent);

    // ─────────────────────────────────────────────────────────────
    // FONCTION PRINCIPALE
    // ─────────────────────────────────────────────────────────────
    async function downloadTicket() {
      const btn = document.getElementById('btn-download');
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner"></span>&nbsp;Génération...';

      try {
        // Dessiner le ticket sur un canvas hors-écran
        const canvas = buildCanvas();

        // Convertir en blob PNG
        const blob = await canvasToBlob(canvas);
        const url = URL.createObjectURL(blob);

        if (isIOS) {
          // iOS : impossible de forcer l'enregistrement en galerie depuis Safari
          // → On affiche la modal avec l'image + instruction pression longue
          showModal(url);

        } else {
          // Android et Desktop → téléchargement direct → galerie automatiquement
          triggerDownload(url, 'ticket-' + T.ticket + '.png');
          btn.innerHTML = '✅ Ticket enregistré !';
          setTimeout(() => {
            btn.innerHTML = '📥 Enregistrer mon ticket';
            btn.disabled = false;
          }, 3000);
        }

        // On ne révoque pas l'URL immédiatement car la modal en a besoin
        setTimeout(() => URL.revokeObjectURL(url), 60000);

      } catch (err) {
        console.error('downloadTicket error:', err);
        btn.innerHTML = '📥 Enregistrer mon ticket';
        btn.disabled = false;
        alert('Erreur lors de la génération du ticket.\nUtilisez "Imprimer" ou faites une capture d\'écran.');
      }
    }

    // ─────────────────────────────────────────────────────────────
    // DESSIN CANVAS — ticket complet, 700×1060 @2x
    // ─────────────────────────────────────────────────────────────
    function buildCanvas() {
      // ── Dimensions : format mobile portrait plein écran ──────
      // Ratio proche du screenshot (393×852 = iPhone 15)
      // On génère en 1080×1920 (Full HD portrait) pour qualité max
      const W = 1080;
      const H = 1920;
      const c = document.createElement('canvas');
      c.width = W;
      c.height = H;
      const ctx = c.getContext('2d');

      // ── Polices système ───────────────────────────────────────
      const fSerif = '"Georgia", "Times New Roman", serif';
      const fSans = '"Helvetica Neue", "Arial", sans-serif';
      const fMono = '"Courier New", monospace';

      // ── Palette ───────────────────────────────────────────────
      const GOLD = '#C9913A';
      const GOLD_LIGHT = '#E8C06A';
      const GOLD_DARK = '#8B6020';
      const GOLD_MID = '#D4A055';
      const BG_DARK = '#1a1106'; // fond header sombre doré
      const BG_MAIN = '#111111'; // fond principal ticket
      const RAISED = '#1c1c1c'; // fond bloc surélevé
      const BORDER = '#2e2e2e';
      const TEXT_MAIN = '#F0EDE8';
      const TEXT_MUTED = '#7A7570';
      const VIP_COLOR = '#B8860B';
      const BLACK = '#000000';
      const WHITE = '#ffffff';

      // ── Padding global ────────────────────────────────────────
      const PAD = 54; // marge gauche/droite
      const IW = W - PAD * 2; // largeur intérieure
      let Y = 0;

      // ═══════════════════════════════════════════════════════════
      // FOND GÉNÉRAL — plein écran sombre comme le screenshot
      // ═══════════════════════════════════════════════════════════
      ctx.fillStyle = '#0d0d0d';
      ctx.fillRect(0, 0, W, H);

      // Léger vignettage sur les bords
      const vignette = ctx.createRadialGradient(W / 2, H / 2, H * 0.3, W / 2, H / 2, H * 0.75);
      vignette.addColorStop(0, 'rgba(0,0,0,0)');
      vignette.addColorStop(1, 'rgba(0,0,0,0.35)');
      ctx.fillStyle = vignette;
      ctx.fillRect(0, 0, W, H);

      // ═══════════════════════════════════════════════════════════
      // SECTION 1 — HEADER : fond doré sombre + nom salon
      // ═══════════════════════════════════════════════════════════
      const HEAD_H = 380;
      Y = 0;

      // Fond dégradé header
      const gHead = ctx.createLinearGradient(0, 0, 0, HEAD_H);
      gHead.addColorStop(0, '#241810');
      gHead.addColorStop(0.5, '#1e1308');
      gHead.addColorStop(1, '#120d04');
      ctx.fillStyle = gHead;
      ctx.fillRect(0, 0, W, HEAD_H);

      // Lignes diagonales décoratives (subtiles)
      ctx.save();
      ctx.rect(0, 0, W, HEAD_H);
      ctx.clip();
      ctx.strokeStyle = 'rgba(201,145,58,0.06)';
      ctx.lineWidth = 1.5;
      for (let x = -HEAD_H; x < W + HEAD_H; x += 40) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x + HEAD_H, HEAD_H);
        ctx.stroke();
      }
      ctx.restore();

      // Ligne dorée "✦ KORITÉ 2026 ✦" (comme le screenshot)
      ctx.textAlign = 'center';
      ctx.fillStyle = GOLD_DARK;
      ctx.font = `600 28px ${fSans}`;
      ctx.letterSpacing = '4px';
      ctx.fillText('✦  KORITÉ 2026  ✦', W / 2, 88);
      ctx.letterSpacing = '0px';

      // Icône ciseau (grand, comme le screenshot)
      ctx.font = `130px ${fSans}`;
      ctx.fillText('✂️', W / 2, 240);

      // Nom "Lingz BarberCut" — même style que le screenshot
      ctx.font = `300 86px ${fSerif}`;
      ctx.fillStyle = WHITE;
      // Mesurer "Lingz" pour centrer correctement
      const wLingz = ctx.measureText('Lingz ').width;
      ctx.textAlign = 'right';
      ctx.fillText('Lingz ', W / 2, 330);
      ctx.font = `italic 86px ${fSerif}`;
      ctx.fillStyle = GOLD;
      ctx.textAlign = 'left';
      ctx.fillText('BarberCut', W / 2, 330);
      ctx.textAlign = 'center';
      ctx.letterSpacing = '0px';

      // Ligne de séparation dorée sous le header
      Y = HEAD_H;
      const gLine = ctx.createLinearGradient(0, 0, W, 0);
      gLine.addColorStop(0, 'transparent');
      gLine.addColorStop(0.1, GOLD_DARK);
      gLine.addColorStop(0.5, GOLD);
      gLine.addColorStop(0.9, GOLD_DARK);
      gLine.addColorStop(1, 'transparent');
      ctx.fillStyle = gLine;
      ctx.fillRect(0, Y, W, 3);

      // ═══════════════════════════════════════════════════════════
      // SECTION 2 — BANDE TICKET (fond doré large)
      // Exactement comme le screenshot : pleine largeur, fond or
      // ═══════════════════════════════════════════════════════════
      Y = HEAD_H + 3;
      const BAND_H = 150;

      const gBand = ctx.createLinearGradient(0, Y, W, Y + BAND_H);
      if (T.isVip) {
        gBand.addColorStop(0, '#5a3c08');
        gBand.addColorStop(0.3, '#9a7020');
        gBand.addColorStop(0.6, '#C9913A');
        gBand.addColorStop(1, '#FFD700');
      } else {
        gBand.addColorStop(0, '#7a5018');
        gBand.addColorStop(0.3, '#A87030');
        gBand.addColorStop(0.6, '#C9913A');
        gBand.addColorStop(1, '#E8C06A');
      }
      ctx.fillStyle = gBand;
      ctx.fillRect(0, Y, W, BAND_H);

      // Label "TICKET"
      ctx.textAlign = 'center';
      ctx.fillStyle = 'rgba(0,0,0,0.5)';
      ctx.font = `700 26px ${fSans}`;
      ctx.letterSpacing = '8px';
      ctx.fillText('TICKET', W / 2, Y + 44);
      ctx.letterSpacing = '0px';

      // Code ticket en grand (gras, monospace, comme le screenshot)
      ctx.fillStyle = BLACK;
      ctx.font = `800 52px ${fMono}`;
      ctx.fillText(T.ticket, W / 2, Y + 118);

      Y += BAND_H;

      // ═══════════════════════════════════════════════════════════
      // SECTION 3 — PERFORATION
      // ═══════════════════════════════════════════════════════════
      const PERF_H = 50;
      ctx.fillStyle = '#0d0d0d';
      ctx.fillRect(0, Y, W, PERF_H);

      // Cercles aux bords
      ctx.fillStyle = '#0d0d0d';
      circle(ctx, 0, Y + PERF_H / 2, 30);
      ctx.fill();
      circle(ctx, W, Y + PERF_H / 2, 30);
      ctx.fill();

      // Tirets
      ctx.setLineDash([14, 10]);
      ctx.strokeStyle = BORDER;
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.moveTo(38, Y + PERF_H / 2);
      ctx.lineTo(W - 38, Y + PERF_H / 2);
      ctx.stroke();
      ctx.setLineDash([]);

      Y += PERF_H;

      // ═══════════════════════════════════════════════════════════
      // SECTION 4 — CORPS TICKET (fond sombre)
      // ═══════════════════════════════════════════════════════════
      // Fond continu sombre pour tout le reste
      ctx.fillStyle = BG_MAIN;
      ctx.fillRect(0, Y, W, H - Y);

      Y += 50; // padding top corps

      // ── BLOC NUMÉRO DE PASSAGE ────────────────────────────────
      const BLK_X = PAD;
      const BLK_W = IW;
      const BLK_H = 180;

      // Fond surélevé avec bordure
      roundRect(ctx, BLK_X, Y, BLK_W, BLK_H, 20);
      ctx.fillStyle = RAISED;
      ctx.fill();
      ctx.strokeStyle = T.isVip ? VIP_COLOR : BORDER;
      ctx.lineWidth = 1.5;
      ctx.stroke();

      // Label
      ctx.textAlign = 'left';
      ctx.fillStyle = TEXT_MUTED;
      ctx.font = `600 22px ${fSans}`;
      ctx.letterSpacing = '3px';
      ctx.fillText('NUMÉRO DE PASSAGE', BLK_X + 36, Y + 48);
      ctx.letterSpacing = '0px';

      // Numéro en grand (style italique serif comme le screenshot)
      ctx.fillStyle = GOLD;
      ctx.font = `300 italic 100px ${fSerif}`;
      ctx.fillText(String(T.queue || '1'), BLK_X + 36, Y + 150);

      // "sur X places"
      ctx.fillStyle = TEXT_MUTED;
      ctx.font = `400 24px ${fSans}`;
      ctx.fillText('sur ' + T.max + ' places', BLK_X + 36, Y + 170);

      // Pilule droite
      const PW = 180,
        PH = 64;
      const PX = BLK_X + BLK_W - PW - 30;
      const PY = Y + BLK_H / 2 - PH / 2;
      const gPill = ctx.createLinearGradient(PX, PY, PX + PW, PY + PH);
      if (T.isVip) {
        gPill.addColorStop(0, VIP_COLOR);
        gPill.addColorStop(1, '#FFD700');
      } else {
        gPill.addColorStop(0, GOLD_DARK);
        gPill.addColorStop(1, GOLD_MID);
      }
      roundRect(ctx, PX, PY, PW, PH, 32);
      ctx.fillStyle = gPill;
      ctx.fill();
      ctx.textAlign = 'center';
      ctx.fillStyle = BLACK;
      ctx.font = `800 28px ${fSans}`;
      ctx.fillText(T.queue + ' / ' + T.max, PX + PW / 2, PY + PH / 2 + 10);

      Y += BLK_H + 50;

      // ── LIGNES INFO ───────────────────────────────────────────
      // Chaque ligne : label à gauche (gris), valeur à droite (blanc/doré)
      // Séparateur fin entre chaque ligne — exactement comme le screenshot
      const ROW_H = 90; // hauteur généreuse pour mobile
      const rows = [{
          key: 'NOM',
          val: T.nom,
          color: TEXT_MAIN,
          size: 38
        },
        {
          key: 'SERVICE',
          val: T.service,
          color: TEXT_MAIN,
          size: 38
        },
        {
          key: 'TYPE',
          val: T.type,
          color: TEXT_MAIN,
          size: 38
        },
        {
          key: 'JOUR',
          val: T.date,
          color: GOLD,
          size: 38
        },
        {
          key: 'PRIX',
          val: T.prix,
          color: GOLD_LIGHT,
          size: 40
        },
        {
          key: 'STATUT',
          val: T.statut,
          color: null,
          size: 32,
          pill: true
        },
      ];

      rows.forEach((row, i) => {
        // Séparateur (sauf premier)
        if (i > 0) {
          ctx.strokeStyle = BORDER;
          ctx.lineWidth = 1;
          ctx.beginPath();
          ctx.moveTo(BLK_X, Y);
          ctx.lineTo(BLK_X + BLK_W, Y);
          ctx.stroke();
        }

        const midY = Y + ROW_H / 2;

        // Clé (label)
        ctx.textAlign = 'left';
        ctx.fillStyle = TEXT_MUTED;
        ctx.font = `600 22px ${fSans}`;
        ctx.letterSpacing = '2.5px';
        ctx.fillText(row.key, BLK_X, midY + 8);
        ctx.letterSpacing = '0px';

        // Valeur — pill pour STATUT, texte sinon
        if (row.pill) {
          // Pilule statut (comme le screenshot "EN ATTENTE")
          const pTxt = T.statut.toUpperCase();
          const pW2 = 240,
            pH2 = 54;
          const pX2 = BLK_X + BLK_W - pW2;
          const pY2 = midY - pH2 / 2 + 4;
          roundRect(ctx, pX2, pY2, pW2, pH2, 27);
          ctx.fillStyle = T.isVip ?
            'rgba(184,134,11,0.25)' :
            T.statut === 'confirmed' ?
            'rgba(39,174,96,0.2)' :
            'rgba(139,96,32,0.3)';
          ctx.fill();
          ctx.strokeStyle = T.isVip ? VIP_COLOR : T.statut === 'confirmed' ? '#27AE60' : GOLD_DARK;
          ctx.lineWidth = 1.5;
          ctx.stroke();
          ctx.textAlign = 'center';
          ctx.fillStyle = T.isVip ? '#FFD700' : T.statut === 'confirmed' ? '#2ECC71' : GOLD;
          ctx.font = `700 22px ${fSans}`;
          ctx.letterSpacing = '2px';
          ctx.fillText(pTxt, pX2 + pW2 / 2, pY2 + pH2 / 2 + 8);
          ctx.letterSpacing = '0px';
        } else {
          ctx.textAlign = 'right';
          ctx.fillStyle = row.color;
          ctx.font = `700 ${row.size}px ${fSans}`;
          // Limiter la longueur du texte si trop long
          let val = row.val;
          while (ctx.measureText(val).width > BLK_W * 0.62 && val.length > 4) {
            val = val.slice(0, -1);
          }
          if (val !== row.val) val += '…';
          ctx.fillText(val, BLK_X + BLK_W, midY + row.size * 0.35);
        }

        Y += ROW_H;
      });

      Y += 40; // espace avant barcode

      // ═══════════════════════════════════════════════════════════
      // SECTION 5 — CODE BARRE
      // ═══════════════════════════════════════════════════════════
      // Séparateur
      ctx.strokeStyle = BORDER;
      ctx.lineWidth = 1;
      ctx.setLineDash([6, 5]);
      ctx.beginPath();
      ctx.moveTo(BLK_X, Y);
      ctx.lineTo(BLK_X + BLK_W, Y);
      ctx.stroke();
      ctx.setLineDash([]);
      Y += 40;

      // Barcode déterministe
      const BC_H = 80;
      const BC_X = BLK_X + 40;
      const BC_W = BLK_W - 80;
      let seed = hashCode(T.ticket);
      let bx2 = BC_X;
      while (bx2 < BC_X + BC_W) {
        const bw = pseudoRand(seed, 3, 9);
        seed++;
        const bg = pseudoRand(seed, 3, 7);
        seed++;
        ctx.fillStyle = TEXT_MAIN;
        ctx.fillRect(bx2, Y, bw, BC_H);
        bx2 += bw + bg;
      }
      Y += BC_H + 24;

      // Code sous le barcode
      ctx.textAlign = 'center';
      ctx.fillStyle = TEXT_MUTED;
      ctx.font = `500 22px ${fMono}`;
      ctx.letterSpacing = '3px';
      ctx.fillText(T.ticket, W / 2, Y);
      ctx.letterSpacing = '0px';
      Y += 38;

      // Note "Présentez ce ticket au salon ✂️"
      ctx.font = `400 26px ${fSans}`;
      ctx.fillStyle = TEXT_MUTED;
      ctx.fillText('Présentez ce ticket au salon ✂️', W / 2, Y);
      Y += 36;

      // Adresse
      ctx.font = `400 22px ${fSans}`;
      ctx.fillStyle = '#3a3a3a';
      ctx.fillText(T.adresse + '  ·  ' + T.phone, W / 2, Y);

      // ═══════════════════════════════════════════════════════════
      // BARRE DORÉE EN BAS
      // ═══════════════════════════════════════════════════════════
      const gBot = ctx.createLinearGradient(0, 0, W, 0);
      gBot.addColorStop(0, 'transparent');
      gBot.addColorStop(0.1, GOLD_DARK);
      gBot.addColorStop(0.5, GOLD);
      gBot.addColorStop(0.9, GOLD_DARK);
      gBot.addColorStop(1, 'transparent');
      ctx.fillStyle = gBot;
      ctx.fillRect(0, H - 6, W, 6);

      return c;
    }

    // ─────────────────────────────────────────────────────────────
    // HELPERS CANVAS
    // ─────────────────────────────────────────────────────────────
    function roundRect(ctx, x, y, w, h, r) {
      const rad = typeof r === 'number' ? [r, r, r, r] : r;
      ctx.beginPath();
      ctx.moveTo(x + rad[0], y);
      ctx.arcTo(x + w, y, x + w, y + h, rad[1]);
      ctx.arcTo(x + w, y + h, x, y + h, rad[2]);
      ctx.arcTo(x, y + h, x, y, rad[3]);
      ctx.arcTo(x, y, x + w, y, rad[0]);
      ctx.closePath();
    }

    function circle(ctx, cx, cy, r) {
      ctx.beginPath();
      ctx.arc(cx, cy, r, 0, Math.PI * 2);
      ctx.closePath();
    }

    function canvasToBlob(canvas) {
      return new Promise((resolve, reject) => {
        canvas.toBlob(blob => {
          if (blob) resolve(blob);
          else reject(new Error('toBlob returned null'));
        }, 'image/png', 1.0);
      });
    }

    function triggerDownload(url, filename) {
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      a.style.display = 'none';
      document.body.appendChild(a);
      a.click();
      setTimeout(() => document.body.removeChild(a), 1000);
    }

    function hashCode(str) {
      let h = 0;
      for (let i = 0; i < str.length; i++) h = (Math.imul(31, h) + str.charCodeAt(i)) | 0;
      return Math.abs(h);
    }

    function pseudoRand(seed, min, max) {
      const x = Math.sin(seed + 1) * 10000;
      return min + Math.floor((x - Math.floor(x)) * (max - min + 1));
    }

    // ─────────────────────────────────────────────────────────────
    // MODAL IMAGE (iOS + Android au besoin)
    // ─────────────────────────────────────────────────────────────
    function showModal(url) {
      const modal = document.getElementById('img-modal');
      const img = document.getElementById('modal-img');
      img.src = url;

      if (isIOS) {
        document.getElementById('modal-title').textContent = '📲 Enregistrer dans Photos';
        document.getElementById('modal-text').innerHTML =
          'Appuyez <strong>longuement</strong> sur l\'image ci-dessus, puis choisissez <strong>« Enregistrer l\'image »</strong>';
      } else {
        document.getElementById('modal-title').textContent = '📲 Votre ticket';
        document.getElementById('modal-text').innerHTML =
          'Appuyez <strong>longuement</strong> sur l\'image puis <strong>« Enregistrer »</strong>';
      }

      modal.classList.add('open');
      document.body.style.overflow = 'hidden';

      const btn = document.getElementById('btn-download');
      btn.innerHTML = '📥 Enregistrer mon ticket';
      btn.disabled = false;
    }

    function closeModal() {
      document.getElementById('img-modal').classList.remove('open');
      document.body.style.overflow = '';
    }
  </script>
</body>

</html>