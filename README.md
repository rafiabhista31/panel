# EastPanel

> **EastPanel** adalah panel kontrol hosting berbasis web buatan sendiri (custom cPanel) yang dibangun dengan PHP, MySQL, dan template UI [RuangAdmin](https://github.com/indrijunanda/RuangAdmin) (Bootstrap 4 + FontAwesome). Cocok untuk manajemen hosting lokal menggunakan [Laragon](https://laragon.org).

---

## ✨ Fitur

| Fitur | Keterangan |
|---|---|
| 🔐 Autentikasi | Login/logout dengan session, role admin & user |
| 📂 File Manager | Browse, upload, rename, hapus, edit file teks |
| 🗄️ Database Manager | Lihat dan kelola database MySQL |
| 👥 User Management | Tambah, edit, hapus pengguna (admin only) |
| 🌐 Domain Manager | Daftarkan domain & subdomain |
| 💾 Backup Manager | Kelola backup file dan database |
| 📊 Dashboard | Statistik sistem, grafik aktivitas, storage meter |
| 📋 Activity Log | Rekam jejak aktivitas pengguna |
| 👤 Profil | Update profil dan ganti password |

---

## ⚙️ Requirements

- **PHP** 7.4 atau lebih baru (8.x direkomendasikan)
- **MySQL** 5.7+ atau **MariaDB** 10.3+
- **Laragon** (atau Apache + PHP + MySQL stack sejenis)
- **PDO** extension (enabled by default di Laragon)
- **mod_rewrite** (Apache) untuk .htaccess

---

## 🚀 Instalasi

### 1. Download / Clone

```bash
# Clone ke direktori web Laragon
cd C:\laragon\www
git clone https://github.com/youruser/eastpanel.git eastpanel
```

Atau ekstrak ZIP ke `C:\laragon\www\eastpanel\`.

### 2. Pastikan RuangAdmin tersedia

Pastikan folder `RuangAdmin-master/` ada di dalam `eastpanel/`:

```
eastpanel/
└── RuangAdmin-master/
    ├── assets/
    └── ...
```

Download dari: [RuangAdmin GitHub](https://github.com/indrijunanda/RuangAdmin)

### 3. Jalankan Setup Wizard

Buka browser dan akses:

```
http://localhost/eastpanel/setup.php
```

Setup wizard akan:
- Membuat database `eastpanel_db`
- Membuat semua tabel yang diperlukan
- Memasukkan akun admin default
- Membuat direktori `storage/`

### 4. Login

Setelah setup selesai, akses:

```
http://localhost/eastpanel/login.php
```

### 5. Hapus setup.php

> ⚠️ **PENTING**: Hapus `setup.php` setelah instalasi selesai untuk keamanan!

```bash
del C:\laragon\www\eastpanel\setup.php
```

---

## 🔑 Kredensial Default

| Field | Nilai |
|---|---|
| **Username** | `admin` |
| **Password** | `admin123` |
| **Email** | `admin@eastpanel.local` |
| **Role** | Admin |

> ⚠️ Segera ganti password setelah login pertama!

---

## 📁 Struktur Direktori

```
eastpanel/
├── assets/
│   ├── css/
│   │   └── eastpanel.css        # Custom CSS EastPanel
│   └── js/
│       └── eastpanel.js         # Custom JS EastPanel
├── config/
│   └── config.php               # Konfigurasi database & app
├── includes/
│   ├── auth.php                 # Autentikasi helper
│   ├── header.php               # HTML head + navbar
│   ├── sidebar.php              # Sidebar navigasi
│   └── footer.php               # Footer + scripts
├── pages/
│   ├── dashboard.php            # Halaman dashboard
│   ├── file-manager.php         # Manajer file
│   ├── database.php             # Manajer database
│   ├── users.php                # Manajemen pengguna
│   ├── domains.php              # Manajer domain
│   ├── backup.php               # Manajer backup
│   └── profile.php              # Profil pengguna
├── storage/
│   ├── uploads/                 # File yang diupload
│   ├── backups/                 # File backup
│   └── temp/                   # File sementara
├── RuangAdmin-master/           # Template UI (Bootstrap 4)
├── index.php                    # Entry point (redirect ke dashboard/login)
├── login.php                    # Halaman login
├── logout.php                   # Logout handler
├── setup.php                    # Setup wizard (hapus setelah dipakai!)
├── .htaccess                    # Apache konfigurasi
└── README.md                    # Dokumentasi ini
```

---

## 🛠️ Teknologi

- **Backend**: PHP 7.4+ (PDO, sessions)
- **Database**: MySQL / MariaDB
- **Frontend**: Bootstrap 4, FontAwesome 5, jQuery 3
- **UI Template**: [RuangAdmin](https://github.com/indrijunanda/RuangAdmin)
- **Charts**: Chart.js
- **Tables**: DataTables
- **Dev Server**: Laragon

---

## 🔒 Keamanan

- Password di-hash dengan `PASSWORD_DEFAULT` (bcrypt)
- SQL injection dicegah dengan PDO prepared statements
- XSS dicegah dengan `htmlspecialchars()`
- Direktori sensitif dilindungi `.htaccess`
- Eksekusi PHP dinonaktifkan di folder uploads

---

## 📄 Lisensi

**MIT License**

Copyright (c) 2024 EastPanel Contributors

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.

---

*EastPanel — Custom cPanel Berbasis PHP & RuangAdmin*
