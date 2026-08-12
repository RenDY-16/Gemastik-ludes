<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_role('pembeli');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('katalog.php'));
    exit;
}

$produk_id = (int)($_POST['produk_id'] ?? 0);
$jumlah    = max(1, (int)($_POST['jumlah'] ?? 1));
$catatan   = trim($_POST['catatan'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM produk WHERE id = :id");
$stmt->execute(['id' => $produk_id]);
$produk = $stmt->fetch();

if (!$produk || $produk['stok_status'] === 'Habis') {
    header('Location: ' . base_url('katalog.php'));
    exit;
}

$total = $produk['harga'] * $jumlah;

$insert = $pdo->prepare("
    INSERT INTO pesanan (pembeli_id, produk_id, jumlah, total_harga, status, catatan)
    VALUES (:pid, :prid, :jml, :total, 'Menunggu', :catatan)
");
$insert->execute([
    'pid'     => $_SESSION['user_id'],
    'prid'    => $produk_id,
    'jml'     => $jumlah,
    'total'   => $total,
    'catatan' => $catatan ?: null,
]);

header('Location: ' . base_url('produk_detail.php?id=' . $produk_id . '&sukses=1'));
exit;
