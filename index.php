<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
setSecurityHeaders();
$pdo = getDB();
$totalBooked = (int)($pdo->query("SELECT SUM(current_reservations) FROM daily_slots")->fetchColumn() ?? 0);
$slots = $pdo->query("SELECT * FROM daily_slots ORDER BY day_date")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="description" content="Réservez votre coupe pour la semaine de la Korité. Lingz BarberCut.">
  <meta name="theme-color" content="#0A0A0A">
  <title>Lingz BarberCut — Réservation Korité 2026</title>
  <link rel="manifest" href="pwa/manifest.json">
  <link rel="apple-touch-icon" href="pwa/icon-192.png">
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');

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
      --radius-lg: 20px;
      --shadow: 0 4px 24px rgba(0, 0, 0, .5);
      --transition: all .25s cubic-bezier(.4, 0, .2, 1);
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
      line-height: 1.6;
      overflow-x: hidden
    }

    h1,
    h2,
    h3 {
      font-family: var(--font-display);
      font-weight: 400;
      line-height: 1.15
    }

    .site-header {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 100;
      padding: 16px 20px;
      background: rgba(10, 10, 10, .92);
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
      width: 36px;
      height: 36px;
      background: linear-gradient(135deg, var(--gold), var(--gold-light));
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px
    }

    .logo-text {
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: 1.1rem;
      color: var(--text);
      letter-spacing: -.02em
    }

    .logo-text span {
      color: var(--gold)
    }

    .header-badge {
      font-size: .7rem;
      font-family: var(--font-ui);
      font-weight: 600;
      letter-spacing: .1em;
      color: var(--gold);
      border: 1px solid var(--gold-dark);
      padding: 4px 10px;
      border-radius: 20px;
      text-transform: uppercase
    }

    .hero {
      padding: 120px 20px 60px;
      text-align: center;
      position: relative;
      overflow: hidden
    }

    .hero::before {
      content: '';
      position: absolute;
      top: -100px;
      left: 50%;
      transform: translateX(-50%);
      width: 500px;
      height: 500px;
      background: radial-gradient(circle, rgba(201, 145, 58, .12) 0%, transparent 70%);
      pointer-events: none
    }

    .hero-eyebrow {
      font-family: var(--font-ui);
      font-size: .7rem;
      font-weight: 700;
      letter-spacing: .2em;
      color: var(--gold);
      text-transform: uppercase;
      margin-bottom: 16px
    }

    .hero-title {
      font-size: clamp(2.8rem, 8vw, 5rem);
      font-weight: 300;
      color: var(--white);
      margin-bottom: 8px;
      letter-spacing: -.02em
    }

    .hero-title em {
      font-style: italic;
      color: var(--gold)
    }

    .hero-subtitle {
      font-size: 1rem;
      color: var(--text-secondary);
      margin-bottom: 32px;
      font-weight: 300
    }

    .hero-stats {
      display: flex;
      justify-content: center;
      gap: 32px;
      margin-bottom: 40px
    }

    .hero-stat {
      text-align: center
    }

    .hero-stat-num {
      font-family: var(--font-display);
      font-size: 2rem;
      font-weight: 600;
      color: var(--gold);
      display: block
    }

    .hero-stat-label {
      font-size: .7rem;
      font-family: var(--font-ui);
      font-weight: 600;
      letter-spacing: .1em;
      color: var(--text-muted);
      text-transform: uppercase
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 16px 32px;
      border-radius: var(--radius);
      font-size: .9rem;
      font-weight: 700;
      letter-spacing: .05em;
      text-transform: uppercase;
      text-decoration: none;
      cursor: pointer;
      border: none;
      transition: var(--transition);
      min-height: 54px;
      width: 100%;
      font-family: var(--font-ui)
    }

    .btn-gold {
      background: linear-gradient(135deg, var(--gold), var(--gold-light));
      color: #000;
      box-shadow: 0 4px 20px rgba(201, 145, 58, .3)
    }

    .btn-gold:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 32px rgba(201, 145, 58, .45)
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

    .section {
      padding: 40px 20px
    }

    .card {
      background: var(--bg-card);
      border: 1px solid var(--bg-border);
      border-radius: var(--radius-lg);
      padding: 24px;
      transition: var(--transition)
    }

    .card-gold {
      border-color: var(--gold-dark);
      background: linear-gradient(135deg, rgba(201, 145, 58, .05), var(--bg-card))
    }

    .divider {
      width: 40px;
      height: 2px;
      background: var(--gold);
      margin: 12px 0 24px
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

    .day-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: .7rem;
      font-family: var(--font-ui);
      font-weight: 700;
      letter-spacing: .08em;
      text-transform: uppercase
    }

    .badge-available {
      background: rgba(39, 174, 96, .15);
      color: var(--success)
    }

    .badge-low {
      background: rgba(243, 156, 18, .15);
      color: var(--warning)
    }

    .badge-full {
      background: rgba(192, 57, 43, .15);
      color: var(--danger)
    }

    .badge-closed {
      background: rgba(122, 117, 112, .15);
      color: var(--text-muted)
    }

    .vip-badge {
      background: linear-gradient(135deg, var(--vip), #FFD700);
      color: #000;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .65rem;
      letter-spacing: .15em;
      padding: 4px 10px;
      border-radius: 20px;
      text-transform: uppercase
    }

    .korité-banner {
      background: linear-gradient(135deg, rgba(201, 145, 58, .15), rgba(184, 134, 11, .08));
      border: 1px solid var(--gold-dark);
      border-radius: var(--radius);
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 24px
    }

    .korité-banner-icon {
      font-size: 1.5rem;
      flex-shrink: 0
    }

    .korité-banner-text {
      font-size: .85rem;
      color: var(--text-secondary)
    }

    .korité-banner-text strong {
      color: var(--gold);
      font-family: var(--font-ui);
      font-weight: 700
    }

    #pwa-banner {
      display: none;
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: var(--bg-card);
      border-top: 1px solid var(--bg-border);
      padding: 14px 20px;
      align-items: center;
      justify-content: space-between;
      z-index: 200
    }

    footer {
      padding: 32px 20px;
      text-align: center;
      border-top: 1px solid var(--bg-border)
    }
  </style>
</head>

<body>

  <header class="site-header">
    <a href="index.php" class="logo">
      <div class="logo-icon">✂️</div>
      <span class="logo-text">Lingz <span>BarberCut</span></span>
    </a>
    <span class="header-badge">Korité 2026</span>
  </header>

  <div id="pwa-banner">
    <span style="font-size:.85rem;font-family:var(--font-ui);font-weight:600;color:var(--text)">📲 Installer l'application</span>
    <button class="btn btn-gold" style="width:auto;padding:10px 20px;min-height:auto;font-size:.8rem" onclick="installPWA()">Installer</button>
  </div>

  <section class="hero">
    <p class="hero-eyebrow">✂ Semaine de la Korité 2026</p>
    <h1 class="hero-title">Lingz<br><em>BarberCut</em></h1>
    <p class="hero-subtitle">Réservez votre coupe en moins de 15 secondes.<br>Zéro ticket physique. Zéro attente.</p>
    <div class="hero-stats">
      <div class="hero-stat"><span class="hero-stat-num">5</span><span class="hero-stat-label">Jours</span></div>
      <div class="hero-stat"><span class="hero-stat-num"><?= $totalBooked ?>+</span><span class="hero-stat-label">Réservés</span></div>
      <div class="hero-stat"><span class="hero-stat-num">15s</span><span class="hero-stat-label">Max</span></div>
    </div>
    <a href="reservation.php" class="btn btn-gold" style="max-width:320px;margin:0 auto">✂ Réserver maintenant</a>
    <div style="margin-top:12px">
      <a href="#services" class="btn btn-outline" style="max-width:320px;margin:0 auto;font-size:.8rem">Voir les services & tarifs</a>
    </div>
  </section>

  <div class="section" style="padding-top:0">
    <div class="korité-banner">
      <span class="korité-banner-icon">🌙</span>
      <div class="korité-banner-text"><strong>17 — 21 Mars 2026</strong><br>Places limitées par jour. Réservez tôt.</div>
    </div>
  </div>

  <section class="section" id="services">
    <p class="hero-eyebrow" style="padding:0 0 8px">Nos Services</p>
    <h2 style="font-family:var(--font-display);font-size:1.8rem;font-weight:400;margin-bottom:8px;color:var(--white)">Tarifs & Prestations</h2>
    <div class="divider"></div>
    <div style="display:grid;gap:16px;margin-bottom:24px">
      <div class="card">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px">
          <span style="font-size:1.5rem">👦</span>
          <div>
            <div style="font-family:var(--font-ui);font-weight:700;color:var(--white)">Enfant</div>
            <div style="font-size:.75rem;color:var(--text-muted)">Moins de 16 ans</div>
          </div>
        </div>
        <?php $s = $pdo->prepare("SELECT name,price FROM services WHERE category='child' AND is_active=1 ORDER BY sort_order");
        $s->execute();
        foreach ($s->fetchAll() as $sv): ?>
          <div class="summary-row">
            <span style="font-family:var(--font-ui);font-weight:600;font-size:.9rem;color:var(--text-secondary)"><?= clean($sv['name']) ?></span>
            <span style="font-family:var(--font-display);font-size:1.1rem;color:var(--gold)"><?= formatPrice($sv['price']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="card">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px">
          <span style="font-size:1.5rem">🧔</span>
          <div>
            <div style="font-family:var(--font-ui);font-weight:700;color:var(--white)">Adulte</div>
            <div style="font-size:.75rem;color:var(--text-muted)">16 ans et plus</div>
          </div>
        </div>
        <?php $s = $pdo->prepare("SELECT name,price FROM services WHERE category='adult' AND is_active=1 ORDER BY sort_order");
        $s->execute();
        foreach ($s->fetchAll() as $sv): ?>
          <div class="summary-row">
            <span style="font-family:var(--font-ui);font-weight:600;font-size:.9rem;color:var(--text-secondary)"><?= clean($sv['name']) ?></span>
            <span style="font-family:var(--font-display);font-size:1.1rem;color:var(--gold)"><?= formatPrice($sv['price']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="card card-gold">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
          <div style="display:flex;align-items:center;gap:10px">
            <span style="font-size:1.5rem">👑</span>
            <div>
              <div style="font-family:var(--font-ui);font-weight:700;color:var(--white)">VIP</div>
              <div style="font-size:.75rem;color:var(--gold)">Accès prioritaire</div>
            </div>
          </div>
          <span class="vip-badge">Premium</span>
        </div>
        <div class="summary-row">
          <span style="font-family:var(--font-ui);font-weight:600;font-size:.9rem;color:var(--text-secondary)">Accès direct & prioritaire</span>
          <span style="font-family:var(--font-display);font-size:1.3rem;color:var(--gold)">5 000 FCFA</span>
        </div>
        <p style="font-size:.78rem;color:var(--text-muted);margin-top:12px">✓ Zéro attente &nbsp;&nbsp; ✓ Accès direct &nbsp;&nbsp; ✓ Priorité absolue</p>
      </div>
    </div>
    <a href="reservation.php" class="btn btn-gold">✂ Je réserve ma place</a>
  </section>

  <section class="section">
    <p class="hero-eyebrow" style="padding:0 0 8px">Disponibilités</p>
    <h2 style="font-family:var(--font-display);font-size:1.8rem;font-weight:400;margin-bottom:8px;color:var(--white)">Semaine Korité</h2>
    <div class="divider"></div>
    <?php foreach ($slots as $slot):
      $rem  = $slot['max_reservations'] - $slot['current_reservations'];
      $full = $rem <= 0 || $slot['is_closed'];
      $low  = !$full && $rem <= 10;
    ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--bg-border)">
        <div>
          <div style="font-family:var(--font-ui);font-weight:700;font-size:.95rem;color:var(--text)"><?= clean($slot['day_label']) ?></div>
          <div style="font-size:.78rem;color:var(--text-muted);margin-top:2px">
            <?= $slot['is_closed'] ? 'Fermé' : ($full ? 'Complet' : "{$rem} place" . ($rem > 1 ? 's' : '') . " restante" . ($rem > 1 ? 's' : '')) ?>
          </div>
        </div>
        <span class="day-badge <?= $slot['is_closed'] ? 'badge-closed' : ($full ? 'badge-full' : ($low ? 'badge-low' : 'badge-available')) ?>">
          <?= $slot['is_closed'] ? 'Fermé' : ($full ? 'Complet' : ($low ? 'Dernières places' : 'Disponible')) ?>
        </span>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="section" style="background:var(--bg-raised);margin:0 -20px;padding:40px 20px">
    <h2 style="font-family:var(--font-display);font-size:1.8rem;font-weight:400;margin-bottom:8px;color:var(--white)">Comment ça marche ?</h2>
    <div class="divider"></div>
    <?php foreach ([['1', 'Choisissez votre catégorie', 'Enfant, Adulte ou VIP'], ['2', 'Sélectionnez votre service', 'Coupe, Dégradé ou Taiper'], ['3', 'Choisissez votre jour', '17 au 21 Mars 2026'], ['4', 'Entrez vos coordonnées', 'Nom et numéro WhatsApp'], ['5', 'Recevez votre ticket', 'Numérique, sans papier']] as [$n, $t, $d]): ?>
      <div style="display:flex;align-items:flex-start;gap:16px;margin-bottom:20px">
        <div style="width:32px;height:32px;background:linear-gradient(135deg,var(--gold-dark),var(--gold));border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:var(--font-ui);font-weight:800;font-size:.8rem;color:#000;flex-shrink:0"><?= $n ?></div>
        <div>
          <div style="font-family:var(--font-ui);font-weight:700;font-size:.9rem;color:var(--text)"><?= $t ?></div>
          <div style="font-size:.78rem;color:var(--text-muted)"><?= $d ?></div>
        </div>
      </div>
    <?php endforeach; ?>
    <a href="reservation.php" class="btn btn-gold" style="margin-top:8px">Commencer ma réservation</a>
  </section>

  <footer>
    <div class="logo" style="justify-content:center;margin-bottom:12px">
      <div class="logo-icon">✂️</div>
      <span class="logo-text">Lingz <span>BarberCut</span></span>
    </div>
    <p style="font-size:.78rem;color:var(--text-muted)">© 2026 Lingz BarberCut · Réservation digitale</p>
  </footer>

  <script>
    // PWA Install
    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', e => {
      e.preventDefault();
      deferredPrompt = e;
      document.getElementById('pwa-banner').style.display = 'flex';
    });

    function installPWA() {
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(() => {
        deferredPrompt = null;
        document.getElementById('pwa-banner').style.display = 'none';
      });
    }
    // Service Worker
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('pwa/service-worker.js').catch(console.error);
      });
    }
  </script>
</body>

</html>