<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();
setSecurityHeaders();
$pdo = getDB();

$stats = $pdo->query("SELECT COUNT(*) as total, SUM(CASE WHEN status!='cancelled' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN client_type='child' AND status!='cancelled' THEN 1 ELSE 0 END) as children, SUM(CASE WHEN client_type='adult' AND status!='cancelled' THEN 1 ELSE 0 END) as adults, SUM(CASE WHEN client_type='vip' AND status!='cancelled' THEN 1 ELSE 0 END) as vips, SUM(CASE WHEN status IN ('confirmed','done') THEN price ELSE 0 END) as revenue FROM reservations")->fetch();

$dayStats = $pdo->query("SELECT ds.day_label, ds.day_date, ds.max_reservations, ds.current_reservations, ds.is_closed, COUNT(r.id) as res_count FROM daily_slots ds LEFT JOIN reservations r ON r.selected_day=ds.day_date AND r.status!='cancelled' GROUP BY ds.id ORDER BY ds.day_date")->fetchAll();

$recent = $pdo->query("SELECT * FROM reservations ORDER BY created_at DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Dashboard — Lingz BarberCut Admin</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');
:root{--gold:#C9913A;--gold-light:#E8C06A;--gold-dark:#8B6020;--bg:#0A0A0A;--bg-card:#111;--bg-raised:#181818;--bg-border:#252525;--text:#F0EDE8;--text-muted:#7A7570;--text-secondary:#B0AAA2;--white:#fff;--danger:#C0392B;--success:#27AE60;--warning:#F39C12;--radius:12px;--radius-sm:8px;--font-display:'Cormorant Garamond',serif;--font-ui:'Syne',sans-serif;--font-body:'DM Sans',sans-serif}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh}
.admin-layout{display:flex;min-height:100vh}
.admin-main{flex:1;margin-left:220px;padding:24px;max-width:calc(100% - 220px)}
.page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;padding-bottom:16px;border-bottom:1px solid var(--bg-border)}
.page-title{font-family:var(--font-display);font-size:1.8rem;font-weight:400;color:var(--white)}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}
.stat-card{background:var(--bg-card);border:1px solid var(--bg-border);border-radius:var(--radius);padding:20px}
.stat-card.gold{border-color:var(--gold-dark);background:linear-gradient(135deg,rgba(201,145,58,.05),var(--bg-card))}
.stat-num{font-family:var(--font-display);font-size:2rem;font-weight:600;color:var(--gold);display:block}
.stat-label{font-size:.72rem;font-family:var(--font-ui);font-weight:600;letter-spacing:.08em;color:var(--text-muted);text-transform:uppercase;margin-top:4px}
.card{background:var(--bg-card);border:1px solid var(--bg-border);border-radius:var(--radius);padding:20px;margin-bottom:20px}
.card-title{font-family:var(--font-ui);font-weight:700;font-size:1rem;color:var(--white);margin-bottom:16px}
.flex-between{display:flex;align-items:center;justify-content:space-between}
.day-badge{display:inline-block;padding:3px 8px;border-radius:12px;font-size:.68rem;font-family:var(--font-ui);font-weight:700;letter-spacing:.06em;text-transform:uppercase}
.badge-full{background:rgba(192,57,43,.15);color:var(--danger)}
.badge-closed{background:rgba(122,117,112,.15);color:var(--text-muted)}
.table-wrap{overflow-x:auto}
.admin-table{width:100%;border-collapse:collapse;font-size:.84rem}
.admin-table th{font-family:var(--font-ui);font-size:.68rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);padding:10px 14px;text-align:left;border-bottom:1px solid var(--bg-border);background:var(--bg-raised);white-space:nowrap}
.admin-table td{padding:10px 14px;border-bottom:1px solid var(--bg-border);color:var(--text-secondary);vertical-align:middle}
.admin-table tr:hover td{background:var(--bg-raised)}
.status-badge{display:inline-flex;padding:4px 10px;border-radius:20px;font-size:.7rem;font-family:var(--font-ui);font-weight:700;letter-spacing:.05em;text-transform:uppercase;white-space:nowrap}
.status-pending{background:rgba(243,156,18,.15);color:var(--warning)}
.status-confirmed{background:rgba(39,174,96,.15);color:var(--success)}
.status-cancelled{background:rgba(192,57,43,.15);color:var(--danger)}
.status-done{background:rgba(122,117,112,.15);color:var(--text-muted)}
.client-badge{display:inline-block;padding:3px 8px;border-radius:4px;font-size:.68rem;font-family:var(--font-ui);font-weight:700;text-transform:uppercase;letter-spacing:.05em}
.client-child{background:rgba(52,152,219,.15);color:#3498DB}
.client-adult{background:rgba(155,89,182,.15);color:#9B59B6}
.client-vip{background:rgba(184,134,11,.15);color:#B8860B}
@media(max-width:768px){.admin-main{margin-left:0;max-width:100%;padding:16px}.stats-grid{grid-template-columns:repeat(2,1fr)}}
</style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main class="admin-main">

    <div class="page-header">
      <h1 class="page-title">Dashboard</h1>
      <span style="font-size:.8rem;color:var(--text-muted)"><?= date('d/m/Y H:i') ?></span>
    </div>

    <div class="stats-grid">
      <div class="stat-card"><span class="stat-num"><?= $stats['total'] ?></span><div class="stat-label">Total Réservations</div></div>
      <div class="stat-card"><span class="stat-num"><?= $stats['active'] ?></span><div class="stat-label">Actives</div></div>
      <div class="stat-card"><span class="stat-num"><?= $stats['vips'] ?></span><div class="stat-label">Clients VIP</div></div>
      <div class="stat-card gold"><span class="stat-num"><?= number_format((int)$stats['revenue'],0,',',' ') ?></span><div class="stat-label">FCFA Estimés</div></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px">
      <div class="stat-card"><span class="stat-num"><?= $stats['children'] ?></span><div class="stat-label">👦 Enfants</div></div>
      <div class="stat-card"><span class="stat-num"><?= $stats['adults'] ?></span><div class="stat-label">🧔 Adultes</div></div>
    </div>

    <div class="card">
      <div class="card-title">📅 Capacité par jour</div>
      <?php foreach($dayStats as $d):
        $pct = $d['max_reservations']>0 ? ($d['current_reservations']/$d['max_reservations']*100) : 0;
        $clr = $pct>=100?'var(--danger)':($pct>=70?'var(--warning)':'var(--success)');
      ?>
      <div style="margin-bottom:14px">
        <div class="flex-between" style="margin-bottom:6px">
          <span style="font-family:var(--font-ui);font-weight:600;font-size:.85rem;color:var(--text)"><?= clean($d['day_label']) ?></span>
          <span style="font-size:.78rem;color:var(--text-muted)"><?= $d['current_reservations'] ?>/<?= $d['max_reservations'] ?></span>
        </div>
        <div style="height:7px;background:var(--bg-raised);border-radius:4px;overflow:hidden">
          <div style="height:100%;width:<?= min($pct,100) ?>%;background:<?= $clr ?>;border-radius:4px"></div>
        </div>
        <?php if($d['is_closed']): ?><span class="day-badge badge-closed" style="margin-top:4px">Fermé</span>
        <?php elseif($pct>=100): ?><span class="day-badge badge-full" style="margin-top:4px">Complet</span>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="flex-between" style="margin-bottom:16px">
        <div class="card-title" style="margin:0">Dernières réservations</div>
        <!-- Lien relatif depuis admin/ -->
        <a href="reservations.php" style="font-size:.8rem;color:var(--gold);font-family:var(--font-ui);font-weight:600;text-decoration:none">Tout voir →</a>
      </div>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Code</th><th>Nom</th><th>Service</th><th>Jour</th><th>Type</th><th>Statut</th></tr></thead>
          <tbody>
            <?php foreach($recent as $r): ?>
            <tr>
              <td><span style="font-family:var(--font-ui);font-weight:800;font-size:.82rem;color:var(--gold)"><?= clean($r['reservation_code']) ?></span></td>
              <td><?= clean($r['full_name']) ?></td>
              <td><?= clean($r['service_name']) ?></td>
              <td style="white-space:nowrap;font-size:.82rem"><?= formatDay($r['selected_day']) ?></td>
              <td><span class="client-badge client-<?= $r['client_type'] ?>"><?= ['child'=>'Enfant','adult'=>'Adulte','vip'=>'VIP'][$r['client_type']]??$r['client_type'] ?></span></td>
              <td><span class="status-badge status-<?= $r['status'] ?>"><?= STATUSES[$r['status']]??$r['status'] ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php if(!$recent): ?>
            <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-muted)">Aucune réservation pour l'instant.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>
</body>
</html>
