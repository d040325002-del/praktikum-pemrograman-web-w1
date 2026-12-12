<?php
/**
 * Import Data from Excel / CSV
 * Supports Members and Payments Import with validation and error row reporting
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$db = get_db();
$target = $_GET['target'] ?? 'members';
if (!in_array($target, ['members', 'payments'])) {
    $target = 'members';
}

// 1. Template Download Handler
if (isset($_GET['action']) && $_GET['action'] === 'download_template') {
    if ($target === 'members') {
        $filename = 'Template_Import_Anggota.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        // UTF-8 BOM for Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($output, ['Nama Lengkap', 'Username', 'Nomor HP', 'Email', 'Alamat', 'Tanggal Bergabung (YYYY-MM-DD)', 'Status (Aktif/Nonaktif)']);
        fputcsv($output, ['Aura Cindy', 'aura_c', '081234567899', 'aura@gmail.com', 'Jl. Sudirman No. 10, Jakarta', date('Y-m-d'), 'Aktif']);
        fputcsv($output, ['Bagas Pratama', 'bagas_p', '085711223344', 'bagas@yahoo.com', 'Jl. Merdeka No. 5, Bandung', date('Y-m-d'), 'Aktif']);
        fclose($output);
        exit;
    } else {
        $filename = 'Template_Import_Pembayaran.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($output, ['Kode Anggota', 'Nama Arisan', 'Nominal Pembayaran', 'Tanggal Bayar (YYYY-MM-DD)', 'Putaran ke', 'Status (Lunas/Belum Lunas)', 'Catatan']);
        fputcsv($output, ['MBR-001', 'Arisan Glow Up Gen Z', '500000', date('Y-m-d'), '1', 'Lunas', 'Transfer BCA']);
        fputcsv($output, ['MBR-002', 'Arisan Glow Up Gen Z', '500000', date('Y-m-d'), '1', 'Belum Lunas', 'Reminder WA']);
        fclose($output);
        exit;
    }
}

$page_title = 'Import Excel - ' . ($target === 'members' ? 'Anggota' : 'Pembayaran');
$current_page = $target === 'members' ? 'members' : 'payments';

require_once __DIR__ . '/../includes/header.php';

$success_count = 0;
$failed_rows = [];
$is_processed = false;

// 2. Handle Upload & Import Process
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_excel'])) {
    $file = $_FILES['file_excel'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        set_flash('danger', 'Terjadi kesalahan saat mengunggah file.');
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['csv', 'txt', 'xls', 'xlsx'];

        if (!in_array($ext, $allowed)) {
            set_flash('danger', 'Format file tidak didukung. Harap unggah file CSV atau Excel (.csv, .xls, .xlsx).');
        } else {
            $handle = fopen($file['tmp_name'], 'r');
            if ($handle === false) {
                set_flash('danger', 'Gagal membuka file.');
            } else {
                $is_processed = true;
                $row_idx = 1;
                // Skip Header row
                $header = fgetcsv($handle, 1000, ',');

                // Remove BOM if present in first column header
                if (!empty($header[0])) {
                    $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
                }

                if ($target === 'members') {
                    // IMPORT MEMBERS
                    while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                        $row_idx++;
                        // Skip empty rows
                        if (empty(array_filter($row))) continue;

                        $full_name = trim($row[0] ?? '');
                        $username  = trim($row[1] ?? '');
                        $phone     = trim($row[2] ?? '');
                        $email     = trim($row[3] ?? '');
                        $address   = trim($row[4] ?? '');
                        $join_date = trim($row[5] ?? date('Y-m-d'));
                        $status    = in_array(trim($row[6] ?? ''), ['Aktif', 'Nonaktif']) ? trim($row[6]) : 'Aktif';

                        // Validation
                        if (empty($full_name)) {
                            $failed_rows[] = ['row' => $row_idx, 'data' => implode(', ', $row), 'reason' => 'Nama lengkap tidak boleh kosong'];
                            continue;
                        }
                        if (empty($phone)) {
                            $failed_rows[] = ['row' => $row_idx, 'data' => $full_name, 'reason' => 'Nomor HP tidak boleh kosong'];
                            continue;
                        }

                        // Auto generate member code
                        $member_code = generate_member_code();

                        try {
                            $stmt = $db->prepare("INSERT INTO members (member_code, full_name, username, phone, email, address, join_date, status) 
                                                  VALUES (:code, :name, :uname, :phone, :email, :addr, :jdate, :st)");
                            $stmt->execute([
                                ':code'  => $member_code,
                                ':name'  => $full_name,
                                ':uname' => $username ?: null,
                                ':phone' => $phone,
                                ':email' => $email ?: null,
                                ':addr'  => $address ?: null,
                                ':jdate' => $join_date,
                                ':st'    => $status
                            ]);
                            $success_count++;
                        } catch (PDOException $e) {
                            $failed_rows[] = ['row' => $row_idx, 'data' => $full_name, 'reason' => 'Gagal simpan: ' . $e->getMessage()];
                        }
                    }
                    log_activity('Import Excel', "Import Anggota: $success_count berhasil, " . count($failed_rows) . " gagal.");

                } else {
                    // IMPORT PAYMENTS
                    while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                        $row_idx++;
                        if (empty(array_filter($row))) continue;

                        $member_code_in = trim($row[0] ?? '');
                        $arisan_name_in = trim($row[1] ?? '');
                        $amount         = (float)str_replace(['Rp', '.', ' ', ','], '', $row[2] ?? '0');
                        $payment_date   = trim($row[3] ?? date('Y-m-d'));
                        $period_number  = max(1, (int)($row[4] ?? 1));
                        $status         = in_array(trim($row[5] ?? ''), ['Lunas', 'Belum Lunas']) ? trim($row[5]) : 'Lunas';
                        $notes          = trim($row[6] ?? '');

                        // Validate Member
                        $stmt_m = $db->prepare("SELECT id FROM members WHERE member_code = :c OR full_name LIKE :n LIMIT 1");
                        $stmt_m->execute([':c' => $member_code_in, ':n' => "%$member_code_in%"]);
                        $mem = $stmt_m->fetch();
                        if (!$mem) {
                            $failed_rows[] = ['row' => $row_idx, 'data' => "Anggota: $member_code_in", 'reason' => 'Anggota tidak ditemukan di database'];
                            continue;
                        }

                        // Validate Arisan
                        $stmt_a = $db->prepare("SELECT id FROM arisan WHERE name LIKE :n LIMIT 1");
                        $stmt_a->execute([':n' => "%$arisan_name_in%"]);
                        $ar = $stmt_a->fetch();
                        if (!$ar) {
                            $failed_rows[] = ['row' => $row_idx, 'data' => "Arisan: $arisan_name_in", 'reason' => 'Program arisan tidak ditemukan'];
                            continue;
                        }

                        if ($amount <= 0) {
                            $failed_rows[] = ['row' => $row_idx, 'data' => "Nominal: $amount", 'reason' => 'Nominal harus lebih besar dari 0'];
                            continue;
                        }

                        $invoice_no = generate_invoice_no();

                        try {
                            $stmt_ins = $db->prepare("INSERT INTO payments (invoice_no, arisan_id, member_id, amount, payment_date, period_number, status, notes) 
                                                      VALUES (:inv, :aid, :mid, :amount, :pdate, :pnum, :st, :notes)");
                            $stmt_ins->execute([
                                ':inv'    => $invoice_no,
                                ':aid'    => $ar['id'],
                                ':mid'    => $mem['id'],
                                ':amount' => $amount,
                                ':pdate'  => $payment_date,
                                ':pnum'   => $period_number,
                                ':st'     => $status,
                                ':notes'  => $notes ?: 'Import Excel'
                            ]);
                            $success_count++;
                        } catch (PDOException $e) {
                            $failed_rows[] = ['row' => $row_idx, 'data' => $invoice_no, 'reason' => 'Gagal simpan: ' . $e->getMessage()];
                        }
                    }
                    log_activity('Import Excel', "Import Pembayaran: $success_count berhasil, " . count($failed_rows) . " gagal.");
                }

                fclose($handle);
            }
        }
    }
}
?>

<div style="max-width: 860px; margin: 0 auto;">
  <!-- Back Button -->
  <div style="margin-bottom: 20px;">
    <a href="<?= base_url($target === 'members' ? 'members/index.php' : 'payments/index.php') ?>" class="btn-genz btn-outline-genz btn-sm-genz">
      <i class="fas fa-arrow-left"></i> Kembali ke <?= $target === 'members' ? 'Daftar Anggota' : 'Daftar Pembayaran' ?>
    </a>
  </div>

  <!-- Switch Target Toggle -->
  <div style="display: flex; gap: 8px; margin-bottom: 20px;">
    <a href="<?= base_url('import/excel.php?target=members') ?>" class="btn-genz <?= $target === 'members' ? 'btn-primary-genz' : 'btn-outline-genz' ?>">
      <i class="fas fa-users"></i> Import Data Anggota
    </a>
    <a href="<?= base_url('import/excel.php?target=payments') ?>" class="btn-genz <?= $target === 'payments' ? 'btn-primary-genz' : 'btn-outline-genz' ?>">
      <i class="fas fa-receipt"></i> Import Data Pembayaran
    </a>
  </div>

  <!-- Result Banner if Processed -->
  <?php if ($is_processed): ?>
    <div class="card-genz" style="margin-bottom: 24px; border-left: 6px solid <?= count($failed_rows) === 0 ? 'var(--success)' : 'var(--warning)' ?>;">
      <h3 style="font-size: 17px; font-weight: 800; color: var(--dark-navy); margin-bottom: 8px;">
        <i class="fas fa-<?= count($failed_rows) === 0 ? 'circle-check' : 'triangle-exclamation' ?>" style="color: <?= count($failed_rows) === 0 ? 'var(--success)' : 'var(--warning)' ?>;"></i>
        Hasil Proses Import
      </h3>
      <p style="font-size: 13.5px; color: var(--navy-muted);">
        <strong><?= $success_count ?></strong> baris data berhasil diimpor ke sistem.
        <?php if (!empty($failed_rows)): ?>
          <span style="color: var(--danger); font-weight: 700;">(<?= count($failed_rows) ?> baris bermasalah)</span>
        <?php endif; ?>
      </p>

      <?php if (!empty($failed_rows)): ?>
        <div style="margin-top: 16px; border: 1px solid rgba(244, 63, 94, 0.25); background: var(--danger-bg); border-radius: var(--radius-md); padding: 14px;">
          <div style="font-weight: 700; color: var(--danger-text); font-size: 13px; margin-bottom: 8px;">
            ⚠️ Baris yang Gagal / Bermasalah:
          </div>
          <table style="width: 100%; font-size: 12px; border-collapse: collapse;">
            <thead>
              <tr style="text-align: left; border-bottom: 1px solid rgba(244, 63, 94, 0.3);">
                <th style="padding: 4px 8px;">Baris</th>
                <th style="padding: 4px 8px;">Cuplikan Data</th>
                <th style="padding: 4px 8px;">Penyebab Error</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($failed_rows as $fr): ?>
                <tr style="border-bottom: 1px solid rgba(244, 63, 94, 0.15);">
                  <td style="padding: 6px 8px; font-weight: 700;">Baris ke-<?= $fr['row'] ?></td>
                  <td style="padding: 6px 8px;"><?= htmlspecialchars($fr['data']) ?></td>
                  <td style="padding: 6px 8px; color: var(--danger);"><?= htmlspecialchars($fr['reason']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <!-- Upload Form Card -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-file-import" style="color: var(--baby-blue-deep);"></i> Form Import <?= $target === 'members' ? 'Anggota' : 'Pembayaran' ?></div>
        <div class="card-genz-subtitle">Unggah file Excel / CSV sesuai format template resmi</div>
      </div>
      
      <a href="<?= base_url('import/excel.php?target=' . $target . '&action=download_template') ?>" class="btn-genz btn-soft-genz btn-sm-genz" title="Unduh Template CSV">
        <i class="fas fa-download"></i> Unduh Template Contoh (.csv)
      </a>
    </div>

    <!-- Instruction Guide -->
    <div style="background: var(--baby-blue-soft); border: 1px solid var(--baby-blue-border); border-radius: var(--radius-md); padding: 16px; margin-bottom: 24px; font-size: 13px; color: var(--navy-muted);">
      <div style="font-weight: 700; color: var(--baby-blue-deep); margin-bottom: 6px;">💡 Petunjuk Pengisian:</div>
      <ol style="margin: 0; padding-left: 20px; line-height: 1.6;">
        <li>Unduh template file contoh dengan klik tombol <strong>"Unduh Template Contoh"</strong> di atas.</li>
        <li>Buka file di Excel atau Google Sheets, isi data sesuai kolom yang tersedia, dan simpan dalam format <code>.csv</code> atau <code>.xlsx</code>.</li>
        <?php if ($target === 'members'): ?>
          <li>Pastikan <strong>Nama Lengkap</strong> dan <strong>Nomor HP</strong> terisi. Kode Anggota akan digenerate secara otomatis oleh sistem.</li>
        <?php else: ?>
          <li>Pastikan <strong>Kode Anggota</strong> (misal <code>MBR-001</code>) dan <strong>Nama Arisan</strong> sudah terdaftar sebelumnya di aplikasi.</li>
        <?php endif; ?>
        <li>Pilih file di bawah ini lalu klik tombol <strong>"Mulai Import Data"</strong>.</li>
      </ol>
    </div>

    <form method="POST" action="" enctype="multipart/form-data">
      <div class="form-group-genz">
        <label class="form-label-genz">Pilih File Excel / CSV <span class="required">*</span></label>
        <input type="file" name="file_excel" class="form-control-genz" accept=".csv, .xlsx, .xls, text/csv, application/vnd.ms-excel, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required style="padding: 14px;">
        <small style="color: var(--slate-light); font-size: 11.5px; margin-top: 4px; display: block;">Mendukung format .CSV, .XLSX, dan .XLS (Maksimal 5 MB)</small>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; border-top: 1px solid var(--border-soft); padding-top: 20px;">
        <a href="<?= base_url($target === 'members' ? 'members/index.php' : 'payments/index.php') ?>" class="btn-genz btn-outline-genz">Batal</a>
        <button type="submit" class="btn-genz btn-primary-genz">
          <i class="fas fa-cloud-arrow-up"></i> Mulai Import Data
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
