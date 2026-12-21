# EastPanel — Custom cPanel Berbasis RuangAdmin + PHP

## Deskripsi

Membangun **cPanel kustom bernama "EastPanel"** menggunakan template RuangAdmin (Bootstrap 4) sebagai frontend, dengan backend PHP murni. cPanel ini difokuskan untuk manajemen **Website/Hosting** dengan fitur-fitur lengkap layaknya cPanel sungguhan.

## Arsitektur Proyek

```
eastpanel/
├── RuangAdmin-master/      ← Asset template (CSS, JS, vendor)
├── config/
│   └── config.php          ← Konfigurasi global & koneksi DB
├── includes/
│   ├── auth.php            ← Session & autentikasi
│   ├── header.php          ← Layout header + topbar
│   ├── sidebar.php         ← Sidebar navigasi
│   └── footer.php          ← Footer + script JS
├── pages/
│   ├── dashboard.php       ← Dashboard utama
│   ├── file-manager.php    ← File Manager
│   ├── database.php        ← Database Manager
│   ├── users.php           ← User Management
│   ├── domains.php         ← Domain Manager
│   ├── backup.php          ← Backup Manager
│   └── profile.php         ← Profile & Settings
├── api/                    ← AJAX endpoint PHP
│   ├── files.php           ← API operasi file
│   ├── database.php        ← API operasi database
│   ├── users.php           ← API operasi user
│   └── backup.php          ← API operasi backup
├── index.php               ← Entry point (redirect ke login/dashboard)
└── login.php               ← Halaman login
```

## Proposed Changes

---

### 1. Konfigurasi & Auth System

#### [NEW] config/config.php
- Koneksi MySQL (PDO)
- Konstanta path dan nama aplikasi
- Session konfigurasi

#### [NEW] includes/auth.php
- Fungsi `checkLogin()` — cek session aktif
- Fungsi `login($user, $pass)` — autentikasi
- Fungsi `logout()` — hapus session

---

### 2. Layout Partials (Header, Sidebar, Footer)

#### [NEW] includes/sidebar.php
Sidebar RuangAdmin dikustomisasi dengan menu cPanel:
- 🏠 Dashboard
- 📁 File Manager
- 🗄️ Database Manager
- 👥 User Management
- 🌐 Domain Manager
- 💾 Backup Manager
- ⚙️ Profile & Settings

#### [NEW] includes/header.php
- Topbar dengan nama user, notifikasi, dan tombol logout
- Breadcrumb dinamis

#### [NEW] includes/footer.php
- Script vendor JS
- Script custom

---

### 3. Halaman-halaman Utama

#### [NEW] login.php
- Form login modern dengan validasi PHP
- Redirect ke dashboard jika sudah login
- Animasi dan styling premium

#### [NEW] index.php
- Entry point: redirect ke dashboard atau login

#### [NEW] pages/dashboard.php
- Statistik card: jumlah file, database, user, domain
- Grafik penggunaan storage (Chart.js)
- Tabel aktivitas terbaru
- Widget informasi server (PHP versi, status MySQL)

#### [NEW] pages/file-manager.php
- Tampilan direktori tree
- Upload file (drag & drop)
- Buat folder baru
- Rename, delete file/folder
- Download file
- Edit file teks (code editor inline)

#### [NEW] pages/database.php
- List semua database MySQL
- Buat database baru
- Hapus database
- Buat user database & assign privilege
- Export database (mysqldump simulation)

#### [NEW] pages/users.php
- Tabel daftar user dengan DataTables
- Tambah user baru (modal form)
- Edit user (email, role, password)
- Hapus user
- Toggle status aktif/nonaktif

#### [NEW] pages/domains.php
- List domain/subdomain (data simulasi di file JSON)
- Tambah domain/subdomain baru
- Status domain (aktif/tidak)
- SSL status badge
- Hapus domain

#### [NEW] pages/backup.php
- List backup yang tersedia
- Buat backup baru (simulasi progress bar)
- Download backup
- Restore backup
- Jadwal backup otomatis (konfigurasi)

#### [NEW] pages/profile.php
- Form edit profil (nama, email, avatar)
- Form ganti password dengan validasi
- Informasi akun

---

### 4. API Endpoints (AJAX)

#### [NEW] api/files.php
- `action=list` — list isi direktori
- `action=upload` — upload file
- `action=delete` — hapus file/folder
- `action=mkdir` — buat folder
- `action=rename` — rename file/folder
- `action=read` — baca konten file
- `action=write` — simpan konten file

#### [NEW] api/database.php
- `action=list` — list database
- `action=create` — buat database
- `action=drop` — hapus database

#### [NEW] api/users.php
- `action=list` — list user
- `action=create` — tambah user
- `action=update` — edit user
- `action=delete` — hapus user
- `action=toggle` — toggle status

#### [NEW] api/backup.php
- `action=list` — list backup
- `action=create` — buat backup
- `action=delete` — hapus backup

---

### 5. Database Schema

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    status TINYINT(1) DEFAULT 1,
    avatar VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE domains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    domain VARCHAR(255) NOT NULL,
    type ENUM('domain', 'subdomain') DEFAULT 'domain',
    ssl TINYINT(1) DEFAULT 0,
    status TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE backups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    filename VARCHAR(255) NOT NULL,
    size VARCHAR(50),
    type ENUM('full', 'database', 'files') DEFAULT 'full',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255),
    details TEXT,
    ip_address VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## Desain & Styling

- **Warna utama**: Gradient biru-ungu premium (#3b2d8f → #6c5ce7)
- **Sidebar**: Dark mode dengan icon warna-warni
- **Cards**: Glassmorphism effect dengan shadow
- **Animasi**: Fade-in pada setiap halaman, hover effects
- **Font**: Inter dari Google Fonts
- **Mode**: Light dengan aksen warna cerah

---

## Verification Plan

### Setup Database
1. Jalankan SQL schema di phpMyAdmin (Laragon)
2. Update `config/config.php` dengan kredensial DB

### Manual Testing
1. Login dengan akun admin default
2. Navigasi semua halaman
3. Test upload file di File Manager
4. Test buat database di Database Manager
5. Test tambah/edit/hapus user

> [!IMPORTANT]
> Database MySQL harus aktif di Laragon. Pastikan service MySQL running sebelum membuka aplikasi.

> [!NOTE]
> File Manager akan beroperasi di dalam direktori proyek (`eastpanel/`) sebagai root directory untuk keamanan. Tidak akan bisa mengakses direktori di luar root.
