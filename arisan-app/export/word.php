<?php
/**
 * Export to Word (.doc)
 * Generates Microsoft Word document with professional table formatting and baby blue accents
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$db = get_db();
$type = $_GET['type'] ?? 'report';
$arisan_id = (int)($_GET['arisan_id'] ?? 0);

$arisan_name = "Semua Circle Arisan";
if ($arisan_id > 0) {
    $stmt = $db->prepare("SELECT name FROM arisan WHERE id = :id");
    $stmt->execute([':id' => $arisan_id]);
    $ar = $stmt->fetch();
    if ($ar) $arisan_name = $ar['name'];
}

$report_title = "Laporan Arisan";
if ($type === 'members') {
    $report_title = "Daftar Anggota Arisan";
} elseif ($type === 'payments') {
    $report_title = "Laporan Transaksi Pembayaran";
} elseif ($type === 'arisan') {
    $report_title = "Laporan Program Circle Arisan";
} elseif ($type === 'turns' || $type === 'winners') {
    $report_title = "Riwayat Pemenang & Giliran Undian";
} else {
    $report_title = "Laporan Rekapitulasi Arisan Lengkap";
}

$filename = 'Laporan_Word_' . ucfirst($type) . '_' . date('Ymd_His') . '.doc';

header("Content-Type: application/msword; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>
<html xmlns:o='urn:schemas-microsoft-com:office:office' 
      xmlns:w='urn:schemas-microsoft-com:office:word' 
      xmlns='http://www.w3.org/TR/REC-html40'>
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($report_title) ?></title>
  <style>
    body {
      font-family: 'Calibri', 'Segoe UI', Arial, sans-serif;
      font-size: 11pt;
      color: #0f172a;
      line-height: 1.4;
    }
    .header-box {
      border-bottom: 2px solid #0284c7;
      padding-bottom: 12px;
      margin-bottom: 20px;
    }
    .header-box h1 {
      font-size: 18pt;
      color: #0284c7;
      margin: 0 0 4px 0;
      text-transform: uppercase;
    }
    .header-box p {
      font-size: 10pt;
      color: #64748b;
      margin: 2px 0;
    }
    .meta-table {
      margin-bottom: 16px;
      width: 100%;
      border-collapse: collapse;
    }
    .meta-table td {
      padding: 3px 0;
      font-size: 10pt;
    }
    table.data-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }
    table.data-table th {
      background-color: #0284c7;
      color: #ffffff;
      font-weight: bold;
      text-align: left;
      padding: 8px 10px;
      border: 1px solid #bae6fd;
      font-size: 10pt;
    }
    table.data-table td {
      padding: 7px 10px;
      border: 1px solid #e2e8f0;
      font-size: 10pt;
      vertical-align: middle;
    }
    table.data-table tr:nth-child(even) td {
      background-color: #f8fafc;
    }
    .total-row td {
      font-weight: bold;
      background-color: #e0f2fe !important;
      border-top: 2px solid #0284c7;
    }
    .signature-block {
      margin-top: 40px;
      width: 100%;
    }
    .badge {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 4px;
      font-size: 9pt;
      font-weight: bold;
    }
    .badge-success { background: #d1fae5; color: #065f46; }
    .badge-warning { background: #fef3c7; color: #92400e; }
  </style>
</head>
<body>

  <!-- Document Header -->
  <div class="header-box">
    <h1><?= htmlspecialchars($report_title) ?></h1>
    <p><strong>Aplikasi:</strong> <?= APP_NAME ?> &bull; Modern Arisan System</p>
    <p><strong>Program Arisan:</strong> <?= htmlspecialchars($arisan_name) ?></p>
    <p><strong>Tanggal Laporan:</strong> <?= date('d F Y, H:i') ?> WIB</p>
  </div>

  <?php if ($type === 'members'): ?>
    <!-- 1. DAFTAR ANGGOTA -->
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 35px; text-align: center;">No</th>
          <th>Kode</th>
          <th>Nama Lengkap</th>
          <th>Username</th>
          <th>No. WhatsApp</th>
          <th>Email</th>
          <th>Tgl Gabung</th>
          <th style="text-align: center;">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php 
          $members = $db->query("SELECT * FROM members ORDER BY id ASC")->fetchAll();
          $no = 1;
          foreach ($members as $m):
        ?>
          <tr>
            <td style="text-align: center;"><?= $no++ ?></td>
            <td><strong><?= htmlspecialchars($m['member_code']) ?></strong></td>
            <td><?= htmlspecialchars($m['full_name']) ?></td>
            <td>@<?= htmlspecialchars($m['username'] ?: 'user') ?></td>
            <td><?= htmlspecialchars($m['phone']) ?></td>
            <td><?= htmlspecialchars($m['email'] ?: '-') ?></td>
            <td><?= format_date_short($m['join_date']) ?></td>
            <td style="text-align: center;"><?= $m['status'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  <?php elseif ($type === 'payments'): ?>
    <!-- 2. LAPORAN PEMBAYARAN -->
    <?php 
      $q = "SELECT p.*, m.full_name, m.member_code, a.name as arisan_name FROM payments p JOIN members m ON p.member_id = m.id JOIN arisan a ON p.arisan_id = a.id";
      if ($arisan_id > 0) $q .= " WHERE p.arisan_id = $arisan_id";
      $q .= " ORDER BY p.payment_date DESC";
      $payments = $db->query($q)->fetchAll();
      $total = 0;
      $no = 1;
    ?>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 35px; text-align: center;">No</th>
          <th>Invoice</th>
          <th>Nama Anggota</th>
          <th>Program Arisan</th>
          <th>Putaran</th>
          <th style="text-align: right;">Nominal</th>
          <th>Tgl Bayar</th>
          <th style="text-align: center;">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): 
          if ($p['status'] === 'Lunas') $total += (float)$p['amount'];
        ?>
          <tr>
            <td style="text-align: center;"><?= $no++ ?></td>
            <td><?= htmlspecialchars($p['invoice_no']) ?></td>
            <td><strong><?= htmlspecialchars($p['full_name']) ?></strong></td>
            <td><?= htmlspecialchars($p['arisan_name']) ?></td>
            <td style="text-align: center;">Ke-<?= $p['period_number'] ?></td>
            <td style="text-align: right; font-weight: bold;"><?= format_rupiah($p['amount']) ?></td>
            <td><?= format_date_short($p['payment_date']) ?></td>
            <td style="text-align: center;"><?= $p['status'] ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="total-row">
          <td colspan="5" style="text-align: right;">TOTAL PEMBAYARAN LUNAS:</td>
          <td style="text-align: right; color: #0284c7;"><?= format_rupiah($total) ?></td>
          <td colspan="2"></td>
        </tr>
      </tbody>
    </table>

  <?php elseif ($type === 'arisan'): ?>
    <!-- 3. LAPORAN ARISAN -->
    <?php 
      $arisan_list = $db->query("SELECT a.*, (SELECT COUNT(*) FROM arisan_members am WHERE am.arisan_id = a.id) as enrolled FROM arisan a ORDER BY id ASC")->fetchAll();
      $no = 1;
    ?>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 35px; text-align: center;">No</th>
          <th>Nama Arisan</th>
          <th style="text-align: right;">Nominal Iuran</th>
          <th>Periode</th>
          <th style="text-align: center;">Anggota</th>
          <th>Mulai - Selesai</th>
          <th style="text-align: center;">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($arisan_list as $al): ?>
          <tr>
            <td style="text-align: center;"><?= $no++ ?></td>
            <td><strong><?= htmlspecialchars($al['name']) ?></strong></td>
            <td style="text-align: right;"><?= format_rupiah($al['fee_amount']) ?></td>
            <td><?= $al['period'] ?></td>
            <td style="text-align: center;"><?= $al['enrolled'] ?> Orang</td>
            <td><?= format_date_short($al['start_date']) ?> s/d <?= format_date_short($al['end_date']) ?></td>
            <td style="text-align: center;"><?= $al['status'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  <?php elseif ($type === 'turns' || $type === 'winners'): ?>
    <!-- 4. RIWAYAT PEMENANG -->
    <?php 
      $q = "SELECT t.*, m.full_name, m.member_code, m.phone, a.name as arisan_name, a.period 
            FROM turns t 
            JOIN members m ON t.member_id = m.id 
            JOIN arisan a ON t.arisan_id = a.id";
      if ($arisan_id > 0) $q .= " WHERE t.arisan_id = $arisan_id";
      $q .= " ORDER BY t.turn_number ASC";
      $turns = $db->query($q)->fetchAll();
      $no = 1;
      $total_prize = 0;
    ?>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 50px; text-align: center;">Putaran</th>
          <th>Pemenang</th>
          <th>Program Arisan</th>
          <th style="text-align: right;">Nominal Diterima</th>
          <th>Tanggal Menang</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($turns as $t): 
          $total_prize += (float)$t['prize_amount'];
        ?>
          <tr>
            <td style="text-align: center; font-weight: bold;">#<?= $t['turn_number'] ?></td>
            <td><strong><?= htmlspecialchars($t['full_name']) ?></strong> (<?= htmlspecialchars($t['phone']) ?>)</td>
            <td><?= htmlspecialchars($t['arisan_name']) ?></td>
            <td style="text-align: right; font-weight: bold; color: #0284c7;"><?= format_rupiah($t['prize_amount']) ?></td>
            <td><?= format_date($t['win_date']) ?></td>
            <td><?= htmlspecialchars($t['notes'] ?: '-') ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="total-row">
          <td colspan="3" style="text-align: right;">TOTAL HADIAH CAIR:</td>
          <td style="text-align: right; color: #0284c7;"><?= format_rupiah($total_prize) ?></td>
          <td colspan="2"></td>
        </tr>
      </tbody>
    </table>

  <?php else: ?>
    <!-- 5. LAPORAN LENGKAP -->
    <?php 
      $q = "SELECT p.*, m.full_name, a.name as arisan_name FROM payments p JOIN members m ON p.member_id = m.id JOIN arisan a ON p.arisan_id = a.id";
      if ($arisan_id > 0) $q .= " WHERE p.arisan_id = $arisan_id";
      $q .= " ORDER BY p.id ASC";
      $payments = $db->query($q)->fetchAll();
      $no = 1;
      $total = 0;
    ?>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 35px; text-align: center;">No</th>
          <th>Invoice</th>
          <th>Nama Anggota</th>
          <th>Program Arisan</th>
          <th style="text-align: right;">Nominal</th>
          <th>Tanggal</th>
          <th style="text-align: center;">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): 
          if ($p['status'] === 'Lunas') $total += (float)$p['amount'];
        ?>
          <tr>
            <td style="text-align: center;"><?= $no++ ?></td>
            <td><?= htmlspecialchars($p['invoice_no']) ?></td>
            <td><strong><?= htmlspecialchars($p['full_name']) ?></strong></td>
            <td><?= htmlspecialchars($p['arisan_name']) ?></td>
            <td style="text-align: right; font-weight: bold;"><?= format_rupiah($p['amount']) ?></td>
            <td><?= format_date_short($p['payment_date']) ?></td>
            <td style="text-align: center;"><?= $p['status'] ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="total-row">
          <td colspan="4" style="text-align: right;">TOTAL PEMBAYARAN LUNAS:</td>
          <td style="text-align: right; color: #0284c7;"><?= format_rupiah($total) ?></td>
          <td colspan="2"></td>
        </tr>
      </tbody>
    </table>
  <?php endif; ?>

  <!-- Signature Block -->
  <table class="signature-block" style="margin-top: 40px; border-collapse: collapse;">
    <tr>
      <td style="width: 70%;"></td>
      <td style="width: 30%; text-align: center; font-size: 10pt;">
        <div>Dibuat oleh:</div>
        <div style="height: 60px;"></div>
        <div style="font-weight: bold; text-decoration: underline;"><?= htmlspecialchars(current_user()['name'] ?? 'Pengelola Arisan') ?></div>
        <div style="font-size: 9pt; color: #64748b;">Administrator <?= APP_NAME ?></div>
      </td>
    </tr>
  </table>

</body>
</html>
