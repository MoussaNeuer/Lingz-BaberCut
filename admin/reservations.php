<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();
setSecurityHeaders();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    $id     = (int)($_POST['res_id'] ?? 0);
    $action = $_POST['action'];
    if ($id > 0 && in_array($action, ['confirm','cancel','done','delete'])) {
        if ($action === 'delete') {
            $row = $pdo->query("SELECT selected_day, status FROM reservations WHERE id=$id")->fetch();
            if ($row && $row['status']!=='cancelled') $pdo->prepare("UPDATE daily_slots SET current_reservations=GREATEST(current_reservations-1,0) WHERE day_date=?")->execute([$row['selected_day']]);
            $pdo->prepare("DELETE FROM reservations WHERE id=?")->execute([$id]);
        } else {
            $map = ['confirm'=>'confirmed','cancel'=>'cancelled','done'=>'done'];
            $row = $pdo->query("SELECT selected_day,status FROM reservations WHERE id=$id")->fetch();
            if ($row && $action==='cancel' && $row['status']!=='cancelled') $pdo->prepare("UPDATE daily_slots SET current_reservations=GREATEST(current_reservations-1,0) WHERE day_date=?")->execute([$row['selected_day']]);
            $pdo->prepare("UPDATE reservations SET status=? WHERE id=?")->execute([$map[$action],$id]);
        }
        header('Location: reservations.php?'.http_build_query(array_filter(['day'=>$_GET['day']??'','type'=>$_GET['type']??'','status'=>$_GET['status']??''])));
        exit;
    }
}

$fDay=$_GET['day']??''; $fType=$_GET['type']??''; $fStatus=$_GET['status']??'';
$where=[]; $params=[];
if ($fDay    && array_key_exists($fDay,AVAILABLE_DAYS)) { $where[]='selected_day=?'; $params[]=$fDay; }
if ($fType   && in_array($fType,['child','adult','vip']))  { $where[]='client_type=?'; $params[]=$fType; }
if ($fStatus && array_key_exists($fStatus,STATUSES))       { $where[]='status=?';      $params[]=$fStatus; }
$sql  = "SELECT * FROM reservations".($where?' WHERE '.implode(' AND ',$where):'')." ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$reservations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Réservations — Admin Lingz BarberCut</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&family=Cormorant+Garamond:wght@400;600&display=swap');
:root{--gold:#C9913A;--gold-light:#E8C06A;--gold-dark:#8B6020;--bg:#0A0A0A;--bg-card:#111;--bg-raised:#181818;--bg-border:#252525;--text:#F0EDE8;--text-muted:#7A7570;--text-secondary:#B0AAA2;--white:#fff;--danger:#C0392B;--success:#27AE60;--warning:#F39C12;--radius:12px;--radius-sm:8px;--font-display:'Cormorant Garamond',serif;--font-ui:'Syne',sans-serif;--font-body:'DM Sans',sans-serif}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh}
.admin-layout{display:flex;min-height:100vh}
.admin-main{flex:1;margin-left:220px;padding:24px;max-width:calc(100% - 220px)}
.page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--bg-border)}
.page-title{font-family:var(--font-display);font-size:1.8rem;font-weight:400;color:var(--white)}
.filter-bar{background:var(--bg-card);border:1px solid var(--bg-border);border-radius:var(--radius);padding:14px;margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.filter-select{background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius-sm);padding:8px 12px;font-size:.84rem;font-family:var(--font-body);color:var(--text);outline:none;cursor:pointer}
.filter-select:focus{border-color:var(--gold)}
.card{background:var(--bg-card);border:1px solid var(--bg-border);border-radius:var(--radius);padding:20px}
.table-wrap{overflow-x:auto}
.admin-table{width:100%;border-collapse:collapse;font-size:.82rem}
.admin-table th{font-family:var(--font-ui);font-size:.67rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);padding:10px 12px;text-align:left;border-bottom:1px solid var(--bg-border);background:var(--bg-raised);white-space:nowrap}
.admin-table td{padding:10px 12px;border-bottom:1px solid var(--bg-border);color:var(--text-secondary);vertical-align:middle}
.admin-table tr:hover td{background:var(--bg-raised)}
.status-badge{display:inline-flex;padding:4px 10px;border-radius:20px;font-size:.68rem;font-family:var(--font-ui);font-weight:700;letter-spacing:.05em;text-transform:uppercase;white-space:nowrap}
.status-pending{background:rgba(243,156,18,.15);color:var(--warning)}
.status-confirmed{background:rgba(39,174,96,.15);color:var(--success)}
.status-cancelled{background:rgba(192,57,43,.15);color:var(--danger)}
.status-done{background:rgba(122,117,112,.15);color:var(--text-muted)}
.client-badge{display:inline-block;padding:3px 8px;border-radius:4px;font-size:.68rem;font-family:var(--font-ui);font-weight:700;text-transform:uppercase;letter-spacing:.05em}
.client-child{background:rgba(52,152,219,.15);color:#3498DB}
.client-adult{background:rgba(155,89,182,.15);color:#9B59B6}
.client-vip{background:rgba(184,134,11,.15);color:#B8860B}
.act-btn{display:inline-flex;align-items:center;justify-content:center;padding:5px 10px;border-radius:6px;font-size:.75rem;font-weight:700;font-family:var(--font-ui);cursor:pointer;border:none;transition:all .2s;min-height:30px}
.empty-state{text-align:center;padding:48px 20px;color:var(--text-muted)}
@media(max-width:768px){.admin-main{margin-left:0;max-width:100%;padding:16px}}
</style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main class="admin-main">

    <div class="page-header">
      <h1 class="page-title">Réservations</h1>
      <span style="font-size:.85rem;font-family:var(--font-ui);font-weight:700;color:var(--gold)"><?= count($reservations) ?> résultat(s)</span>
    </div>

    <!-- Filtres — action="" = POST vers la même page -->
    <form method="GET" action="reservations.php" class="filter-bar">
      <select name="day" class="filter-select" onchange="this.form.submit()">
        <option value="">Tous les jours</option>
        <?php foreach(AVAILABLE_DAYS as $date=>$label): ?>
        <option value="<?= $date ?>" <?= $fDay===$date?'selected':'' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
      <select name="type" class="filter-select" onchange="this.form.submit()">
        <option value="">Tous types</option>
        <option value="child" <?= $fType==='child'?'selected':'' ?>>Enfant</option>
        <option value="adult" <?= $fType==='adult'?'selected':'' ?>>Adulte</option>
        <option value="vip"   <?= $fType==='vip'  ?'selected':'' ?>>VIP</option>
      </select>
      <select name="status" class="filter-select" onchange="this.form.submit()">
        <option value="">Tous statuts</option>
        <?php foreach(STATUSES as $k=>$v): ?>
        <option value="<?= $k ?>" <?= $fStatus===$k?'selected':'' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
      <?php if($fDay||$fType||$fStatus): ?>
      <a href="reservations.php" style="font-size:.8rem;color:var(--danger);font-family:var(--font-ui);font-weight:600;text-decoration:none;padding:8px">✕ Réinitialiser</a>
      <?php endif; ?>
    </form>

    <div class="card">
      <?php if(!$reservations): ?>
      <div class="empty-state">📋<br><br>Aucune réservation trouvée.</div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Code</th><th>Nom</th><th>WhatsApp</th><th>Service</th><th>Type</th><th>Jour</th><th>Prix</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach($reservations as $r): ?>
            <tr>
              <td><span style="font-family:var(--font-ui);font-weight:800;font-size:.82rem;color:var(--gold)"><?= clean($r['reservation_code']) ?></span></td>
              <td style="font-weight:600;color:var(--text)"><?= clean($r['full_name']) ?></td>
              <td>
                <a href="https://wa.me/<?= preg_replace('/[^0-9]/','', $r['phone']) ?>" target="_blank"
                   style="color:var(--success);text-decoration:none;font-family:var(--font-ui);font-size:.82rem">📲 <?= clean($r['phone']) ?></a>
              </td>
              <td><?= clean($r['service_name']) ?></td>
              <td><span class="client-badge client-<?= $r['client_type'] ?>"><?= ['child'=>'Enfant','adult'=>'Adulte','vip'=>'VIP'][$r['client_type']]??$r['client_type'] ?></span></td>
              <td style="white-space:nowrap;font-size:.82rem"><?= formatDay($r['selected_day']) ?></td>
              <td style="font-family:var(--font-display);color:var(--gold)"><?= formatPrice($r['price']) ?></td>
              <td><span class="status-badge status-<?= $r['status'] ?>"><?= STATUSES[$r['status']]??$r['status'] ?></span></td>
              <td style="font-size:.75rem;color:var(--text-muted);white-space:nowrap"><?= date('d/m H:i',strtotime($r['created_at'])) ?></td>
              <td>
                <div style="display:flex;gap:4px;flex-wrap:wrap">
                  <?php if($r['status']==='pending'): ?>
                  <form method="POST" action="reservations.php" style="display:inline">
                    <input type="hidden" name="res_id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="action" value="confirm">
                    <button class="act-btn" style="background:var(--success);color:#fff" title="Confirmer">✓</button>
                  </form>
                  <?php endif; ?>
                  <?php if(!in_array($r['status'],['cancelled','done'])): ?>
                  <form method="POST" action="reservations.php" style="display:inline">
                    <input type="hidden" name="res_id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="action" value="done">
                    <button class="act-btn" style="background:var(--text-muted);color:#fff" title="Terminer">✔✔</button>
                  </form>
                  <form method="POST" action="reservations.php" style="display:inline">
                    <input type="hidden" name="res_id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button class="act-btn" style="background:var(--warning);color:#000" title="Annuler">✕</button>
                  </form>
                  <?php endif; ?>
                  <form method="POST" action="reservations.php" style="display:inline" onsubmit="return confirm('Supprimer définitivement ?')">
                    <input type="hidden" name="res_id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <button class="act-btn" style="background:var(--danger);color:#fff" title="Supprimer">🗑</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

  </main>
</div>
</body>
</html>
