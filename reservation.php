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
  <meta name="theme-color" content="#080808">
  <title>Réservation — Lingz Barber Cut</title>
  <link rel="manifest" href="pwa/manifest.json">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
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
      --warning: #E6920A;
      --vip: #B8860B;
      --radius: 14px;
      --radius-sm: 8px;
      --radius-lg: 22px;
      --transition: all .28s cubic-bezier(.4, 0, .2, 1);
      --font-display: 'Cormorant Garamond', serif;
      --font-ui: 'Syne', sans-serif;
      --font-body: 'DM Sans', sans-serif
    }

    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0
    }

    html {
      font-size: 16px;
      scroll-behavior: smooth;
      -webkit-text-size-adjust: 100%
    }

    body {
      font-family: var(--font-body);
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      line-height: 1.6
    }

    /* HEADER */
    .site-header {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 200;
      height: 64px;
      padding: 0 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: rgba(8, 8, 8, .94);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--bg-border)
    }

    .logo {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none
    }

    .logo-mark {
      width: 36px;
      height: 36px;
      background: linear-gradient(145deg, var(--gold-dark), var(--gold), var(--gold-light));
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 17px;
      box-shadow: 0 2px 10px rgba(201, 145, 58, .3);
      flex-shrink: 0
    }

    .logo-name {
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: 1rem;
      color: var(--text);
      letter-spacing: -.03em;
      line-height: 1.1
    }

    .logo-name span {
      color: var(--gold)
    }

    .logo-sub {
      font-family: var(--font-ui);
      font-size: .56rem;
      font-weight: 600;
      letter-spacing: .18em;
      color: var(--text-muted);
      text-transform: uppercase
    }

    .header-back {
      font-family: var(--font-ui);
      font-size: .72rem;
      font-weight: 700;
      color: var(--text-muted);
      text-decoration: none;
      letter-spacing: .04em;
      transition: var(--transition)
    }

    .header-back:hover {
      color: var(--gold)
    }

    /* PROGRESS BAR */
    .progress-section {
      padding: 80px 20px 0
    }

    .progress-track {
      display: flex;
      gap: 4px;
      margin-bottom: 10px
    }

    .progress-step {
      flex: 1;
      height: 3px;
      background: var(--bg-raised);
      border-radius: 2px;
      transition: background .4s ease
    }

    .progress-step.active {
      background: var(--gold)
    }

    .progress-step.done {
      background: var(--gold-dark)
    }

    .progress-label {
      font-size: .65rem;
      font-family: var(--font-ui);
      font-weight: 700;
      letter-spacing: .1em;
      color: var(--text-muted);
      text-transform: uppercase;
      margin-bottom: 4px
    }

    .step-info {
      display: flex;
      align-items: center;
      justify-content: space-between
    }

    .step-indicators {
      display: flex;
      gap: 6px
    }

    .step-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: var(--bg-border);
      transition: var(--transition)
    }

    .step-dot.active {
      background: var(--gold);
      transform: scale(1.3)
    }

    .step-dot.done {
      background: var(--gold-dark)
    }

    /* STEP PANELS */
    .step-panel {
      display: none
    }

    .step-panel.active {
      display: block;
      animation: fadeUp .32s cubic-bezier(.22, 1, .36, 1)
    }

    @keyframes fadeUp {
      from {
        opacity: 0;
        transform: translateY(18px)
      }

      to {
        opacity: 1;
        transform: none
      }
    }

    /* SECTION */
    .section {
      padding: 22px 20px 32px
    }

    h2 {
      font-family: var(--font-display);
      font-size: 2rem;
      font-weight: 300;
      line-height: 1.1;
      color: var(--white);
      margin-bottom: 6px
    }

    h2 em {
      font-style: italic;
      color: var(--gold)
    }

    .subtitle {
      font-size: .82rem;
      color: var(--text-muted);
      margin-bottom: 22px
    }

    /* BACK BTN */
    .btn-back {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: transparent;
      border: 1px solid var(--bg-border);
      color: var(--text-muted);
      padding: 8px 14px;
      font-size: .76rem;
      font-family: var(--font-ui);
      font-weight: 700;
      letter-spacing: .05em;
      text-transform: uppercase;
      border-radius: var(--radius-sm);
      cursor: pointer;
      margin-bottom: 18px;
      transition: var(--transition)
    }

    .btn-back:hover {
      color: var(--text);
      border-color: var(--text-secondary)
    }

    /* TYPE CARDS */
    .type-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      margin-bottom: 16px
    }

    .type-card {
      border: 2px solid var(--bg-border);
      border-radius: var(--radius);
      padding: 22px 16px;
      text-align: center;
      cursor: pointer;
      transition: var(--transition);
      background: var(--bg-card);
      position: relative;
      overflow: hidden;
      user-select: none
    }

    .type-card::before {
      content: '';
      position: absolute;
      inset: 0;
      background: rgba(201, 145, 58, .06);
      opacity: 0;
      transition: opacity .25s
    }

    .type-card:hover {
      border-color: rgba(201, 145, 58, .5);
      transform: translateY(-2px)
    }

    .type-card:hover::before {
      opacity: 1
    }

    .type-card.selected {
      border-color: var(--gold);
      background: rgba(201, 145, 58, .07)
    }

    .type-card.selected::after {
      content: '✓';
      position: absolute;
      top: 9px;
      right: 12px;
      font-size: .7rem;
      color: var(--gold);
      font-family: var(--font-ui);
      font-weight: 700
    }

    .tc-icon {
      font-size: 2.1rem;
      display: block;
      margin-bottom: 10px
    }

    .tc-name {
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .9rem;
      color: var(--text);
      display: block
    }

    .tc-desc {
      font-size: .72rem;
      color: var(--text-muted);
      margin-top: 5px;
      line-height: 1.4
    }

    .type-card-vip {
      grid-column: 1/-1;
      background: linear-gradient(135deg, rgba(184, 134, 11, .09), rgba(255, 215, 0, .04));
      border-color: rgba(184, 134, 11, .35);
      display: flex;
      align-items: center;
      gap: 16px;
      text-align: left;
      padding: 20px
    }

    .type-card-vip:hover {
      border-color: var(--vip)
    }

    .vip-chip {
      background: linear-gradient(135deg, var(--vip), #FFD700);
      color: #000;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .58rem;
      letter-spacing: .15em;
      padding: 4px 10px;
      border-radius: 20px;
      text-transform: uppercase;
      white-space: nowrap;
      flex-shrink: 0
    }

    /* SERVICE LIST */
    .service-list {
      display: flex;
      flex-direction: column;
      gap: 10px
    }

    .service-item {
      border: 2px solid var(--bg-border);
      border-radius: var(--radius);
      padding: 16px 18px;
      cursor: pointer;
      transition: var(--transition);
      background: var(--bg-card);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px
    }

    .service-item:hover {
      border-color: rgba(201, 145, 58, .5);
      transform: translateX(4px)
    }

    .service-item.selected {
      border-color: var(--gold);
      background: rgba(201, 145, 58, .06)
    }

    .service-item-name {
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .9rem;
      color: var(--text)
    }

    .service-item-desc {
      font-size: .74rem;
      color: var(--text-muted);
      margin-top: 2px
    }

    .service-item-price {
      font-family: var(--font-display);
      font-size: 1.3rem;
      font-weight: 600;
      color: var(--gold);
      white-space: nowrap;
      flex-shrink: 0
    }

    /* DAY CARDS */
    .day-cards {
      display: flex;
      flex-direction: column;
      gap: 10px
    }

    .day-card {
      border: 2px solid var(--bg-border);
      border-radius: var(--radius);
      padding: 16px 18px;
      cursor: pointer;
      transition: var(--transition);
      background: var(--bg-card);
      display: flex;
      align-items: center;
      justify-content: space-between
    }

    .day-card:hover:not(.full):not(.closed) {
      border-color: rgba(201, 145, 58, .5);
      transform: translateX(4px)
    }

    .day-card.selected {
      border-color: var(--gold);
      background: rgba(201, 145, 58, .06)
    }

    .day-card.full,
    .day-card.closed {
      opacity: .35;
      cursor: not-allowed;
      pointer-events: none
    }

    .day-card-name {
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .9rem;
      color: var(--text)
    }

    .day-card-slots {
      font-size: .74rem;
      color: var(--text-muted);
      margin-top: 2px
    }

    .day-badge {
      font-family: var(--font-ui);
      font-size: .63rem;
      font-weight: 700;
      letter-spacing: .1em;
      padding: 5px 11px;
      border-radius: 20px;
      text-transform: uppercase;
      white-space: nowrap;
      flex-shrink: 0
    }

    .badge-available {
      background: rgba(39, 174, 96, .13);
      color: #2ECC71
    }

    .badge-low {
      background: rgba(230, 146, 10, .13);
      color: var(--warning)
    }

    .badge-full {
      background: rgba(192, 57, 43, .13);
      color: #E74C3C
    }

    .badge-closed {
      background: rgba(106, 101, 96, .13);
      color: var(--text-muted)
    }

    /* INFO NOTICE */
    .info-notice {
      background: rgba(201, 145, 58, .07);
      border: 1px solid rgba(201, 145, 58, .2);
      border-radius: var(--radius);
      padding: 14px 16px;
      margin-bottom: 20px;
      display: flex;
      gap: 10px;
      align-items: flex-start
    }

    .info-notice-icon {
      font-size: 1rem;
      flex-shrink: 0;
      margin-top: 2px
    }

    .info-notice-text {
      font-size: .8rem;
      color: var(--text-secondary);
      line-height: 1.5
    }

    .info-notice-text strong {
      color: var(--gold);
      font-family: var(--font-ui)
    }

    /* FORM */
    .form-group {
      margin-bottom: 16px
    }

    .form-label {
      display: block;
      font-family: var(--font-ui);
      font-size: .7rem;
      font-weight: 700;
      letter-spacing: .12em;
      text-transform: uppercase;
      color: var(--text-muted);
      margin-bottom: 8px
    }

    .form-input {
      width: 100%;
      background: var(--bg-raised);
      border: 1.5px solid var(--bg-border);
      border-radius: var(--radius-sm);
      padding: 14px 16px;
      font-size: 1rem;
      font-family: var(--font-body);
      color: var(--text);
      transition: var(--transition);
      outline: none;
      -webkit-appearance: none
    }

    .form-input:focus {
      border-color: var(--gold);
      box-shadow: 0 0 0 3px rgba(201, 145, 58, .1)
    }

    .form-input::placeholder {
      color: var(--text-muted)
    }

    .form-hint {
      font-size: .72rem;
      color: var(--text-muted);
      margin-top: 6px
    }

    /* SUMMARY */
    .summary-box {
      background: var(--bg-raised);
      border: 1px solid var(--bg-border);
      border-radius: var(--radius);
      padding: 18px;
      margin-bottom: 20px
    }

    .summary-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid var(--bg-border)
    }

    .summary-row:last-child {
      border-bottom: none
    }

    .summary-lbl {
      font-size: .72rem;
      font-family: var(--font-ui);
      font-weight: 700;
      letter-spacing: .08em;
      color: var(--text-muted);
      text-transform: uppercase
    }

    .summary-val {
      font-size: .88rem;
      font-family: var(--font-ui);
      font-weight: 700;
      color: var(--text);
      text-align: right
    }

    .summary-price {
      font-family: var(--font-display);
      font-size: 1.4rem;
      color: var(--gold)
    }

    /* BUTTONS */
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 16px 24px;
      border-radius: var(--radius);
      font-size: .88rem;
      font-weight: 700;
      letter-spacing: .06em;
      text-transform: uppercase;
      text-decoration: none;
      cursor: pointer;
      border: none;
      transition: var(--transition);
      min-height: 52px;
      width: 100%;
      font-family: var(--font-ui)
    }

    .btn-gold {
      background: linear-gradient(135deg, var(--gold-dark), var(--gold), var(--gold-light));
      color: #000;
      box-shadow: 0 4px 20px rgba(201, 145, 58, .3)
    }

    .btn-gold:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 32px rgba(201, 145, 58, .45)
    }

    .btn-gold:disabled {
      opacity: .55;
      transform: none;
      cursor: not-allowed;
      pointer-events: none
    }

    /* SHIMMER */
    .shimmer {
      background: linear-gradient(90deg, var(--bg-raised) 25%, var(--bg-border) 50%, var(--bg-raised) 75%);
      background-size: 200% auto;
      animation: shimmer 1.5s infinite;
      border-radius: var(--radius-sm);
      margin-bottom: 10px
    }

    @keyframes shimmer {
      0% {
        background-position: -200% center
      }

      100% {
        background-position: 200% center
      }
    }

    /* TOAST */
    .toast {
      position: fixed;
      bottom: 24px;
      left: 50%;
      transform: translateX(-50%) translateY(100px);
      background: var(--bg-raised);
      border: 1px solid var(--bg-border);
      border-radius: var(--radius);
      padding: 13px 24px;
      font-family: var(--font-ui);
      font-size: .84rem;
      font-weight: 600;
      color: var(--text);
      z-index: 9000;
      transition: transform .3s cubic-bezier(.34, 1.56, .64, 1);
      box-shadow: 0 4px 24px rgba(0, 0, 0, .5);
      min-width: 260px;
      text-align: center;
      white-space: nowrap
    }

    .toast.show {
      transform: translateX(-50%) translateY(0)
    }

    .toast.error {
      border-color: var(--danger);
      color: #E74C3C
    }

    .toast.success {
      border-color: var(--success);
      color: var(--success)
    }

    /* SPINNER */
    .spinner {
      width: 20px;
      height: 20px;
      border: 2px solid rgba(201, 145, 58, .2);
      border-top-color: var(--gold);
      border-radius: 50%;
      animation: spin .8s linear infinite;
      display: inline-block
    }

    @keyframes spin {
      to {
        transform: rotate(360deg)
      }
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
  </style>
</head>

<body>

  <header class="site-header">
    <a href="index.php" class="logo">
      <div class="logo-mark">✂️</div>
      <div>
        <div class="logo-name">Lingz <span>Barber Cut</span></div>
        <div class="logo-sub">Keur Massar · Dakar</div>
      </div>
    </a>
    <a href="index.php" class="header-back">← Accueil</a>
  </header>

  <!-- PROGRESS -->
  <div class="progress-section">
    <div class="step-info">
      <div class="progress-label" id="step-label">Étape 1 / 3 — Service</div>
      <div class="step-indicators">
        <div class="step-dot active" id="dot-1"></div>
        <div class="step-dot" id="dot-2"></div>
        <div class="step-dot" id="dot-3"></div>
      </div>
    </div>
    <div class="progress-track">
      <div class="progress-step active" id="ps1"></div>
      <div class="progress-step" id="ps2"></div>
      <div class="progress-step" id="ps3"></div>
    </div>
  </div>

  <!-- ══ ÉTAPE 1 — SERVICE ══════════════════════════════════ -->
  <div class="step-panel active" id="panel-1">
    <div class="section">
      <h2>Choisissez votre <em>service</em></h2>
      <p class="subtitle">Le tarif s'adapte automatiquement</p>

      <div class="type-grid">
        <div class="type-card" data-type="child">
          <span class="tc-icon">👦</span>
          <span class="tc-name">Enfant</span>
          <div class="tc-desc">Moins de 16 ans<br>Dès 2 000 FCFA</div>
        </div>
        <div class="type-card" data-type="adult">
          <span class="tc-icon">🧔</span>
          <span class="tc-name">Adulte</span>
          <div class="tc-desc">16 ans et +<br>Dès 2 500 FCFA</div>
        </div>
        <div class="type-card type-card-vip" data-type="vip">
          <span style="font-size:2.1rem;flex-shrink:0">👑</span>
          <div style="flex:1">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:5px">
              <span class="tc-name">Accès VIP</span>
              <span class="vip-chip">Premium</span>
            </div>
            <div class="tc-desc">Priorité absolue · Zéro attente · 5 000 FCFA</div>
          </div>
        </div>
      </div>

      <div id="service-panel" style="display:none">
        <div id="service-type-label" style="font-size:.78rem;color:var(--text-muted);font-family:var(--font-ui);font-weight:600;margin-bottom:14px"></div>
        <div class="service-list" id="service-list">
          <div class="shimmer" style="height:62px"></div>
          <div class="shimmer" style="height:62px"></div>
          <div class="shimmer" style="height:62px"></div>
        </div>
        <div style="margin-top:20px">
          <button class="btn btn-gold" id="btn-next-2">Continuer →</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ══ ÉTAPE 2 — DATE ═════════════════════════════════════ -->
  <div class="step-panel" id="panel-2">
    <div class="section">
      <button class="btn-back" id="back-1">← Retour</button>
      <h2>Choisissez votre <em>date</em></h2>
      <p class="subtitle">Le barber gère les clients selon l'ordre d'arrivée</p>

      <div class="info-notice">
        <span class="info-notice-icon">ℹ️</span>
        <div class="info-notice-text">
          <strong>Pas d'heure de rendez-vous.</strong><br>
          Présentez-vous au salon le jour choisi. Votre ticket garantit votre place.
        </div>
      </div>

      <div class="day-cards" id="day-cards">
        <?php foreach ($days as $d):
          $rem  = $d['max_reservations'] - $d['current_reservations'];
          $full = $rem <= 0 || $d['is_closed'];
          $low  = !$full && $rem <= 10;
          $cls  = $full ? ($d['is_closed'] ? 'closed' : 'full') : '';
          $badge = $d['is_closed'] ? 'badge-closed' : ($full ? 'badge-full' : ($low ? 'badge-low' : 'badge-available'));
          $badgeTxt = $d['is_closed'] ? 'Fermé' : ($full ? 'Complet' : ($low ? 'Dernières places' : 'Disponible'));
          $slotsInfo = $d['is_closed'] ? 'Fermé' : ($full ? 'Complet' : "{$rem} place" . ($rem > 1 ? 's' : '') . " restante" . ($rem > 1 ? 's' : ''));
        ?>
          <div class="day-card <?= $cls ?>"
            data-day="<?= clean($d['day_date']) ?>"
            data-label="<?= clean($d['day_label']) ?>">
            <div>
              <div class="day-card-name"><?= clean($d['day_label']) ?></div>
              <div class="day-card-slots"><?= $slotsInfo ?></div>
            </div>
            <span class="day-badge <?= $badge ?>"><?= $badgeTxt ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:20px">
        <button class="btn btn-gold" id="btn-next-3">Continuer →</button>
      </div>
    </div>
  </div>

  <!-- ══ ÉTAPE 3 — COORDONNÉES ══════════════════════════════ -->
  <div class="step-panel" id="panel-3">
    <div class="section">
      <button class="btn-back" id="back-2">← Retour</button>
      <h2>Vos <em>coordonnées</em></h2>
      <p class="subtitle">Vérifiez le récapitulatif avant confirmation</p>

      <div class="summary-box">
        <div class="summary-row">
          <span class="summary-lbl">Type</span>
          <span class="summary-val" id="s-type">—</span>
        </div>
        <div class="summary-row">
          <span class="summary-lbl">Service</span>
          <span class="summary-val" id="s-service">—</span>
        </div>
        <div class="summary-row">
          <span class="summary-lbl">Date</span>
          <span class="summary-val" id="s-day">—</span>
        </div>
        <div class="summary-row">
          <span class="summary-lbl">Tarif</span>
          <span class="summary-val summary-price" id="s-price">—</span>
        </div>
      </div>

      <form id="reservation-form">
        <div class="form-group">
          <label class="form-label" for="full_name">Nom complet</label>
          <input type="text" id="full_name" name="full_name" class="form-input"
            placeholder="Ex : Moussa Diallo"
            autocomplete="name" required maxlength="150">
        </div>
        <div class="form-group">
          <label class="form-label" for="phone">Numéro WhatsApp</label>
          <input type="tel" id="phone" name="phone" class="form-input"
            placeholder="Ex : 77 123 45 67"
            autocomplete="tel" required maxlength="20">
          <p class="form-hint">📱 Votre ticket sera accessible via ce numéro</p>
        </div>

        <div style="margin-bottom:16px;padding:12px 14px;background:var(--bg-raised);border-radius:var(--radius-sm);font-size:.78rem;color:var(--text-muted)">
          📍 <strong style="color:var(--text-secondary)">Lingz Barber Cut</strong> — Keur Massar, Cité Ainoumady, Dakar<br>
          📞 <a href="tel:+221788311430" style="color:var(--gold);text-decoration:none">+221 78 831 14 30</a>
        </div>

        <button type="submit" class="btn btn-gold" id="submit-btn">✓ Confirmer ma réservation</button>
      </form>
    </div>
  </div>

  <div id="toast" class="toast"></div>

  <!-- WA FLOAT -->
  <div class="wa-float">
    <a href="https://wa.me/221788311430" target="_blank" rel="noopener" class="wa-float-btn" aria-label="WhatsApp">
      <svg class="wa-svg" viewBox="0 0 24 24">
        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
      </svg>
    </a>
  </div>

  <script>
    'use strict';

    const state = {
      clientType: null,
      serviceId: null,
      serviceName: null,
      servicePrice: null,
      selectedDay: null,
      selectedDayLabel: null,
      currentStep: 1
    };
    const stepLabels = ['Service', 'Date', 'Coordonnées'];

    // ── Go to step ──────────────────────────────────────────────
    function goToStep(n) {
      document.querySelectorAll('.step-panel').forEach((p, i) => p.classList.toggle('active', i + 1 === n));
      [1, 2, 3].forEach(i => {
        const ps = document.getElementById('ps' + i);
        const dot = document.getElementById('dot-' + i);
        ps.classList.toggle('active', i === n);
        ps.classList.toggle('done', i < n);
        dot.classList.toggle('active', i === n);
        dot.classList.toggle('done', i < n);
      });
      document.getElementById('step-label').textContent = `Étape ${n} / 3 — ${stepLabels[n-1]}`;
      state.currentStep = n;
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    }

    // ── Type cards ──────────────────────────────────────────────
    document.querySelectorAll('.type-card').forEach(c => {
      c.addEventListener('click', () => {
        document.querySelectorAll('.type-card').forEach(x => x.classList.remove('selected'));
        c.classList.add('selected');
        state.clientType = c.dataset.type;
        // Reset service selection
        state.serviceId = null;
        state.serviceName = null;
        state.servicePrice = null;
        document.getElementById('service-panel').style.display = 'block';
        const labels = {
          child: '👦 Coupes Enfant',
          adult: '🧔 Coupes Adulte',
          vip: '👑 Accès VIP'
        };
        document.getElementById('service-type-label').textContent = labels[state.clientType] || '';
        loadServices(state.clientType);
      });
    });

    // ── Load services ───────────────────────────────────────────
    function loadServices(type) {
      const list = document.getElementById('service-list');
      list.innerHTML = '<div class="shimmer" style="height:62px"></div>'.repeat(3);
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
            <div class="service-item-name">${esc(s.name)}</div>
            ${s.description?`<div class="service-item-desc">${esc(s.description)}</div>`:''}
          </div>
          <div class="service-item-price">${fmtPrice(s.price)}</div>
        </div>`).join('');
          document.querySelectorAll('.service-item').forEach(item => {
            item.addEventListener('click', () => {
              document.querySelectorAll('.service-item').forEach(x => x.classList.remove('selected'));
              item.classList.add('selected');
              state.serviceId = item.dataset.id;
              state.serviceName = item.dataset.name;
              state.servicePrice = parseInt(item.dataset.price);
            });
          });
        })
        .catch(() => {
          list.innerHTML = '<p style="color:var(--danger);text-align:center;padding:20px">Erreur de chargement.</p>';
        });
    }

    // ── Day cards ───────────────────────────────────────────────
    document.querySelectorAll('.day-card').forEach(c => {
      c.addEventListener('click', () => {
        if (c.classList.contains('full') || c.classList.contains('closed')) return;
        document.querySelectorAll('.day-card').forEach(x => x.classList.remove('selected'));
        c.classList.add('selected');
        state.selectedDay = c.dataset.day;
        state.selectedDayLabel = c.dataset.label;
      });
    });

    // ── Navigation ──────────────────────────────────────────────
    document.getElementById('btn-next-2').addEventListener('click', () => {
      if (!state.clientType) {
        showToast('Choisissez un type de client', 'error');
        return;
      }
      if (!state.serviceId) {
        showToast('Choisissez un service', 'error');
        return;
      }
      goToStep(2);
    });
    document.getElementById('btn-next-3').addEventListener('click', () => {
      if (!state.selectedDay) {
        showToast('Choisissez une date', 'error');
        return;
      }
      updateSummary();
      goToStep(3);
    });
    document.getElementById('back-1').addEventListener('click', () => goToStep(1));
    document.getElementById('back-2').addEventListener('click', () => goToStep(2));

    function updateSummary() {
      const typeMap = {
        child: '👦 Enfant',
        adult: '🧔 Adulte',
        vip: '👑 VIP'
      };
      document.getElementById('s-type').textContent = typeMap[state.clientType] || '—';
      document.getElementById('s-service').textContent = state.serviceName || '—';
      document.getElementById('s-day').textContent = state.selectedDayLabel || '—';
      document.getElementById('s-price').textContent = state.servicePrice ? fmtPrice(state.servicePrice) : '—';
    }

    // ── Form submit ─────────────────────────────────────────────
    document.getElementById('reservation-form').addEventListener('submit', async e => {
      e.preventDefault();
      const name = document.getElementById('full_name').value.trim();
      const phone = document.getElementById('phone').value.trim();
      if (!name || name.length < 2) {
        showToast('Entrez votre nom complet', 'error');
        return;
      }
      if (!phone || !/^(\+?221)?[0-9]{8,9}$/.test(phone.replace(/\s/g, ''))) {
        showToast('Numéro invalide (ex: 77 123 45 67)', 'error');
        return;
      }

      const btn = document.getElementById('submit-btn');
      const orig = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner"></span> Réservation...';

      try {
        const res = await fetch('api/create-reservation.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            client_type: state.clientType,
            service_id: state.serviceId,
            selected_day: state.selectedDay,
            full_name: name,
            phone: phone
          })
        });
        const data = await res.json();
        if (data.success) {
          window.location.href = `success.php?code=${data.reservation_code}&token=${data.cancel_token}`;
        } else {
          showToast(data.message || 'Erreur. Réessayez.', 'error');
          btn.disabled = false;
          btn.innerHTML = orig;
        }
      } catch {
        showToast('Erreur réseau. Vérifiez votre connexion.', 'error');
        btn.disabled = false;
        btn.innerHTML = orig;
      }
    });

    // ── Helpers ─────────────────────────────────────────────────
    function fmtPrice(n) {
      return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA';
    }

    function esc(s) {
      const d = document.createElement('div');
      d.textContent = s;
      return d.innerHTML;
    }

    function showToast(msg, type = 'info') {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.className = `toast ${type} show`;
      clearTimeout(t._t);
      t._t = setTimeout(() => t.classList.remove('show'), 3200);
    }

    if ('serviceWorker' in navigator) navigator.serviceWorker.register('pwa/service-worker.js').catch(() => {});
  </script>
</body>

</html>