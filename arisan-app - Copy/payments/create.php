<?php
/**
 * Record New Payment
 */
$page_title = 'Catat Pembayaran Iuran';
$current_page = 'payments';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Fetch active arisans
$stmt = $db->query("SELECT id, name, fee_amount, period FROM arisan WHERE status = 'Aktif' ORDER BY name ASC");
$active_arisans = $stmt->fetchAll();

// Fetch all active members
$stmt = $db->query("SELECT id, member_code, full_name, phone FROM members WHERE status = 'Aktif' ORDER BY full_name ASC");
$active_members = $stmt->fetchAll();

// Fetch arisan_members map for auto-filtering in JS
$stmt = $db->query("SELECT arisan_id, member_id FROM arisan_members");
$arisan_members_map = $stmt->fetchAll();

$default_arisan_id = (int)($_GET['arisan_id'] ?? ($active_arisans[0]['id'] ?? 0));
$default_member_id = (int)($_GET['member_id'] ?? 0);

$invoice_no = generate_invoice_no();
$payment_date = date('Y-m-d');
$amount = '';
$period_number = 1;
$status = 'Lunas';
$notes = '';
$errors = [];

// If default arisan is set, get its fee amount
foreach ($active_arisans as $a) {
    if ($a['id'] == $default_arisan_id) {
        $amount = (int)$a['fee_amount'];
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $arisan_id = (int)($_POST['arisan_id'] ?? 0);
    $member_id = (int)($_POST['member_id'] ?? 0);
    $amount = (float)str_replace(['Rp', '.', ' ', ','], '', $_POST['amount'] ?? '0');
    $payment_date = trim($_POST['payment_date'] ?? date('Y-m-d'));
    $period_number = max(1, (int)($_POST['period_number'] ?? 1));
    $status = in_array($_POST['status'] ?? '', ['Lunas', 'Belum Lunas']) ? $_POST['status'] : 'Lunas';
    $notes = trim($_POST['notes'] ?? '');

    if ($arisan_id <= 0) {
        $errors[] = 'Pilih program arisan.';
    }
    if ($member_id <= 0) {
        $errors[] = 'Pilih anggota yang membayar.';
    }
    if ($amount <= 0) {
        $errors[] = 'Nominal pembayaran harus lebih besar dari 0.';
    }

    if (empty($errors)) {
        try {
            // Check member & arisan details for logging
            $stmt_m = $db->prepare("SELECT full_name FROM members WHERE id = :id");
            $stmt_m->execute([':id' => $member_id]);
            $m_name = $stmt_m->fetch()['full_name'] ?? 'Anggota';

            $stmt_a = $db->prepare("SELECT name FROM arisan WHERE id = :id");
            $stmt_a->execute([':id' => $arisan_id]);
            $a_name = $stmt_a->fetch()['name'] ?? 'Arisan';

            $stmt = $db->prepare("INSERT INTO payments (invoice_no, arisan_id, member_id, amount, payment_date, period_number, status, notes) 
                                  VALUES (:inv, :aid, :mid, :amount, :pdate, :pnum, :st, :notes)");
            $stmt->execute([
                ':inv'    => $invoice_no,
                ':aid'    => $arisan_id,
                ':mid'    => $member_id,
                ':amount' => $amount,
                ':pdate'  => $payment_date,
                ':pnum'   => $period_number,
                ':st'     => $status,
                ':notes'  => $notes ?: null
            ]);

            log_activity('Payment Recorded', "Mencatat pembayaran $invoice_no dari $m_name untuk $a_name (" . format_rupiah($amount) . " - $status)");
            set_flash('success', "Pembayaran $invoice_no berhasil disimpan! 💸");
            header('Location: ' . base_url('payments/index.php'));
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal mencatat pembayaran: ' . $e->getMessage();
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
        <div class="card-genz-title"><i class="fas fa-money-bill-transfer" style="color: var(--baby-blue-deep);"></i> Form Catat Pembayaran Iuran</div>
        <div class="card-genz-subtitle">Catat tagihan dan iuran anggota arisan</div>
      </div>
      <span class="badge-genz badge-baby-blue"><?= $invoice_no ?></span>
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
        <!-- Program Arisan -->
        <div class="form-group-genz">
          <label class="form-label-genz">Pilih Program Arisan <span class="required">*</span></label>
          <select name="arisan_id" id="arisanSelect" class="form-control-genz" required>
            <option value="">-- Pilih Arisan --</option>
            <?php foreach ($active_arisans as $a): ?>
              <option value="<?= $a['id'] ?>" data-fee="<?= (int)$a['fee_amount'] ?>" <?= $default_arisan_id == $a['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($a['name']) ?> (<?= format_rupiah($a['fee_amount']) ?> / <?= $a['period'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Anggota yang Membayar -->
        <div class="form-group-genz">
          <label class="form-label-genz">Pilih Anggota <span class="required">*</span></label>
          <select name="member_id" id="memberSelect" class="form-control-genz" required>
            <option value="">-- Pilih Anggota --</option>
            <?php foreach ($active_members as $m): ?>
              <option value="<?= $m['id'] ?>" <?= $default_member_id == $m['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($m['full_name']) ?> (<?= htmlspecialchars($m['member_code']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Nominal Pembayaran -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nominal Iuran (Rp) <span class="required">*</span></label>
          <div class="input-with-icon">
            <i class="fas fa-coins"></i>
            <input type="number" name="amount" id="amountInput" class="form-control-genz" placeholder="500000" value="<?= htmlspecialchars($amount) ?>" required min="1000">
          </div>
        </div>

        <!-- Putaran / Periode ke- -->
        <div class="form-group-genz">
          <label class="form-label-genz">Putaran ke- (Bulan / Minggu ke)</label>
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

      <!-- Catatan / Metode Pembayaran -->
      <div class="form-group-genz">
        <label class="form-label-genz">Catatan / Keterangan Pembayaran</label>
        <input type="text" name="notes" class="form-control-genz" placeholder="Contoh: Transfer BCA a/n Salsa, Tunai, atau QRIS ShopeePay" value="<?= htmlspecialchars($notes) ?>">
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; border-top: 1px solid var(--border-soft); padding-top: 20px;">
        <a href="<?= base_url('payments/index.php') ?>" class="btn-genz btn-outline-genz">Batal</a>
        <button type="submit" class="btn-genz btn-primary-genz">
          <i class="fas fa-check"></i> Simpan Transaksi Pembayaran
        </button>
      </div>
    </form>
  </div>
</div>

<script>
// Auto update amount when selecting arisan
document.getElementById('arisanSelect').addEventListener('change', function () {
  const selectedOption = this.options[this.selectedIndex];
  const fee = selectedOption.getAttribute('data-fee');
  const amountInput = document.getElementById('amountInput');
  if (fee && (!amountInput.value || amountInput.value == '0')) {
    amountInput.value = fee;
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
