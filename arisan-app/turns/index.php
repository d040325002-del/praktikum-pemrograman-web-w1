<?php
/**
 * Undian / Giliran Arisan
 * Penentuan Pemenang Putaran Arisan secara Acak & Aman
 */
$page_title = 'Giliran Arisan (Undian)';
$current_page = 'turns';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// 1. Fetch active arisans
$stmt = $db->query("SELECT * FROM arisan WHERE status = 'Aktif' ORDER BY name ASC");
$active_arisans = $stmt->fetchAll();

$selected_arisan_id = (int)($_GET['arisan_id'] ?? ($active_arisans[0]['id'] ?? 0));

// Fetch selected arisan info
$current_arisan = null;
if ($selected_arisan_id > 0) {
    $stmt = $db->prepare("SELECT * FROM arisan WHERE id = :id");
    $stmt->execute([':id' => $selected_arisan_id]);
    $current_arisan = $stmt->fetch();
}

$just_drawn_winner = null;

// 2. Handle Draw POST Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'draw_turn') {
    $aid = (int)($_POST['arisan_id'] ?? 0);

    if ($aid <= 0 || !$current_arisan) {
        set_flash('danger', 'Pilih arisan yang valid sebelum mengundi.');
    } else {
        // Find eligible members who have NOT won yet in this arisan
        $stmt = $db->prepare("SELECT m.id, m.full_name, m.member_code, m.phone 
                              FROM arisan_members am
                              JOIN members m ON am.member_id = m.id
                              WHERE am.arisan_id = :aid
                              AND m.id NOT IN (SELECT member_id FROM turns WHERE arisan_id = :aid2)");
        $stmt->execute([':aid' => $aid, ':aid2' => $aid]);
        $candidates = $stmt->fetchAll();

        if (empty($candidates)) {
            set_flash('warning', 'Semua anggota pada arisan ini sudah mendapatkan giliran! 🎉');
        } else {
            // PHP Native Random Selection
            $winner_index = random_int(0, count($candidates) - 1);
            $winner = $candidates[$winner_index];

            // Next turn number
            $stmt_count = $db->prepare("SELECT COUNT(*) AS total FROM turns WHERE arisan_id = :aid");
            $stmt_count->execute([':aid' => $aid]);
            $next_turn = (int)$stmt_count->fetch()['total'] + 1;

            // Total enrolled members
            $stmt_total = $db->prepare("SELECT COUNT(*) AS total FROM arisan_members WHERE arisan_id = :aid");
            $stmt_total->execute([':aid' => $aid]);
            $total_enrolled = (int)$stmt_total->fetch()['total'];

            $prize_amount = $current_arisan['fee_amount'] * $total_enrolled;
            $win_date = date('Y-m-d');
            $notes = "Pemenang putaran ke-$next_turn arisan {$current_arisan['name']}";

            try {
                $stmt_insert = $db->prepare("INSERT INTO turns (arisan_id, member_id, turn_number, win_date, prize_amount, notes) 
                                             VALUES (:aid, :mid, :turn, :wdate, :prize, :notes)");
                $stmt_insert->execute([
                    ':aid'   => $aid,
                    ':mid'   => $winner['id'],
                    ':turn'  => $next_turn,
                    ':wdate' => $win_date,
                    ':prize' => $prize_amount,
                    ':notes' => $notes
                ]);

                // Check if this was the last member, auto complete arisan
                if ($next_turn >= $total_enrolled) {
                    $stmt_complete = $db->prepare("UPDATE arisan SET status = 'Selesai' WHERE id = :aid");
                    $stmt_complete->execute([':aid' => $aid]);
                    $notes .= " (Semua anggota telah mendapat giliran, arisan selesai!)";
                }

                log_activity('Turn Drawn', "{$winner['full_name']} memenangkan putaran ke-$next_turn pada {$current_arisan['name']} (" . format_rupiah($prize_amount) . ")");
                
                $just_drawn_winner = [
                    'member'      => $winner,
                    'turn_number' => $next_turn,
                    'prize_amount'=> $prize_amount,
                    'win_date'    => $win_date,
                    'all_done'    => ($next_turn >= $total_enrolled)
                ];

                set_flash('success', "Selamat kepada {$winner['full_name']} yang mendapatkan giliran ke-$next_turn! 🎉");
            } catch (PDOException $e) {
                set_flash('danger', 'Gagal menyimpan hasil undian: ' . $e->getMessage());
            }
        }
    }
}

// 3. Fetch current status of members in selected arisan
$enrolled_members = [];
$turns_history = [];
$eligible_count = 0;
$won_count = 0;

if ($current_arisan) {
    // Members with turn status
    $stmt = $db->prepare("SELECT m.*, 
        t.id as turn_id, t.turn_number, t.win_date, t.prize_amount 
        FROM arisan_members am
        JOIN members m ON am.member_id = m.id
        LEFT JOIN turns t ON t.arisan_id = :aid1 AND t.member_id = m.id
        WHERE am.arisan_id = :aid2
        ORDER BY (t.turn_number IS NULL) ASC, t.turn_number ASC, m.full_name ASC");
    $stmt->execute([':aid1' => $selected_arisan_id, ':aid2' => $selected_arisan_id]);
    $enrolled_members = $stmt->fetchAll();

    foreach ($enrolled_members as $em) {
        if (!empty($em['turn_number'])) {
            $won_count++;
        } else {
            $eligible_count++;
        }
    }

    // Turns history
    $stmt = $db->prepare("SELECT t.*, m.full_name, m.phone, m.member_code 
        FROM turns t 
        JOIN members m ON t.member_id = m.id 
        WHERE t.arisan_id = :aid 
        ORDER BY t.turn_number DESC");
    $stmt->execute([':aid' => $selected_arisan_id]);
    $turns_history = $stmt->fetchAll();
}
?>

<!-- Arisan Selector Header -->
<div class="card-genz" style="margin-bottom: 24px; padding: 20px 24px;">
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
    <div>
      <div class="card-genz-title"><i class="fas fa-dice" style="color: var(--baby-blue-deep);"></i> Undian Giliran Arisan</div>
      <div class="card-genz-subtitle">Pilih circle arisan untuk mengundi atau melihat urutan giliran</div>
    </div>

    <!-- Dropdown Selector -->
    <form method="GET" action="" style="display: flex; gap: 10px; align-items: center; margin: 0;">
      <select name="arisan_id" class="form-control-genz" style="padding: 10px 16px; font-weight: 700; color: var(--dark-navy);" onchange="this.form.submit()">
        <?php if (empty($active_arisans)): ?>
          <option value="">Tidak ada arisan aktif</option>
        <?php else: ?>
          <?php foreach ($active_arisans as $aa): ?>
            <option value="<?= $aa['id'] ?>" <?= $selected_arisan_id == $aa['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($aa['name']) ?> (<?= $aa['period'] ?>)
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </form>
  </div>
</div>

<?php if (!$current_arisan): ?>
  <div class="card-genz">
    <div class="empty-state">
      <div class="empty-icon"><i class="fas fa-gift"></i></div>
      <div class="empty-title">Tidak Ada Program Arisan Aktif</div>
      <p class="empty-desc">Semua program arisan saat ini telah selesai atau belum dibuat.</p>
      <a href="<?= base_url('arisan/create.php') ?>" class="btn-genz btn-primary-genz">
        <i class="fas fa-plus"></i> Buat Program Arisan Baru
      </a>
    </div>
  </div>
<?php else: 
  $total_enrolled = count($enrolled_members);
  $prize_pool = $current_arisan['fee_amount'] * $total_enrolled;
?>

  <!-- Celebratory Winner Banner If Just Drawn -->
  <?php if ($just_drawn_winner): ?>
    <div class="card-genz" style="margin-bottom: 24px; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 2px solid #86efac; text-align: center; padding: 32px 20px; animation: slideDown 0.4s ease;">
      <div style="font-size: 40px; margin-bottom: 8px;">🎉 ✨ 👑</div>
      <span class="badge-genz badge-success" style="font-size: 13px; padding: 6px 16px; margin-bottom: 12px;">
        Pemenang Putaran ke-<?= $just_drawn_winner['turn_number'] ?> Terpilih!
      </span>
      <h2 style="font-size: 26px; font-weight: 800; color: #166534; margin: 8px 0;">
        <?= htmlspecialchars($just_drawn_winner['member']['full_name']) ?>
      </h2>
      <p style="font-size: 14px; color: #15803d; margin-bottom: 14px;">
        Kode: <strong><?= htmlspecialchars($just_drawn_winner['member']['member_code']) ?></strong> &bull; WhatsApp: <strong><?= htmlspecialchars($just_drawn_winner['member']['phone']) ?></strong>
      </p>
      <div style="font-size: 24px; font-weight: 800; color: #166534; margin-bottom: 8px;">
        Hadiah Cair: <?= format_rupiah($just_drawn_winner['prize_amount']) ?>
      </div>
      <div style="font-size: 12px; color: #15803d;">
        Tanggal Penarikan: <?= format_date($just_drawn_winner['win_date']) ?>
      </div>
      <?php if ($just_drawn_winner['all_done']): ?>
        <div style="margin-top: 16px; font-weight: 700; color: #166534; font-size: 13px;">
          🎊 Semua anggota arisan ini telah menerima giliran! Status arisan otomatis menjadi 'Selesai'.
        </div>
      <?php endif; ?>
    </div>
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        triggerConfetti();
      });
    </script>
  <?php endif; ?>

  <!-- Summary Cards & Trigger Draw Hero -->
  <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 24px;">
    
    <!-- Left: Draw Status & Big Trigger Button -->
    <div class="card-genz" style="display: flex; flex-direction: column; justify-content: space-between; background: var(--baby-blue-card-grad); border-color: var(--baby-blue-border);">
      <div>
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
          <div>
            <h2 style="font-size: 20px; font-weight: 800; color: var(--dark-navy);"><?= htmlspecialchars($current_arisan['name']) ?></h2>
            <div style="font-size: 13px; color: var(--navy-muted); margin-top: 2px;">
              Iuran: <strong><?= format_rupiah($current_arisan['fee_amount']) ?></strong> / <?= $current_arisan['period'] ?> &bull; Total Pot: <strong style="color: var(--baby-blue-deep);"><?= format_rupiah($prize_pool) ?></strong>
            </div>
          </div>
          <span class="badge-genz badge-baby-blue"><?= $won_count ?> / <?= $total_enrolled ?> Selesai</span>
        </div>

        <p style="font-size: 13px; color: var(--slate-text); margin-bottom: 20px;">
          Sistem akan mengundi 1 orang secara acak (random PHP) dari daftar anggota yang <strong>belum pernah memenangkan putaran</strong>. Anggota yang sudah menang tidak akan dipilih kembali.
        </p>
      </div>

      <div>
        <?php if ($eligible_count > 0): ?>
          <form method="POST" action="" id="drawForm" onsubmit="return confirmDraw('<?= htmlspecialchars($current_arisan['name']) ?>', <?= $eligible_count ?>)">
            <input type="hidden" name="action" value="draw_turn">
            <input type="hidden" name="arisan_id" value="<?= $current_arisan['id'] ?>">
            <button type="submit" class="btn-genz btn-primary-genz" style="width: 100%; padding: 14px; font-size: 15px; border-radius: var(--radius-md);">
              <i class="fas fa-dice"></i> Tentukan Giliran Sekarang (<?= $eligible_count ?> Kandidat Tersisa)
            </button>
          </form>
        <?php else: ?>
          <div style="padding: 12px; background: white; border-radius: var(--radius-md); text-align: center; border: 1.5px solid var(--border-soft); color: var(--success); font-weight: 700; font-size: 13.5px;">
            <i class="fas fa-check-double"></i> Semua <?= $total_enrolled ?> anggota sudah mendapatkan giliran arisan ini!
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right: Mini Quick Metrics -->
    <div style="display: flex; flex-direction: column; gap: 14px;">
      <div class="stat-card">
        <div class="stat-info">
          <div class="stat-label">Sudah Dapat Giliran</div>
          <div class="stat-value" style="color: var(--success);"><?= $won_count ?> <span style="font-size: 14px; color: var(--slate-light);">Orang</span></div>
        </div>
        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success);"><i class="fas fa-crown"></i></div>
      </div>

      <div class="stat-card">
        <div class="stat-info">
          <div class="stat-label">Belum Dapat Giliran</div>
          <div class="stat-value" style="color: var(--baby-blue-deep);"><?= $eligible_count ?> <span style="font-size: 14px; color: var(--slate-light);">Kandidat</span></div>
        </div>
        <div class="stat-icon"><i class="fas fa-hourglass-start"></i></div>
      </div>
    </div>
  </div>

  <!-- Two Column Layout: Full Member Turn Status & History -->
  <div style="display: grid; grid-template-columns: 3fr 2fr; gap: 24px;">
    
    <!-- Left Table: Daftar Seluruh Anggota & Status Giliran -->
    <div class="card-genz">
      <div class="card-genz-header">
        <div>
          <div class="card-genz-title"><i class="fas fa-list-ol" style="color: var(--baby-blue-deep);"></i> Status Giliran Anggota</div>
          <div class="card-genz-subtitle">Daftar anggota yang sudah dan belum dapat giliran</div>
        </div>
      </div>

      <div class="table-responsive-genz">
        <table class="table-genz">
          <thead>
            <tr>
              <th>No / Urut</th>
              <th>Anggota</th>
              <th>Kontak</th>
              <th>Status Giliran</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($enrolled_members)): ?>
              <tr><td colspan="4" style="text-align: center; color: var(--slate-light); padding: 24px;">Tidak ada anggota terdaftar</td></tr>
            <?php else: ?>
              <?php $i = 1; foreach ($enrolled_members as $em): ?>
                <tr>
                  <td>
                    <?php if (!empty($em['turn_number'])): ?>
                      <span class="badge-genz badge-warning" style="font-size: 11px;">#<?= $em['turn_number'] ?></span>
                    <?php else: ?>
                      <span style="color: var(--slate-light); font-size: 12px; font-weight: 600;">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="cell-member">
                      <div class="cell-avatar"><?= get_initials($em['full_name']) ?></div>
                      <div class="cell-member-info">
                        <a href="<?= base_url('members/detail.php?id=' . $em['id']) ?>" class="name">
                          <?= htmlspecialchars($em['full_name']) ?>
                        </a>
                        <div class="code"><?= htmlspecialchars($em['member_code']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <div style="font-size: 12.5px;"><?= htmlspecialchars($em['phone']) ?></div>
                  </td>
                  <td>
                    <?php if (!empty($em['turn_number'])): ?>
                      <span class="badge-genz badge-success">
                        <i class="fas fa-check"></i> Sudah Dapat
                      </span>
                      <div style="font-size: 10.5px; color: var(--slate-light); margin-top: 2px;">
                        <?= format_date_short($em['win_date']) ?> &bull; <?= format_rupiah($em['prize_amount']) ?>
                      </div>
                    <?php else: ?>
                      <span class="badge-genz badge-baby-blue">
                        <i class="fas fa-hourglass-half"></i> Belum Dapat
                      </span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php $i++; endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Right: Riwayat Putaran Undian -->
    <div class="card-genz">
      <div class="card-genz-header">
        <div>
          <div class="card-genz-title"><i class="fas fa-trophy" style="color: #f59e0b;"></i> Riwayat Undian</div>
          <div class="card-genz-subtitle">Urutan pemenang yang telah keluar</div>
        </div>
        <span class="badge-genz badge-warning"><?= count($turns_history) ?> Terundi</span>
      </div>

      <div style="display: flex; flex-direction: column; gap: 12px;">
        <?php if (empty($turns_history)): ?>
          <div class="empty-state" style="padding: 24px 12px;">
            <div class="empty-icon"><i class="fas fa-dice"></i></div>
            <div class="empty-title">Belum Ada Undian</div>
            <p class="empty-desc">Tekan tombol undi giliran di atas untuk menentukan pemenang putaran pertama!</p>
          </div>
        <?php else: ?>
          <?php foreach ($turns_history as $th): ?>
            <div style="padding: 14px; background: var(--baby-blue-soft); border: 1px solid var(--baby-blue-border); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: space-between;">
              <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 38px; height: 38px; border-radius: 50%; background: var(--baby-blue-gradient); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; box-shadow: 0 4px 8px rgba(56, 189, 248, 0.3);">
                  #<?= $th['turn_number'] ?>
                </div>
                <div>
                  <div style="font-weight: 700; color: var(--dark-navy); font-size: 13.5px;"><?= htmlspecialchars($th['full_name']) ?></div>
                  <div style="font-size: 11.5px; color: var(--slate-text);"><?= format_date($th['win_date']) ?></div>
                </div>
              </div>
              <div style="text-align: right;">
                <div style="font-weight: 800; color: var(--baby-blue-deep); font-size: 14px;"><?= format_rupiah($th['prize_amount']) ?></div>
                <span class="badge-genz badge-baby-blue" style="font-size: 10px;">Pemenang</span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

<?php endif; ?>

<script>
function confirmDraw(arisanName, count) {
  return confirm(`🎲 Apakah kamu yakin ingin mengundi giliran untuk "${arisanName}" sekarang?\n\nTerdapat ${count} kandidat anggota yang eligible.`);
}
</script>

<style>
@media (max-width: 900px) {
  div[style*="grid-template-columns: 2fr 1fr"],
  div[style*="grid-template-columns: 3fr 2fr"] {
    grid-template-columns: 1fr !important;
  }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
