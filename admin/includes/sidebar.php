<?php
// admin/includes/sidebar.php
// Tous les liens utilisent des chemins RELATIFS au dossier admin/
$current = basename($_SERVER['PHP_SELF']);
?>
<style>
.admin-sidebar{width:220px;background:#111;border-right:1px solid #252525;padding:20px 0;position:fixed;top:0;bottom:0;left:0;overflow-y:auto;z-index:50}
.admin-sidebar .logo{display:flex;align-items:center;gap:10px;text-decoration:none;padding:0 20px 16px}
.admin-sidebar .logo-icon{width:32px;height:32px;background:linear-gradient(135deg,#8B6020,#C9913A);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px}
.admin-sidebar .logo-text{font-family:'Syne',sans-serif;font-weight:800;font-size:.95rem;color:#F0EDE8}
.admin-sidebar .logo-text span{color:#C9913A}
.nav-section{padding:12px 20px 6px;font-size:.65rem;font-family:'Syne',sans-serif;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:#7A7570}
.nav-item{display:flex;align-items:center;gap:10px;padding:11px 20px;font-family:'Syne',sans-serif;font-size:.84rem;font-weight:600;color:#7A7570;text-decoration:none;transition:all .2s;border-left:3px solid transparent}
.nav-item:hover{color:#F0EDE8;background:#181818}
.nav-item.active{color:#C9913A;background:rgba(201,145,58,.06);border-left-color:#C9913A}
.sidebar-footer{padding:16px 20px;border-top:1px solid #252525;position:absolute;bottom:0;left:0;right:0;background:#111}
</style>

<aside class="admin-sidebar">
  <div>
    <!-- Logo — lien vers le site public, relatif depuis admin/ -->
    <a href="../index.php" class="logo">
      <div class="logo-icon">✂️</div>
      <span class="logo-text">Lingz <span>BC</span></span>
    </a>
    <div style="padding:0 20px 12px;font-size:.7rem;font-family:'Syne',sans-serif;font-weight:600;letter-spacing:.1em;color:#7A7570;text-transform:uppercase;border-bottom:1px solid #252525">Admin Panel</div>
  </div>

  <nav style="margin-top:8px">
    <div class="nav-section">Général</div>
    <a href="dashboard.php"    class="nav-item <?= $current==='dashboard.php'    ?'active':'' ?>">📊 Dashboard</a>
    <a href="reservations.php" class="nav-item <?= $current==='reservations.php' ?'active':'' ?>">📋 Réservations</a>

    <div class="nav-section" style="margin-top:8px">Gestion</div>
    <a href="calendar.php"     class="nav-item <?= $current==='calendar.php'     ?'active':'' ?>">📅 Calendrier</a>
    <a href="services.php"     class="nav-item <?= $current==='services.php'     ?'active':'' ?>">✂️ Services</a>
    <a href="settings.php"     class="nav-item <?= $current==='settings.php'     ?'active':'' ?>">⚙️ Paramètres</a>

    <div class="nav-section" style="margin-top:8px">Compte</div>
    <a href="../index.php" target="_blank" class="nav-item">🔗 Voir le site</a>
    <a href="logout.php" class="nav-item" style="color:#C0392B">🚪 Déconnexion</a>
  </nav>

  <div class="sidebar-footer">
    <div style="font-size:.72rem;font-family:'Syne',sans-serif;font-weight:600;color:#7A7570">Connecté en tant que</div>
    <div style="font-size:.85rem;font-family:'Syne',sans-serif;font-weight:700;color:#C9913A;margin-top:2px">
      <?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin', ENT_QUOTES) ?>
    </div>
  </div>
</aside>
