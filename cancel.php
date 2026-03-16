<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
setSecurityHeaders();

$code  = clean($_GET['code']  ?? '');
$token = clean($_GET['token'] ?? '');
if (!$code || !$token) {
  header('Location: index.php');
  exit;
}

$pdo  = getDB();
$stmt = $pdo->prepare("SELECT * FROM reservations WHERE reservation_code=? AND cancel_token=?");
$stmt->execute([$code, $token]);
$res  = $stmt->fetch();

if (!$res)                     $error = 'Lien invalide ou expiré.';
elseif ($res['status'] === 'cancelled') $error = 'Cette réservation est déjà annulée.';
elseif ($res['status'] === 'done')      $error = 'Cette réservation est terminée.';
else                           $error = null;

$cancelled = false;
if (!$error && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_cancel'])) {
  try {
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE reservations SET status='cancelled' WHERE id=?")->execute([$res['id']]);
    $pdo->prepare("UPDATE daily_slots SET current_reservations=GREATEST(current_reservations-1,0) WHERE day_date=?")->execute([$res['selected_day']]);
    $pdo->commit();
    $cancelled = true;
  } catch (PDOException $e) {
    $pdo->rollBack();
    $error = 'Erreur serveur. Veuillez réessayer.';
  }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Annulation — Lingz BarberCut</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');

    :root {
      --gold: #C9913A;
      --gold-light: #E8C06A;
      --bg: #0A0A0A;
      --bg-card: #111;
      --bg-raised: #181818;
      --bg-border: #252525;
      --text: #F0EDE8;
      --text-muted: #7A7570;
      --white: #fff;
      --danger: #C0392B;
      --success: #27AE60;
      --radius: 12px;
      --radius-sm: 8px;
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

    body {
      font-family: var(--font-body);
      background: var(--bg);
      color: var(--text);
      min-height: 100vh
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
      align-items: center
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
      color: var(--text)
    }

    .logo-text span {
      color: var(--gold)
    }

    .page {
      padding: 90px 20px 40px;
      max-width: 440px;
      margin: 0 auto
    }

    h1 {
      font-family: var(--font-display);
      font-size: 1.8rem;
      font-weight: 400;
      color: var(--white);
      margin-bottom: 8px
    }

    h1 em {
      font-style: italic;
      color: var(--gold)
    }

    .summary-box {
      background: var(--bg-raised);
      border: 1px solid var(--bg-border);
      border-radius: var(--radius);
      padding: 20px;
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

    .summary-label {
      font-size: .8rem;
      font-family: var(--font-ui);
      font-weight: 600;
      letter-spacing: .06em;
      color: var(--text-muted);
      text-transform: uppercase
    }

    .summary-value {
      font-size: .9rem;
      font-family: var(--font-ui);
      font-weight: 700;
      color: var(--text);
      text-align: right
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 16px 24px;
      border-radius: var(--radius);
      font-size: .85rem;
      font-weight: 700;
      letter-spacing: .05em;
      text-transform: uppercase;
      text-decoration: none;
      cursor: pointer;
      border: none;
      min-height: 50px;
      width: 100%;
      font-family: var(--font-ui);
      transition: all .25s
    }

    .btn-danger {
      background: var(--danger);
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

    .btn-gold {
      background: linear-gradient(135deg, var(--gold), #E8C06A);
      color: #000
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
    <?php if ($cancelled): ?>
      <div style="text-align:center">
        <div style="width:72px;height:72px;background:rgba(192,57,43,.15);border:2px solid var(--danger);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2rem;margin:0 auto 20px">✕</div>
        <h1>Réservation <em>annulée</em></h1>
        <p style="color:var(--text-muted);margin-bottom:24px;font-size:.9rem">Votre place a été libérée. Vous pouvez réserver à nouveau.</p>
        <a href="reservation.php" class="btn btn-gold">Faire une nouvelle réservation</a>
        <div style="margin-top:10px"><a href="index.php" class="btn btn-outline">← Accueil</a></div>
      </div>

    <?php elseif ($error): ?>
      <div style="text-align:center">
        <div style="font-size:3rem;margin-bottom:16px">⚠️</div>
        <h1>Oops</h1>
        <p style="color:var(--text-muted);margin-bottom:24px"><?= clean($error) ?></p>
        <a href="index.php" class="btn btn-outline">Retour à l'accueil</a>
      </div>

    <?php else: ?>
      <h1>Annuler votre <em>réservation</em></h1>
      <p style="color:var(--text-muted);font-size:.85rem;margin-bottom:24px">Cette action est irréversible.</p>
      <div class="summary-box">
        <div class="summary-row"><span class="summary-label">Code</span><span class="summary-value" style="color:var(--gold)"><?= clean($res['reservation_code']) ?></span></div>
        <div class="summary-row"><span class="summary-label">Nom</span><span class="summary-value"><?= clean($res['full_name']) ?></span></div>
        <div class="summary-row"><span class="summary-label">Service</span><span class="summary-value"><?= clean($res['service_name']) ?></span></div>
        <div class="summary-row"><span class="summary-label">Jour</span><span class="summary-value"><?= formatDay($res['selected_day']) ?></span></div>
      </div>
      <form method="POST" style="display:flex;flex-direction:column;gap:10px">
        <input type="hidden" name="confirm_cancel" value="1">
        <button type="submit" class="btn btn-danger">✕ Confirmer l'annulation</button>
        <a href="index.php" class="btn btn-outline">← Garder ma réservation</a>
      </form>
    <?php endif; ?>
  </div>
</body>

</html>