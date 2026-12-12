<?php
/**
 * Delete Payment Handler
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT invoice_no, amount FROM payments WHERE id = :id");
$stmt->execute([':id' => $id]);
$pay = $stmt->fetch();

if (!$pay) {
    set_flash('danger', 'Transaksi pembayaran tidak ditemukan!');
    header('Location: ' . base_url('payments/index.php'));
    exit;
}

try {
    $stmt = $db->prepare("DELETE FROM payments WHERE id = :id");
    $stmt->execute([':id' => $id]);

    log_activity('Payment Deleted', "Menghapus transaksi {$pay['invoice_no']} (" . format_rupiah($pay['amount']) . ")");
    set_flash('success', "Transaksi {$pay['invoice_no']} berhasil dihapus.");
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menghapus pembayaran: ' . $e->getMessage());
}

header('Location: ' . base_url('payments/index.php'));
exit;
