<?php
/**
 * Delete Arisan Handler
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM arisan WHERE id = :id");
$stmt->execute([':id' => $id]);
$arisan = $stmt->fetch();

if (!$arisan) {
    set_flash('danger', 'Program arisan tidak ditemukan!');
    header('Location: ' . base_url('arisan/index.php'));
    exit;
}

try {
    $stmt = $db->prepare("DELETE FROM arisan WHERE id = :id");
    $stmt->execute([':id' => $id]);

    log_activity('Arisan Deleted', "Menghapus program arisan: {$arisan['name']}");
    set_flash('success', "Program arisan '{$arisan['name']}' berhasil dihapus.");
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menghapus program arisan: ' . $e->getMessage());
}

header('Location: ' . base_url('arisan/index.php'));
exit;
