# 🎀 Arisan Gen Z - Aplikasi Manajemen Arisan Modern & Clean

Aplikasi Web Manajemen Arisan dengan konsep modern, clean, minimalis, dan Gen Z-friendly yang dibangun menggunakan **PHP Native tanpa framework** dan **MySQL (PDO)**.

---

## 🌟 Fitur Utama

1. **Desain Modern & Gen Z-Friendly**:
   - Palette warna: Dominan **Putih + Baby Blue + Soft Blue + Dark Navy**.
   - Komponen rounded (`border-radius` modern), kartu dengan soft shadow ambient, dan micro-animations halus.
   - Responsif untuk layar Laptop, Tablet, dan Smartphone (dengan navigasi drawer mobile / hamburger menu).
   - Animasi confetti interaktif saat pemenang giliran arisan terundi.

2. **Sistem Autentikasi & Keamanan**:
   - Login berbasis PHP Session.
   - Input username/email dengan fitur **Show/Hide password**.
   - Hashing password dengan `password_hash()` dan verifikasi `password_verify()`.
   - PDO Prepared Statements untuk pencegahan SQL Injection di seluruh query.
   - Sanitasi input dan proteksi akses halaman (`require_login()`).

3. **Dashboard Interaktif**:
   - Sapaan ramah pengguna (contoh: *"Hi, Uza! 👋"* dan *"Let's keep the arisan going! 💙"*).
   - 4 Kartu Statistik: Total Anggota, Total Uang Terkumpul, Arisan Berjalan, Status Pembayaran (Lunas vs Belum Lunas).
   - Kartu Spotlight Pemenang Giliran Terakhir.
   - Grafik interaktif perkembangan arus iuran bulanan menggunakan **Chart.js**.
   - Log aktivitas sistem terkini.

4. **Manajemen Anggota (CRUD)**:
   - Tambah, Edit, Hapus (dengan konfirmasi modal), dan Detail profil anggota.
   - Filter status (Semua / Aktif / Nonaktif) dan live instant search table.
   - Dukungan unggah foto profil (JPG, PNG, WEBP) dengan fallback avatar inisial otomatis.
   - Ringkasan riwayat partisipasi dan kemenangan per anggota.

5. **Manajemen Arisan (CRUD)**:
   - Tambah, Edit, Hapus, dan Detail Program Arisan.
   - Pengaturan nominal iuran, periode (Bulanan / Mingguan), tanggal mulai & selesai.
   - Pemilihan anggota peserta arisan secara multi-select checkbox.
   - Visual progress bar giliran arisan yang telah terlaksana.

6. **Manajemen Pembayaran Iuran**:
   - Pencatatan pembayaran dengan nomor invoice otomatis (contoh: `INV-202602-001`).
   - Auto-fill nominal iuran saat memilih program arisan.
   - Status pembayaran: **Lunas** / **Belum Lunas**.
   - Filter berdasarkan arisan dan status.

7. **Sistem Undian / Giliran Arisan (Lottery Engine)**:
   - Penentuan pemenang secara acak menggunakan fungsi acak PHP native yang aman.
   - Pemfilteran otomatis: Anggota yang sudah pernah menang pada periode arisan yang sama **tidak akan terpilih kembali**.
   - Penyimpanan otomatis ke tabel `turns`.
   - Efek perayaan pemenang dengan confetti interaktif.

8. **Riwayat Lengkap**:
   - Tab Riwayat Pembayaran, Tab Riwayat Pemenang / Giliran, dan Tab Arsip Arisan yang Selesai.
   - Filter berdasarkan nama arisan, anggota, dan status.

9. **Laporan & Rekapitulasi**:
   - Rekap total anggota, total iuran lunas, total tunggakan, serta anggota yang sudah vs belum mendapat giliran.
   - Fitur **Cetak Langsung (Print Preview)** dengan CSS print yang rapi.
   - **Export Excel (.xls / SpreadsheetML)** dengan styling header baby blue.
   - **Export Word (.doc)** lengkap dengan kop dokumen, tabel data bergaris, dan kolom tanda tangan pengelola.

10. **Import & Export Excel**:
    - **Export Excel** untuk data Anggota, Pembayaran, Arisan, dan Laporan Keuangan.
    - **Import Excel/CSV** dengan validasi format, pemeriksaan data baris demi baris, laporan nomor baris yang bermasalah, serta fitur **Unduh Template CSV** contoh.

11. **Pengaturan Akun**:
    - Perbarui nama, username, dan email.
    - Fitur ganti password dengan verifikasi password lama dan konfirmasi password baru.
    - Informasi lingkungan sistem (PHP, MySQL, Base URL).

---

## 🚀 Panduan Menjalankan Aplikasi

### 1. Menggunakan Laragon / XAMPP:
1. Tempatkan folder `arisan-app` ke dalam direktori web server:
   - Laragon: `C:\laragon\www\arisan-app` (atau jalankan langsung dari path workspace dokumen ini).
   - XAMPP: `C:\xampp\htdocs\arisan-app`.
2. Buka **phpMyAdmin** atau console MySQL di Laragon / XAMPP.
3. Buat database baru bernama `db_arisan` atau import langsung file [database.sql](file:///c:/Users/LENOVO/OneDrive/Documents/VSCode-latihan-belajar/arisan-app/database.sql):
   ```bash
   mysql -u root -p db_arisan < database.sql
   ```
4. Buka browser dan akses URL:
   - Jika di Laragon/XAMPP htdocs: `http://localhost/arisan-app/`
   - Atau langsung dari folder latihan: `http://localhost/VSCode-latihan-belajar/arisan-app/`

### 2. Menggunakan PHP Built-in Server (Cepat):
Buka terminal / PowerShell di dalam folder `arisan-app`, lalu jalankan:
```bash
php -S 127.0.0.1:8000
```
Buka browser dan buka:
👉 **`http://127.0.0.1:8000`**

---

## 🔑 Akun Demo Login

| Username | Password | Hak Akses | Nama Lengkap |
| :--- | :--- | :--- | :--- |
| **`uza`** | `admin123` | Administrator | Uza |
| **`admin`** | `admin123` | Administrator | Administrator |

*(Password tersimpan aman di database menggunakan `password_hash(PASSWORD_BCRYPT)`)*

---

## 📁 Struktur Direktori

```
arisan-app/
├── config/
│   └── database.php       # Konfigurasi database PDO & helper base_url dinamis
├── auth/
│   ├── login.php          # Halaman login baby blue dengan show/hide password
│   └── logout.php         # Penghancur sesi & redirect
├── dashboard/
│   └── index.php          # Dashboard utama, stat cards, dan Chart.js
├── members/
│   ├── index.php          # Daftar anggota dengan live search & filter
│   ├── create.php         # Form tambah anggota & upload foto profil
│   ├── edit.php           # Form edit data anggota
│   ├── detail.php         # Profil lengkap anggota, rekap iuran & kemenangan
│   └── delete.php         # Handler hapus anggota
├── arisan/
│   ├── index.php          # Daftar circle arisan & progress bar
│   ├── create.php         # Form buat arisan & pilih anggota
│   ├── edit.php           # Form edit arisan & kelola anggota
│   ├── detail.php         # Arisan Control Hub & status undian anggota
│   └── delete.php         # Handler hapus arisan
├── payments/
│   ├── index.php          # Daftar riwayat transaksi pembayaran
│   ├── create.php         # Form catat pembayaran dengan nomor invoice auto
│   ├── edit.php           # Form edit status pembayaran
│   └── delete.php         # Handler hapus pembayaran
├── turns/
│   └── index.php          # Sistem undian acak (random PHP) & reveal confetti
├── history/
│   └── index.php          # Tab Riwayat: Pembayaran, Pemenang, Arisan Selesai
├── reports/
│   └── index.php          # Laporan keuangan, tombol print, excel, dan word
├── export/
│   ├── excel.php          # Generator export Excel (SpreadsheetML XML ber-styling)
│   └── word.php           # Generator export Microsoft Word (.doc)
├── import/
│   └── excel.php          # Import Excel/CSV dengan validator & unduh template
├── settings/
│   └── index.php          # Pengaturan akun & ganti password
├── includes/
│   ├── header.php         # Head HTML, CSS & Google Font import
│   ├── sidebar.php        # Navigasi sidebar Gen Z
│   ├── navbar.php         # Topbar responsif dengan badge tanggal
│   ├── footer.php         # Penutup HTML & script
│   └── functions.php      # Helper rupiah, tanggal, invoice, csrf, logger
├── assets/
│   ├── css/
│   │   └── style.css      # Design system CSS: White + Baby Blue + Dark Navy
│   ├── js/
│   │   └── main.js        # Mobile drawer, modal, live filter, confetti
│   └── images/
├── uploads/
│   └── avatars/           # Direktori penyimpanan foto profil
├── database.sql           # Skema database MySQL lengkap + dummy data ready-to-use
└── index.php              # Entry point utama (auto-redirect login / dashboard)
```
