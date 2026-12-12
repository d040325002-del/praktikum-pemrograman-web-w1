<?php
/**
 * Edit Payment
 */
$page_title = 'Edit Pembayaran';
$current_page = 'payments';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT p.*, m.full_name, m.member_code, a.name as arisan_name 
                      FROM payments p 
                      JOIN members m ON p.member_id = m.id 
                      JOIN arisan a ON p.arisan_id = a.id 
                      WHERE p.id = :id");
$stmt->execute([':id' => $id]);
$payment = $stmt->fetch();

if (!$payment) {
    set_flash('danger', 'Transaksi pembayaran tidak ditemukan!');
    header('Location: ' . base_url('payments/index.php'));
    exit;
}

$errors = [];
$amount = $payment['amount'];
$payment_date = $payment['payment_date'];
$period_number = $payment['period_number'];
$status = $payment['status'];
$notes = $payment['notes'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)str_replace(['Rp', '.', ' ', ','], '', $_POST['amount'] ?? '0');
    $payment_date = trim($_POST['payment_date'] ?? $payment['payment_date']);
    $period_number = max(1, (int)($_POST['period_number'] ?? 1));
    $status = in_array($_POST['status'] ?? '', ['Lunas', 'Belum Lunas']) ? $_POST['status'] : 'Lunas';
    $notes = trim($_POST['notes'] ?? '');

    if ($amount <= 0) {
        $errors[] = 'Nominal pembayaran harus lebih besar dari 0.';
    }

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("UPDATE payments SET 
                                  amount = :amount, 
                                  payment_date = :pdate, 
                                  period_number = :pnum, 
                                  status = :st, 
                                  notes = :notes 
                                  WHERE id = :id");
            $stmt->execute([
                ':amount' => $amount,
                ':pdate'  => $payment_date,
                ':pnum'   => $period_number,
                ':st'     => $status,
                ':notes'  => $notes ?: null,
                ':id'     => $id
            ]);

            log_activity('Payment Updated', "Memperbarui invoice {$payment['invoice_no']} ({$payment['full_name']} - $status)");
            set_flash('success', "Data pembayaran {$payment['invoice_no']} berhasil diperbarui! ✨");
            header('Location: ' . base_url('payments/index.php'));
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan perubahan: ' . $e->getMessage();
        }
    }
}
?>

<div style="max-width: 800px; margin: 0 auto;">
  <div style="margin-bottom: 20px;">
    <a href="<?= base_url('payments/index.php') ?>" class="btn-genz btn-outline-genz btn-sm-genz">
      <i class="fas fa-arrow-left"></i> Kembali ke Daftar Pembayaran
    </a>
  </div>

  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-pen-to-square" style="color: var(--baby-blue-deep);"></i> Edit Transaksi Pembayaran</div>
        <div class="card-genz-subtitle">Invoice: <?= htmlspecialchars($payment['invoice_no']) ?> &bull; <?= htmlspecialchars($payment['full_name']) ?></div>
      </div>
      <span class="badge-genz badge-baby-blue"><?= htmlspecialchars($payment['invoice_no']) ?></span>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert-genz alert-danger-genz">
        <i class="fas fa-exclamation-triangle"></i>
        <div>
          <ul style="margin: 0; padding-left: 18px;">
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <!-- Program Arisan (Readonly) -->
        <div class="form-group-genz">
          <label class="form-label-genz">Program Arisan</label>
          <input type="text" class="form-control-genz" value="<?= htmlspecialchars($payment['arisan_name']) ?>" readonly style="background: var(--bg-page);">
        </div>

        <!-- Anggota (Readonly) -->
        <div class="form-group-genz">
          <label class="form-label-genz">Anggota</label>
          <input type="text" class="form-control-genz" value="<?= htmlspecialchars($payment['full_name']) ?> (<?= htmlspecialchars($payment['member_code']) ?>)" readonly style="background: var(--bg-page);">
        </div>

        <!-- Nominal -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nominal Iuran (Rp) <span class="required">*</span></label>
          <div class="input-with-icon">
            <i class="fas fa-coins"></i>
            <input type="number" name="amount" class="form-control-genz" value="<?= (int)$amount ?>" required min="1000">
          </div>
        </div>

        <!-- Putaran ke- -->
        <div class="form-group-genz">
          <label class="form-label-genz">Putaran ke-</label>
          <input type="number" name="period_number" class="form-control-genz" value="<?= $period_number ?>" min="1" required>
        </div>

        <!-- Tanggal Pembayaran -->
        <div class="form-group-genz">
          <label class="form-label-genz">Tanggal Pembayaran <span class="required">*</span></label>
          <input type="date" name="payment_date" class="form-control-genz" value="<?= htmlspecialchars($payment_date) ?>" required>
        </div>

        <!-- Status Pembayaran -->
        <div class="form-group-genz">
          <label class="form-label-genz">Status Pembayaran <span class="required">*</span></label>
          <select name="status" class="form-control-genz">
            <option value="Lunas" <?= $status === 'Lunas' ? 'selected' : '' ?>>Lunas (Sudah Diterima)</option>
            <option value="Belum Lunas" <?= $status === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas (Tertunda)</option>
          </select>
        </div>
      </div>

      <!-- Catatan -->
      <div class="form-group-genz">
        <label class="form-label-genz">Catatan / Keterangan Pembayaran</label>
        <input type="text" name="notes" class="form-control-genz" value="<?= htmlspecialchars($notes ?? '') ?>">
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; border-top: 1px solid var(--border-soft); padding-top: 20px;">
        <a href="<?= base_url('payments/index.php') ?>" class="btn-genz btn-outline-genz">Batal</a>
        <button type="submit" class="btn-genz btn-primary-genz">
          <i class="fas fa-save"></i> Perbarui Pembayaran
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
