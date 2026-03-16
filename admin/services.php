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

    if ($action === 'toggle_active') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) { $pdo->prepare("UPDATE services SET is_active=NOT is_active WHERE id=?")->execute([$id]); $message='✓ Service mis à jour.'; }
    }

    if ($action === 'update_price') {
        $id    = (int)($_POST['id'] ?? 0);
        $price = (int)($_POST['price'] ?? 0);
        if ($id > 0 && $price >= 100 && $price <= 99999) {
            $pdo->prepare("UPDATE services SET price=? WHERE id=?")->execute([$price, $id]);
            $message = '✓ Tarif mis à jour.';
        } else { $message='❌ Prix invalide (100–99999 FCFA).'; $msgType='error'; }
    }

    if ($action === 'add_service') {
        $name     = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? '';
        $price    = (int)($_POST['price'] ?? 0);
        $desc     = trim($_POST['description'] ?? '');
        if ($name && in_array($category, ['child','adult','vip']) && $price >= 100) {
            $pdo->prepare("INSERT INTO services (name,category,price,description,is_active,sort_order) VALUES (?,?,?,?,1,99)")
                ->execute([$name, $category, $price, $desc]);
            $message = '✓ Service ajouté.';
        } else { $message='❌ Données invalides.'; $msgType='error'; }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) { $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]); $message='✓ Service supprimé.'; }
    }

    header('Location: services.php?msg='.urlencode($message).'&type='.$msgType);
    exit;
}

if (isset($_GET['msg'])) { $message=clean($_GET['msg']); $msgType=clean($_GET['type']??'success'); }
$services = $pdo->query("SELECT * FROM services ORDER BY category, sort_order, id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Services — Admin Lingz BarberCut</title>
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
.card{background:var(--bg-card);border:1px solid var(--bg-border);border-radius:var(--radius);padding:20px;margin-bottom:20px}
.card-title{font-family:var(--font-ui);font-weight:700;font-size:.95rem;color:var(--white);margin-bottom:16px}
.form-label{font-size:.7rem;font-family:var(--font-ui);font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;display:block;margin-bottom:5px}
.form-input{background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius-sm);padding:8px 10px;color:var(--text);font-size:.9rem;font-family:var(--font-body);outline:none;transition:border-color .2s}
.form-input:focus{border-color:var(--gold)}
.filter-select{background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius-sm);padding:8px 12px;font-size:.84rem;font-family:var(--font-body);color:var(--text);outline:none}
.add-form{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.table-wrap{overflow-x:auto}
.admin-table{width:100%;border-collapse:collapse;font-size:.82rem}
.admin-table th{font-family:var(--font-ui);font-size:.67rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);padding:10px 12px;text-align:left;border-bottom:1px solid var(--bg-border);background:var(--bg-raised);white-space:nowrap}
.admin-table td{padding:10px 12px;border-bottom:1px solid var(--bg-border);color:var(--text-secondary);vertical-align:middle}
.admin-table tr:hover td{background:var(--bg-raised)}
.status-badge{display:inline-flex;padding:4px 10px;border-radius:20px;font-size:.68rem;font-family:var(--font-ui);font-weight:700;letter-spacing:.05em;text-transform:uppercase}
.status-confirmed{background:rgba(39,174,96,.15);color:var(--success)}
.status-cancelled{background:rgba(192,57,43,.15);color:var(--danger)}
.client-badge{display:inline-block;padding:3px 8px;border-radius:4px;font-size:.68rem;font-family:var(--font-ui);font-weight:700;text-transform:uppercase;letter-spacing:.05em}
.client-child{background:rgba(52,152,219,.15);color:#3498DB}
.client-adult{background:rgba(155,89,182,.15);color:#9B59B6}
.client-vip{background:rgba(184,134,11,.15);color:#B8860B}
.act-btn{display:inline-flex;align-items:center;justify-content:center;padding:5px 10px;border-radius:6px;font-size:.75rem;font-weight:700;font-family:var(--font-ui);cursor:pointer;border:none;transition:all .2s;min-height:30px}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:8px 16px;border-radius:var(--radius-sm);font-size:.8rem;font-weight:700;font-family:var(--font-ui);letter-spacing:.05em;text-transform:uppercase;cursor:pointer;border:none;transition:all .2s;min-height:36px;white-space:nowrap}
.btn-gold{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:#000}
.price-form{display:flex;gap:6px;align-items:center}
.price-input{background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius-sm);padding:6px 8px;color:var(--text);font-size:.84rem;width:100px;font-family:var(--font-body);outline:none}
.price-input:focus{border-color:var(--gold)}
@media(max-width:768px){.admin-main{margin-left:0;max-width:100%;padding:16px}}
</style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main class="admin-main">

    <div class="page-header">
      <h1 class="page-title">Services & Tarifs</h1>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $msgType==='error'?'error':'success' ?>"><?= $message ?></div>
    <?php endif; ?>

    <!-- Ajouter un service -->
    <div class="card">
      <div class="card-title">➕ Ajouter un service</div>
      <form method="POST" action="services.php" class="add-form">
        <input type="hidden" name="action" value="add_service">
        <div><label class="form-label">Nom</label><input type="text" name="name" class="form-input" placeholder="Ex: Barbe" required style="width:140px"></div>
        <div>
          <label class="form-label">Catégorie</label>
          <select name="category" class="filter-select">
            <option value="child">Enfant</option>
            <option value="adult">Adulte</option>
            <option value="vip">VIP</option>
          </select>
        </div>
        <div><label class="form-label">Prix (FCFA)</label><input type="number" name="price" class="form-input" placeholder="3000" min="100" max="99999" required style="width:110px"></div>
        <div><label class="form-label">Description</label><input type="text" name="description" class="form-input" placeholder="Optionnel" style="width:180px"></div>
        <button class="btn btn-gold">Ajouter</button>
      </form>
    </div>

    <!-- Liste des services -->
    <div class="card">
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Nom</th><th>Catégorie</th><th>Prix actuel</th><th>Statut</th><th>Modifier prix</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($services as $svc): ?>
            <tr>
              <td style="font-weight:700;color:var(--text)"><?= clean($svc['name']) ?></td>
              <td><span class="client-badge client-<?= $svc['category'] ?>"><?= ['child'=>'Enfant','adult'=>'Adulte','vip'=>'VIP'][$svc['category']] ?></span></td>
              <td style="font-family:var(--font-display);color:var(--gold);font-size:1rem"><?= formatPrice($svc['price']) ?></td>
              <td>
                <span class="status-badge <?= $svc['is_active']?'status-confirmed':'status-cancelled' ?>">
                  <?= $svc['is_active']?'Actif':'Inactif' ?>
                </span>
              </td>
              <td>
                <form method="POST" action="services.php" class="price-form">
                  <input type="hidden" name="action" value="update_price">
                  <input type="hidden" name="id" value="<?= $svc['id'] ?>">
                  <input type="number" name="price" value="<?= $svc['price'] ?>" min="100" max="99999" class="price-input">
                  <button class="act-btn" style="background:var(--gold);color:#000">✓</button>
                </form>
              </td>
              <td>
                <div style="display:flex;gap:5px">
                  <form method="POST" action="services.php" style="display:inline">
                    <input type="hidden" name="action" value="toggle_active">
                    <input type="hidden" name="id" value="<?= $svc['id'] ?>">
                    <button class="act-btn" style="background:var(--bg-raised);color:var(--text);border:1px solid var(--bg-border)" title="<?= $svc['is_active']?'Désactiver':'Activer' ?>">
                      <?= $svc['is_active']?'⏸':'▶' ?>
                    </button>
                  </form>
                  <form method="POST" action="services.php" style="display:inline" onsubmit="return confirm('Supprimer ce service ?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $svc['id'] ?>">
                    <button class="act-btn" style="background:var(--danger);color:#fff" title="Supprimer">🗑</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>
</body>
</html>
