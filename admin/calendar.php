<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();
setSecurityHeaders();

$pdo     = getDB();
$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_quota') {
        $dayDate = $_POST['day_date'] ?? '';
        $maxRes  = (int)($_POST['max_reservations'] ?? 0);
        if (array_key_exists($dayDate, AVAILABLE_DAYS) && $maxRes >= 0 && $maxRes <= 500) {
            $pdo->prepare("UPDATE daily_slots SET max_reservations=? WHERE day_date=?")->execute([$maxRes, $dayDate]);
            $message = '✓ Quota mis à jour pour ' . AVAILABLE_DAYS[$dayDate] . '.';
        } else {
            $message = '❌ Valeur invalide.'; $msgType = 'error';
        }
    }

    if ($action === 'toggle_close') {
        $dayDate  = $_POST['day_date'] ?? '';
        $isClosed = (int)($_POST['is_closed'] ?? 0);
        if (array_key_exists($dayDate, AVAILABLE_DAYS)) {
            $pdo->prepare("UPDATE daily_slots SET is_closed=? WHERE day_date=?")->execute([$isClosed ? 0 : 1, $dayDate]);
            $message = '✓ Statut de ' . AVAILABLE_DAYS[$dayDate] . ' mis à jour.';
        }
    }

    if ($action === 'reset_day') {
        $dayDate = $_POST['day_date'] ?? '';
        if (array_key_exists($dayDate, AVAILABLE_DAYS)) {
            $count = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE selected_day=? AND status NOT IN ('cancelled')")->execute([$dayDate]);
            $count = $pdo->query("SELECT COUNT(*) FROM reservations WHERE selected_day='$dayDate' AND status NOT IN ('cancelled')")->fetchColumn();
            $pdo->prepare("UPDATE daily_slots SET current_reservations=? WHERE day_date=?")->execute([$count, $dayDate]);
            $message = '✓ Compteur recalculé : ' . $count . ' réservation(s).';
        }
    }

    header('Location: calendar.php?msg=' . urlencode($message) . '&type=' . $msgType);
    exit;
}

if (isset($_GET['msg'])) { $message = clean($_GET['msg']); $msgType = clean($_GET['type'] ?? 'success'); }
$slots = $pdo->query("SELECT * FROM daily_slots ORDER BY day_date")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Calendrier — Admin Lingz BarberCut</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');
:root{--gold:#C9913A;--gold-light:#E8C06A;--gold-dark:#8B6020;--bg:#0A0A0A;--bg-card:#111;--bg-raised:#181818;--bg-border:#252525;--text:#F0EDE8;--text-muted:#7A7570;--text-secondary:#B0AAA2;--white:#fff;--danger:#C0392B;--success:#27AE60;--warning:#F39C12;--radius:12px;--radius-sm:8px;--font-display:'Cormorant Garamond',serif;--font-ui:'Syne',sans-serif;--font-body:'DM Sans',sans-serif}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh}
.admin-layout{display:flex;min-height:100vh}
.admin-main{flex:1;margin-left:220px;padding:24px;max-width:calc(100% - 220px)}
.page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;padding-bottom:16px;border-bottom:1px solid var(--bg-border)}
.page-title{font-family:var(--font-display);font-size:1.8rem;font-weight:400;color:var(--white)}
.alert{padding:12px 16px;border-radius:var(--radius-sm);font-family:var(--font-ui);font-weight:600;font-size:.85rem;margin-bottom:20px;border:1px solid}
.alert-success{background:rgba(39,174,96,.1);border-color:var(--success);color:var(--success)}
.alert-error{background:rgba(192,57,43,.1);border-color:var(--danger);color:var(--danger)}
.day-card{background:var(--bg-card);border:1px solid var(--bg-border);border-radius:var(--radius);padding:20px;margin-bottom:16px;transition:border-color .25s}
.day-card.closed-card{opacity:.65}
.day-card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.day-name{font-family:var(--font-ui);font-weight:800;font-size:1rem;color:var(--white)}
.day-meta{font-size:.75rem;color:var(--text-muted);margin-top:2px}
.day-badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:.68rem;font-family:var(--font-ui);font-weight:700;letter-spacing:.06em;text-transform:uppercase}
.badge-available{background:rgba(39,174,96,.15);color:var(--success)}
.badge-low{background:rgba(243,156,18,.15);color:var(--warning)}
.badge-full{background:rgba(192,57,43,.15);color:var(--danger)}
.badge-closed{background:rgba(122,117,112,.15);color:var(--text-muted)}
.progress-bar{height:8px;background:var(--bg-raised);border-radius:4px;overflow:hidden;margin-bottom:16px}
.progress-fill{height:100%;border-radius:4px;transition:width .5s}
.actions-row{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.label-sm{font-size:.7rem;font-family:var(--font-ui);font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;display:block;margin-bottom:5px}
.num-input{background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius-sm);padding:8px 10px;color:var(--text);font-size:.9rem;width:90px;font-family:var(--font-body);outline:none;transition:border-color .2s}
.num-input:focus{border-color:var(--gold)}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:8px 16px;border-radius:var(--radius-sm);font-size:.8rem;font-weight:700;font-family:var(--font-ui);letter-spacing:.05em;text-transform:uppercase;cursor:pointer;border:none;transition:all .2s;min-height:36px;white-space:nowrap}
.btn-gold{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:#000}
.btn-gold:hover{box-shadow:0 4px 16px rgba(201,145,58,.35)}
.btn-outline{background:transparent;color:var(--text);border:1px solid var(--bg-border)}
.btn-outline:hover{border-color:var(--gold);color:var(--gold)}
.btn-danger-outline{background:transparent;color:var(--danger);border:1px solid rgba(192,57,43,.4)}
.btn-danger-outline:hover{background:rgba(192,57,43,.08)}
@media(max-width:768px){.admin-main{margin-left:0;max-width:100%;padding:16px}}
</style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main class="admin-main">

    <div class="page-header">
      <h1 class="page-title">Calendrier & Quotas</h1>
      <span style="font-size:.8rem;color:var(--text-muted)">Semaine Korité 2026</span>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?>"><?= $message ?></div>
    <?php endif; ?>

    <?php foreach ($slots as $s):
      $rem   = $s['max_reservations'] - $s['current_reservations'];
      $pct   = $s['max_reservations'] > 0 ? ($s['current_reservations'] / $s['max_reservations'] * 100) : 0;
      $clr   = $pct >= 100 ? 'var(--danger)' : ($pct >= 70 ? 'var(--warning)' : 'var(--success)');
      $full  = $rem <= 0;
      $low   = !$full && $rem <= 10;
    ?>
    <div class="day-card <?= $s['is_closed'] ? 'closed-card' : '' ?>">
      <div class="day-card-header">
        <div>
          <div class="day-name"><?= clean($s['day_label']) ?></div>
          <div class="day-meta"><?= $s['current_reservations'] ?> réservés &nbsp;/&nbsp; <?= $s['max_reservations'] ?> max &nbsp;·&nbsp; <?= max(0,$rem) ?> restant(s)</div>
        </div>
        <span class="day-badge <?= $s['is_closed'] ? 'badge-closed' : ($full ? 'badge-full' : ($low ? 'badge-low' : 'badge-available')) ?>">
          <?= $s['is_closed'] ? 'Fermé' : ($full ? 'Complet' : ($low ? 'Dernières places' : 'Disponible')) ?>
        </span>
      </div>

      <div class="progress-bar">
        <div class="progress-fill" style="width:<?= min($pct,100) ?>%;background:<?= $clr ?>"></div>
      </div>

      <div class="actions-row">
        <!-- Modifier quota -->
        <form method="POST" action="calendar.php" style="display:flex;gap:8px;align-items:flex-end">
          <input type="hidden" name="action" value="update_quota">
          <input type="hidden" name="day_date" value="<?= $s['day_date'] ?>">
          <div>
            <label class="label-sm">Quota max</label>
            <input type="number" name="max_reservations" value="<?= $s['max_reservations'] ?>" min="0" max="500" class="num-input">
          </div>
          <button class="btn btn-gold">Sauver</button>
        </form>

        <!-- Ouvrir / Fermer -->
        <form method="POST" action="calendar.php">
          <input type="hidden" name="action" value="toggle_close">
          <input type="hidden" name="day_date" value="<?= $s['day_date'] ?>">
          <input type="hidden" name="is_closed" value="<?= $s['is_closed'] ?>">
          <button class="btn <?= $s['is_closed'] ? 'btn-gold' : 'btn-danger-outline' ?>">
            <?= $s['is_closed'] ? '🔓 Ouvrir ce jour' : '🔒 Fermer ce jour' ?>
          </button>
        </form>

        <!-- Recalculer compteur -->
        <form method="POST" action="calendar.php" onsubmit="return confirm('Recalculer le compteur depuis la base de données ?')">
          <input type="hidden" name="action" value="reset_day">
          <input type="hidden" name="day_date" value="<?= $s['day_date'] ?>">
          <button class="btn btn-outline" style="font-size:.72rem">🔄 Recalculer</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>

  </main>
</div>
</body>
</html>
