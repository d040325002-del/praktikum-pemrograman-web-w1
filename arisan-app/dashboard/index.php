<?php
/**
 * Main Dashboard
 * Modern Gen Z Theme
 */
$page_title = 'Dashboard';
$current_page = 'dashboard';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// 1. Total Anggota
$stmt = $db->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'Aktif' THEN 1 ELSE 0 END) AS active FROM members");
$member_stats = $stmt->fetch();
$total_members = $member_stats['total'] ?? 0;
$active_members = $member_stats['active'] ?? 0;

// 2. Total Uang Arisan Terkumpul (Pembayaran Lunas)
$stmt = $db->query("SELECT COALESCE(SUM(amount), 0) AS total_collected FROM payments WHERE status = 'Lunas'");
$total_collected = $stmt->fetch()['total_collected'];

// 3. Jumlah Arisan Aktif
$stmt = $db->query("SELECT COUNT(*) AS total_active FROM arisan WHERE status = 'Aktif'");
$active_arisan = $stmt->fetch()['total_active'];

// 4. Pembayaran Lunas vs Belum Lunas
$stmt = $db->query("SELECT 
    SUM(CASE WHEN status = 'Lunas' THEN 1 ELSE 0 END) AS count_lunas,
    SUM(CASE WHEN status = 'Belum Lunas' THEN 1 ELSE 0 END) AS count_belum,
    COALESCE(SUM(CASE WHEN status = 'Lunas' THEN amount ELSE 0 END), 0) AS amount_lunas,
    COALESCE(SUM(CASE WHEN status = 'Belum Lunas' THEN amount ELSE 0 END), 0) AS amount_belum
    FROM payments");
$pay_stats = $stmt->fetch();

$count_lunas = $pay_stats['count_lunas'] ?? 0;
$count_belum = $pay_stats['count_belum'] ?? 0;

// 5. Pemenang Giliran Terakhir
$stmt = $db->query("SELECT t.*, m.full_name, m.photo, m.member_code, a.name AS arisan_name 
                    FROM turns t 
                    JOIN members m ON t.member_id = m.id 
                    JOIN arisan a ON t.arisan_id = a.id 
                    ORDER BY t.id DESC LIMIT 1");
$latest_winner = $stmt->fetch();

// 6. Arisan Aktif Yang Menunggu Giliran Berikutnya
$stmt = $db->query("SELECT a.*, 
    (SELECT COUNT(*) FROM arisan_members am WHERE am.arisan_id = a.id) as total_enrolled,
    (SELECT COUNT(*) FROM turns t WHERE t.arisan_id = a.id) as total_turns_drawn
    FROM arisan a 
    WHERE a.status = 'Aktif' 
    ORDER BY a.id ASC LIMIT 3");
$upcoming_arisan = $stmt->fetchAll();

// 7. Data Grafik Pembayaran (6 Bulan Terakhir)
$stmt = $db->query("SELECT 
    DATE_FORMAT(payment_date, '%b %Y') AS month_label,
    DATE_FORMAT(payment_date, '%Y-%m') AS ym,
    SUM(CASE WHEN status = 'Lunas' THEN amount ELSE 0 END) AS total_lunas,
    SUM(CASE WHEN status = 'Belum Lunas' THEN amount ELSE 0 END) AS total_pending
    FROM payments
    GROUP BY ym, month_label
    ORDER BY ym ASC
    LIMIT 6");
$chart_rows = $stmt->fetchAll();

$chart_labels = [];
$chart_lunas = [];
$chart_pending = [];

if (empty($chart_rows)) {
    $chart_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei'];
    $chart_lunas = [0, 0, 0, 0, 0];
    $chart_pending = [0, 0, 0, 0, 0];
} else {
    foreach ($chart_rows as $row) {
        $chart_labels[] = $row['month_label'];
        $chart_lunas[] = (float)$row['total_lunas'];
        $chart_pending[] = (float)$row['total_pending'];
    }
}

// 8. Aktivitas Terbaru
$stmt = $db->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 5");
$recent_activities = $stmt->fetchAll();

// 9. Transaksi Pembayaran Terkini
$stmt = $db->query("SELECT p.*, m.full_name, a.name as arisan_name 
                    FROM payments p 
                    JOIN members m ON p.member_id = m.id 
                    JOIN arisan a ON p.arisan_id = a.id 
                    ORDER BY p.id DESC LIMIT 5");
$recent_payments = $stmt->fetchAll();
?>

<!-- Hero Greeting Banner -->
<div class="hero-banner">
  <div style="position: relative; z-index: 2;">
    <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.7); backdrop-filter: blur(8px); padding: 4px 12px; border-radius: var(--radius-full); margin-bottom: 12px; font-size: 12px; font-weight: 700; color: var(--baby-blue-deep); border: 1px solid var(--baby-blue-border);">
      <i class="fas fa-sparkles"></i> Good Vibes Only
    </div>
    <h2 class="hero-title">Hi, <?= htmlspecialchars(trim(str_ireplace('Rafif', '', $current_user['name'] ?? 'Uza')) ?: 'Uza') ?>! 👋</h2>
    <p class="hero-desc">Let's keep the arisan going! Pantau arus kas, anggota arisan, dan jadwalkan undian giliran dengan mudah dan transparan. 💙</p>
    
    <div style="display: flex; gap: 12px; margin-top: 18px; flex-wrap: wrap;">
      <a href="<?= base_url('turns/index.php') ?>" class="btn-genz btn-primary-genz">
        <i class="fas fa-dice"></i> Undi Giliran Sekarang
      </a>
      <a href="<?= base_url('payments/create.php') ?>" class="btn-genz btn-outline-genz">
        <i class="fas fa-plus"></i> Catat Pembayaran
      </a>
    </div>
  </div>
  <i class="fas fa-coins hero-banner-decor"></i>
</div>

<!-- 4 Key Statistic Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 28px;">
  <!-- Total Anggota -->
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Anggota</div>
      <div class="stat-value"><?= number_format($total_members) ?></div>
      <div class="stat-desc"><i class="fas fa-circle-check"></i> <?= $active_members ?> Anggota Aktif</div>
    </div>
    <div class="stat-icon">
      <i class="fas fa-users"></i>
    </div>
  </div>

  <!-- Total Uang Terkumpul -->
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Uang Terkumpul</div>
      <div class="stat-value" style="font-size: 21px;"><?= format_rupiah($total_collected) ?></div>
      <div class="stat-desc"><i class="fas fa-arrow-trend-up"></i> Dari iuran lunas</div>
    </div>
    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success);">
      <i class="fas fa-wallet"></i>
    </div>
  </div>

  <!-- Arisan Aktif -->
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Arisan Berjalan</div>
      <div class="stat-value"><?= number_format($active_arisan) ?></div>
      <div class="stat-desc"><i class="fas fa-ribbon"></i> Circle arisan aktif</div>
    </div>
    <div class="stat-icon">
      <i class="fas fa-gift"></i>
    </div>
  </div>

  <!-- Status Pembayaran Masuk / Belum -->
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Status Pembayaran</div>
      <div class="stat-value" style="font-size: 19px;">
        <span style="color: var(--success);"><?= $count_lunas ?> Lunas</span> 
        <span style="color: var(--slate-light); font-size: 14px; font-weight: normal;">/</span> 
        <span style="color: var(--danger);"><?= $count_belum ?> Belum</span>
      </div>
      <div class="stat-desc" style="color: var(--slate-text);">
        <?= $count_belum > 0 ? '⚠️ Butuh follow-up' : 'Semua aman terkendali ✨' ?>
      </div>
    </div>
    <div class="stat-icon" style="background: rgba(245, 158, 11, 0.12); color: var(--warning);">
      <i class="fas fa-file-invoice-dollar"></i>
    </div>
  </div>
</div>

<!-- Main Row: Chart & Next Turn Spotlight -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 28px;">
  
  <!-- Left: Payment Trend Chart -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title">
          <i class="fas fa-chart-line" style="color: var(--baby-blue-deep);"></i> Perkembangan Arus Iuran
        </div>
        <div class="card-genz-subtitle">Grafik nominal pembayaran lunas vs belum lunas</div>
      </div>
      <div class="badge-genz badge-baby-blue">Real-time</div>
    </div>
    
    <div style="position: relative; height: 280px; width: 100%;">
      <canvas id="paymentTrendChart"></canvas>
    </div>
  </div>

  <!-- Right: Pemenang / Giliran Terakhir & Spotlight -->
  <div class="card-genz" style="display: flex; flex-direction: column;">
    <div class="card-genz-header" style="margin-bottom: 14px;">
      <div>
        <div class="card-genz-title">
          <i class="fas fa-crown" style="color: #f59e0b;"></i> Giliran Terakhir
        </div>
        <div class="card-genz-subtitle">Pemenang undian terbaru</div>
      </div>
      <span class="badge-genz badge-warning">Winner 🎉</span>
    </div>

    <?php if ($latest_winner): ?>
      <div style="background: var(--baby-blue-soft); border: 1.5px dashed var(--baby-blue-border); border-radius: var(--radius-lg); padding: 18px; text-align: center; margin-bottom: 16px;">
        <div style="width: 58px; height: 58px; border-radius: 50%; background: var(--baby-blue-gradient); color: white; display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 800; margin: 0 auto 10px; box-shadow: 0 6px 14px rgba(56, 189, 248, 0.35);">
          <?= get_initials($latest_winner['full_name']) ?>
        </div>
        <h3 style="font-size: 16px; font-weight: 800; color: var(--dark-navy); margin-bottom: 2px;">
          <?= htmlspecialchars($latest_winner['full_name']) ?>
        </h3>
        <div style="font-size: 12px; color: var(--slate-text); margin-bottom: 8px;">
          <?= htmlspecialchars($latest_winner['arisan_name']) ?> &bull; Putaran ke-<?= $latest_winner['turn_number'] ?>
        </div>
        <div style="font-size: 17px; font-weight: 800; color: var(--baby-blue-deep);">
          <?= format_rupiah($latest_winner['prize_amount']) ?>
        </div>
        <div style="font-size: 11px; color: var(--slate-light); margin-top: 4px;">
          <?= format_date($latest_winner['win_date']) ?>
        </div>
      </div>
    <?php else: ?>
      <div class="empty-state" style="padding: 24px 12px;">
        <div class="empty-icon" style="width: 50px; height: 50px; font-size: 20px;"><i class="fas fa-dice"></i></div>
        <div class="empty-title" style="font-size: 14px;">Belum Ada Undian</div>
        <p class="empty-desc" style="font-size: 12px;">Mulai undi giliran untuk putaran pertama!</p>
      </div>
    <?php endif; ?>

    <!-- Status Arisan yang Belum Selesai -->
    <div style="margin-top: auto;">
      <div style="font-size: 12px; font-weight: 700; color: var(--navy-muted); margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px;">
        Jadwal Putaran Berikutnya:
      </div>
      <?php if (!empty($upcoming_arisan)): ?>
        <?php foreach ($upcoming_arisan as $ua): 
          $remaining = max(0, $ua['total_enrolled'] - $ua['total_turns_drawn']);
        ?>
          <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 10px; background: var(--bg-page); border-radius: var(--radius-sm); margin-bottom: 6px; font-size: 12.5px;">
            <div>
              <strong style="color: var(--dark-navy);"><?= htmlspecialchars($ua['name']) ?></strong>
              <div style="font-size: 11px; color: var(--slate-text);"><?= $ua['total_turns_drawn'] ?>/<?= $ua['total_enrolled'] ?> selesai</div>
            </div>
            <a href="<?= base_url('turns/index.php?arisan_id=' . $ua['id']) ?>" class="badge-genz badge-baby-blue" style="cursor: pointer; text-decoration: none;">
              Undi <i class="fas fa-arrow-right"></i>
            </a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Secondary Row: Recent Payments & Activities -->
<div style="display: grid; grid-template-columns: 3fr 2fr; gap: 24px;">
  <!-- Pembayaran Terbaru -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-receipt" style="color: var(--baby-blue-deep);"></i> Transaksi Pembayaran Terbaru</div>
        <div class="card-genz-subtitle">5 data iuran terakhir yang tercatat</div>
      </div>
      <a href="<?= base_url('payments/index.php') ?>" class="btn-genz btn-soft-genz btn-sm-genz">Lihat Semua</a>
    </div>

    <div class="table-responsive-genz">
      <table class="table-genz">
        <thead>
          <tr>
            <th>Invoice</th>
            <th>Anggota</th>
            <th>Nominal</th>
            <th>Tanggal</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recent_payments)): ?>
            <tr><td colspan="5" style="text-align: center; color: var(--slate-light); padding: 24px;">Belum ada riwayat pembayaran</td></tr>
          <?php else: ?>
            <?php foreach ($recent_payments as $rp): ?>
              <tr>
                <td><code style="font-size: 11.5px; color: var(--baby-blue-deep); font-weight: 700;"><?= htmlspecialchars($rp['invoice_no']) ?></code></td>
                <td>
                  <div class="cell-member">
                    <div class="cell-avatar"><?= get_initials($rp['full_name']) ?></div>
                    <div class="cell-member-info">
                      <div class="name"><?= htmlspecialchars($rp['full_name']) ?></div>
                      <div class="code"><?= htmlspecialchars($rp['arisan_name']) ?></div>
                    </div>
                  </div>
                </td>
                <td style="font-weight: 700;"><?= format_rupiah($rp['amount']) ?></td>
                <td><?= format_date_short($rp['payment_date']) ?></td>
                <td>
                  <?php if ($rp['status'] === 'Lunas'): ?>
                    <span class="badge-genz badge-success"><i class="fas fa-check"></i> Lunas</span>
                  <?php else: ?>
                    <span class="badge-genz badge-warning"><i class="fas fa-clock"></i> Belum</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Aktivitas Terbaru -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-bolt" style="color: #f59e0b;"></i> Aktivitas Terkini</div>
        <div class="card-genz-subtitle">Log sistem terbaru</div>
      </div>
      <span class="badge-genz badge-baby-blue">Log</span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 14px;">
      <?php if (empty($recent_activities)): ?>
        <p style="color: var(--slate-light); font-size: 13px; text-align: center; padding: 20px;">Belum ada log aktivitas.</p>
      <?php else: ?>
        <?php foreach ($recent_activities as $act): ?>
          <div style="display: flex; gap: 12px; align-items: flex-start; padding-bottom: 12px; border-bottom: 1px solid var(--border-soft);">
            <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--baby-blue-light); color: var(--baby-blue-deep); display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0;">
              <i class="fas fa-bell"></i>
            </div>
            <div style="flex: 1; min-width: 0;">
              <div style="font-size: 13px; font-weight: 700; color: var(--dark-navy);">
                <?= htmlspecialchars($act['activity']) ?>
              </div>
              <div style="font-size: 12px; color: var(--slate-text); margin-top: 2px;">
                <?= htmlspecialchars($act['description']) ?>
              </div>
              <div style="font-size: 10.5px; color: var(--slate-light); margin-top: 4px;">
                <i class="far fa-clock"></i> <?= format_date($act['created_at'], true) ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Chart Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const ctx = document.getElementById('paymentTrendChart');
  if (!ctx) return;

  const gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 250);
  gradient.addColorStop(0, 'rgba(56, 189, 248, 0.45)');
  gradient.addColorStop(1, 'rgba(56, 189, 248, 0.02)');

  new Chart(ctx, {
    type: 'line',
    data: {
      labels: <?= json_encode($chart_labels) ?>,
      datasets: [
        {
          label: 'Iuran Lunas (Rp)',
          data: <?= json_encode($chart_lunas) ?>,
          borderColor: '#0284c7',
          backgroundColor: gradient,
          fill: true,
          tension: 0.4,
          borderWidth: 3,
          pointBackgroundColor: '#0284c7',
          pointBorderColor: '#ffffff',
          pointBorderWidth: 2,
          pointRadius: 5,
          pointHoverRadius: 7
        },
        {
          label: 'Belum Lunas (Rp)',
          data: <?= json_encode($chart_pending) ?>,
          borderColor: '#f43f5e',
          backgroundColor: 'transparent',
          borderDash: [5, 5],
          tension: 0.4,
          borderWidth: 2,
          pointBackgroundColor: '#f43f5e',
          pointRadius: 4
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: {
        mode: 'index',
        intersect: false
      },
      plugins: {
        legend: {
          position: 'top',
          labels: {
            boxWidth: 12,
            font: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: 600 },
            color: '#334155'
          }
        },
        tooltip: {
          backgroundColor: '#0f172a',
          titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: 700 },
          bodyFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12 },
          padding: 12,
          cornerRadius: 10,
          callbacks: {
            label: function(context) {
              return context.dataset.label + ': Rp ' + context.parsed.y.toLocaleString('id-ID');
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: {
            color: '#f1f5f9'
          },
          ticks: {
            color: '#94a3b8',
            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 },
            callback: function(value) {
              return 'Rp ' + (value / 1000).toLocaleString('id-ID') + 'k';
            }
          }
        },
        x: {
          grid: {
            display: false
          },
          ticks: {
            color: '#64748b',
            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: 600 }
          }
        }
      }
    }
  });
});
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
