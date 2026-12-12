<?php
/**
 * Export to Excel
 * Generates formatted SpreadsheetML XML compatible with MS Excel, WPS Office & LibreOffice
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$db = get_db();
$type = $_GET['type'] ?? 'members';

// Set headers for Excel download
$filename = 'Export_' . ucfirst($type) . '_' . date('Ymd_His') . '.xls';
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<?mso-application progid=\"Excel.Sheet\"?>\n";
?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Borders/>
   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#0F172A"/>
   <Interior/>
   <NumberFormat/>
   <Protection/>
  </Style>
  <!-- Title Style -->
  <Style ss:ID="Title">
   <Font ss:FontName="Calibri" ss:Size="16" ss:Bold="1" ss:Color="#0284C7"/>
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="Subtitle">
   <Font ss:FontName="Calibri" ss:Size="10" ss:Italic="1" ss:Color="#64748B"/>
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  </Style>
  <!-- Header Style: Baby Blue Background -->
  <Style ss:ID="Header">
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#0284C7" ss:Pattern="Solid"/>
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#BAE6FD"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#BAE6FD"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#BAE6FD"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#BAE6FD"/>
   </Borders>
  </Style>
  <!-- Normal Cell with Border -->
  <Style ss:ID="Cell">
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
  </Style>
  <!-- Currency Cell -->
  <Style ss:ID="Currency">
   <NumberFormat ss:Format="&quot;Rp &quot;#,##0"/>
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
  </Style>
  <!-- Center Cell -->
  <Style ss:ID="Center">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
  </Style>
  <!-- Total Row -->
  <Style ss:ID="Total">
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#E0F2FE" ss:Pattern="Solid"/>
   <Borders>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0284C7"/>
    <Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="3" ss:Color="#0284C7"/>
   </Borders>
  </Style>
 </Styles>

<?php if ($type === 'members'): ?>
  <!-- EXPORT MEMBERS -->
  <Worksheet ss:Name="Daftar Anggota">
   <Table ss:DefaultColumnWidth="120">
    <Column ss:Width="40"/>
    <Column ss:Width="90"/>
    <Column ss:Width="160"/>
    <Column ss:Width="100"/>
    <Column ss:Width="110"/>
    <Column ss:Width="160"/>
    <Column ss:Width="200"/>
    <Column ss:Width="90"/>
    <Column ss:Width="80"/>

    <Row ss:Height="30">
     <Cell ss:MergeAcross="8" ss:StyleID="Title"><Data ss:Type="String">DAFTAR ANGGOTA ARISAN</Data></Cell>
    </Row>
    <Row ss:Height="18">
     <Cell ss:MergeAcross="8" ss:StyleID="Subtitle"><Data ss:Type="String">Digenerate pada: <?= date('d-m-Y H:i') ?> WIB | <?= APP_NAME ?></Data></Cell>
    </Row>
    <Row><Cell/></Row>

    <Row ss:Height="24">
     <Cell ss:StyleID="Header"><Data ss:Type="String">No</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Kode Anggota</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Nama Lengkap</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Username</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">No. HP / WA</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Email</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Alamat</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Tgl Gabung</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Status</Data></Cell>
    </Row>

    <?php 
      $members = $db->query("SELECT * FROM members ORDER BY id ASC")->fetchAll();
      $no = 1;
      foreach ($members as $m):
    ?>
    <Row ss:Height="20">
     <Cell ss:StyleID="Center"><Data ss:Type="Number"><?= $no++ ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= htmlspecialchars($m['member_code']) ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($m['full_name']) ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($m['username'] ?: '-') ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($m['phone']) ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($m['email'] ?: '-') ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($m['address'] ?: '-') ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $m['join_date'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $m['status'] ?></Data></Cell>
    </Row>
    <?php endforeach; ?>
   </Table>
  </Worksheet>

<?php elseif ($type === 'payments'): ?>
  <!-- EXPORT PAYMENTS -->
  <Worksheet ss:Name="Laporan Pembayaran">
   <Table ss:DefaultColumnWidth="120">
    <Column ss:Width="40"/>
    <Column ss:Width="130"/>
    <Column ss:Width="160"/>
    <Column ss:Width="160"/>
    <Column ss:Width="70"/>
    <Column ss:Width="110"/>
    <Column ss:Width="100"/>
    <Column ss:Width="90"/>
    <Column ss:Width="180"/>

    <Row ss:Height="30">
     <Cell ss:MergeAcross="8" ss:StyleID="Title"><Data ss:Type="String">LAPORAN PEMBAYARAN IURAN ARISAN</Data></Cell>
    </Row>
    <Row ss:Height="18">
     <Cell ss:MergeAcross="8" ss:StyleID="Subtitle"><Data ss:Type="String">Digenerate pada: <?= date('d-m-Y H:i') ?> WIB | <?= APP_NAME ?></Data></Cell>
    </Row>
    <Row><Cell/></Row>

    <Row ss:Height="24">
     <Cell ss:StyleID="Header"><Data ss:Type="String">No</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Invoice No</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Nama Anggota</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Program Arisan</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Putaran</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Nominal (Rp)</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Tgl Bayar</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Status</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Catatan</Data></Cell>
    </Row>

    <?php 
      $arisan_id = (int)($_GET['arisan_id'] ?? 0);
      $q = "SELECT p.*, m.full_name, a.name as arisan_name FROM payments p JOIN members m ON p.member_id = m.id JOIN arisan a ON p.arisan_id = a.id";
      if ($arisan_id > 0) $q .= " WHERE p.arisan_id = $arisan_id";
      $q .= " ORDER BY p.payment_date DESC";
      $payments = $db->query($q)->fetchAll();
      $no = 1;
      $total = 0;
      foreach ($payments as $p):
        if ($p['status'] === 'Lunas') $total += (float)$p['amount'];
    ?>
    <Row ss:Height="20">
     <Cell ss:StyleID="Center"><Data ss:Type="Number"><?= $no++ ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= htmlspecialchars($p['invoice_no']) ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($p['full_name']) ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($p['arisan_name']) ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="Number"><?= $p['period_number'] ?></Data></Cell>
     <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?= $p['amount'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $p['payment_date'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $p['status'] ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($p['notes'] ?: '-') ?></Data></Cell>
    </Row>
    <?php endforeach; ?>

    <Row ss:Height="22">
     <Cell ss:MergeAcross="4" ss:StyleID="Total"><Data ss:Type="String">TOTAL PEMBAYARAN LUNAS</Data></Cell>
     <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?= $total ?></Data></Cell>
     <Cell ss:MergeAcross="2" ss:StyleID="Total"/>
    </Row>
   </Table>
  </Worksheet>

<?php elseif ($type === 'arisan'): ?>
  <!-- EXPORT ARISAN -->
  <Worksheet ss:Name="Daftar Program Arisan">
   <Table ss:DefaultColumnWidth="120">
    <Column ss:Width="40"/>
    <Column ss:Width="180"/>
    <Column ss:Width="110"/>
    <Column ss:Width="90"/>
    <Column ss:Width="90"/>
    <Column ss:Width="90"/>
    <Column ss:Width="80"/>
    <Column ss:Width="80"/>
    <Column ss:Width="200"/>

    <Row ss:Height="30">
     <Cell ss:MergeAcross="8" ss:StyleID="Title"><Data ss:Type="String">DAFTAR PROGRAM ARISAN</Data></Cell>
    </Row>
    <Row ss:Height="18">
     <Cell ss:MergeAcross="8" ss:StyleID="Subtitle"><Data ss:Type="String">Digenerate pada: <?= date('d-m-Y H:i') ?> WIB | <?= APP_NAME ?></Data></Cell>
    </Row>
    <Row><Cell/></Row>

    <Row ss:Height="24">
     <Cell ss:StyleID="Header"><Data ss:Type="String">No</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Nama Arisan</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Nominal Iuran</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Periode</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Tgl Mulai</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Tgl Selesai</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Anggota</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Status</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Keterangan</Data></Cell>
    </Row>

    <?php 
      $arisan_list = $db->query("SELECT * FROM arisan ORDER BY id ASC")->fetchAll();
      $no = 1;
      foreach ($arisan_list as $al):
    ?>
    <Row ss:Height="20">
     <Cell ss:StyleID="Center"><Data ss:Type="Number"><?= $no++ ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($al['name']) ?></Data></Cell>
     <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?= $al['fee_amount'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $al['period'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $al['start_date'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $al['end_date'] ?: '-' ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="Number"><?= $al['total_members'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $al['status'] ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($al['description'] ?: '-') ?></Data></Cell>
    </Row>
    <?php endforeach; ?>
   </Table>
  </Worksheet>

<?php else: ?>
  <!-- EXPORT FULL REPORT -->
  <Worksheet ss:Name="Rekap Arisan">
   <Table ss:DefaultColumnWidth="120">
    <Column ss:Width="40"/>
    <Column ss:Width="140"/>
    <Column ss:Width="160"/>
    <Column ss:Width="150"/>
    <Column ss:Width="110"/>
    <Column ss:Width="100"/>
    <Column ss:Width="90"/>

    <Row ss:Height="30">
     <Cell ss:MergeAcross="6" ss:StyleID="Title"><Data ss:Type="String">LAPORAN REKAPITULASI ARISAN LENGKAP</Data></Cell>
    </Row>
    <Row ss:Height="18">
     <Cell ss:MergeAcross="6" ss:StyleID="Subtitle"><Data ss:Type="String">Dicetak pada: <?= date('d-m-Y H:i') ?> WIB | <?= APP_NAME ?></Data></Cell>
    </Row>
    <Row><Cell/></Row>

    <Row ss:Height="24">
     <Cell ss:StyleID="Header"><Data ss:Type="String">No</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Invoice No</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Nama Anggota</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Program Arisan</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Nominal</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Tanggal</Data></Cell>
     <Cell ss:StyleID="Header"><Data ss:Type="String">Status</Data></Cell>
    </Row>

    <?php 
      $q = "SELECT p.*, m.full_name, a.name as arisan_name FROM payments p JOIN members m ON p.member_id = m.id JOIN arisan a ON p.arisan_id = a.id ORDER BY p.id ASC";
      $all_p = $db->query($q)->fetchAll();
      $no = 1;
      $total = 0;
      foreach ($all_p as $p):
        if ($p['status'] === 'Lunas') $total += (float)$p['amount'];
    ?>
    <Row ss:Height="20">
     <Cell ss:StyleID="Center"><Data ss:Type="Number"><?= $no++ ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= htmlspecialchars($p['invoice_no']) ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($p['full_name']) ?></Data></Cell>
     <Cell ss:StyleID="Cell"><Data ss:Type="String"><?= htmlspecialchars($p['arisan_name']) ?></Data></Cell>
     <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?= $p['amount'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $p['payment_date'] ?></Data></Cell>
     <Cell ss:StyleID="Center"><Data ss:Type="String"><?= $p['status'] ?></Data></Cell>
    </Row>
    <?php endforeach; ?>

    <Row ss:Height="22">
     <Cell ss:MergeAcross="3" ss:StyleID="Total"><Data ss:Type="String">TOTAL TERKUMPUL</Data></Cell>
     <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?= $total ?></Data></Cell>
     <Cell ss:MergeAcross="1" ss:StyleID="Total"/>
    </Row>
   </Table>
  </Worksheet>
<?php endif; ?>

</Workbook>
