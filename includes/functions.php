<?php
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function logged_in() { return isset($_SESSION['user']); }
function require_login() {
    if (!logged_in()) { header('Location: /re-co/auth/login.php'); exit; }
}
function require_admin() {
    require_login();
    if (!in_array($_SESSION['user']['role'], ['admin','owner'], true)) {
        http_response_code(403); exit('Akses ditolak.');
    }
}
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function cart_count() { return array_sum($_SESSION['cart'] ?? []); }
