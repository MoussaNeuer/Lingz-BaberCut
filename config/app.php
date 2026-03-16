<?php
// ============================================================
// config/app.php — Configuration globale
// BASE : http://localhost/lingzbarber/
// ============================================================

define('APP_NAME',      'Lingz Barber Cut');
define('SALON_PHONE',   '+221 78 831 14 30');
define('SALON_WA',      '221788311430');
define('SALON_ADDRESS', 'Keur Massar, Cité Ainoumady, Dakar, Sénégal');
define('BASE_URL',   ''); // Mettre l'URL de production ici, ex: https://monsite.com
define('APP_URL',    BASE_URL);                       // alias rétrocompat
define('SESSION_NAME', 'lingz_admin_session');
define('HASH_COST',    12);

// Jours disponibles
define('AVAILABLE_DAYS', [
    '2026-03-17' => 'Mardi 17 Mars',
    '2026-03-18' => 'Mercredi 18 Mars',
    '2026-03-19' => 'Jeudi 19 Mars',
    '2026-03-20' => 'Vendredi 20 Mars',
    '2026-03-21' => 'Samedi 21 Mars',
]);

define('CLIENT_TYPES', [
    'child' => 'Enfant (- 16 ans)',
    'adult' => 'Adulte (16 ans et +)',
    'vip'   => 'VIP',
]);

define('STATUSES', [
    'pending'   => 'En attente',
    'confirmed' => 'Confirmée',
    'cancelled' => 'Annulée',
    'done'      => 'Terminée',
]);

define('RESERVATION_PREFIX', 'LBC');

// ── Helpers ──────────────────────────────────────────────────

function setSecurityHeaders(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
}

function clean(string $s): string {
    return htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8');
}

function isValidPhone(string $p): bool {
    $p = preg_replace('/\s+/', '', $p);
    return (bool) preg_match('/^(\+?221)?[0-9]{8,9}$/', $p);
}

function generateReservationCode(PDO $pdo): string {
    do {
        $code = RESERVATION_PREFIX . '-' . strtoupper(substr(md5(uniqid('',true)), 0, 6));
        $s = $pdo->prepare("SELECT id FROM reservations WHERE reservation_code=?");
        $s->execute([$code]);
    } while ($s->fetchColumn());
    return $code;
}

function generateCancelToken(): string {
    return bin2hex(random_bytes(32));
}

function jsonResponse(bool $ok, string $msg, array $data = []): void {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $data));
    exit;
}

function requireAdmin(): void {
    session_name(SESSION_NAME);
    session_start();
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function formatPrice(int $p): string {
    return number_format($p, 0, ',', ' ') . ' FCFA';
}

function formatDay(string $date): string {
    return AVAILABLE_DAYS[$date] ?? $date;
}
