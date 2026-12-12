<?php
/**
 * Delete Member Handler
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM members WHERE id = :id");
$stmt->execute([':id' => $id]);
$member = $stmt->fetch();

if (!$member) {
    set_flash('danger', 'Data anggota tidak ditemukan!');
    header('Location: ' . base_url('members/index.php'));
    exit;
}

try {
    // Delete photo if exists
    if (!empty($member['photo'])) {
        $photo_path = __DIR__ . '/../uploads/avatars/' . $member['photo'];
        if (file_exists($photo_path)) {
            @unlink($photo_path);
        }
    }

    $stmt = $db->prepare("DELETE FROM members WHERE id = :id");
    $stmt->execute([':id' => $id]);

    log_activity('Member Deleted', "Menghapus anggota: {$member['full_name']} ({$member['member_code']})");
    set_flash('success', "Anggota {$member['full_name']} berhasil dihapus.");
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menghapus anggota: ' . $e->getMessage());
}

header('Location: ' . base_url('members/index.php'));
exit;
