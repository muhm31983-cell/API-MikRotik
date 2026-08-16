# CyberITNet System - Network Operations Center (NOC) & Infrastructure Management System

**CyberITNet System** adalah platform manajemen, pemantauan, dan otomasi jaringan enterprise terintegrasi API MikroTik RouterOS. Built with **Laravel 12, PHP 8.3+, & Tailwind CSS**.

---

## 📌 1. Fitur Utama CyberITNet System

- 📊 **Dashboard NOC Real-time**: Visualisasi performa seluruh router (CPU, RAM, Temp, Uptime), status interface, dan indikator SLA.
- 🖧 **Multi-Device RouterOS Management**: Manajemen terpusat untuk banyak router MikroTik (CCR, CRS, RB Series).
- 🔌 **Interface & Bandwidth Monitoring**: Pemantauan traffic port Ethernet/VLAN real-time (RX/TX Bytes & Packets).
- 🌐 **Internet SLA Monitoring**: Automated ICMP Ping monitoring ke provider Internet/Gateway dengan log latency & packet loss.
- 🗺️ **Topologi Jaringan Visual**: Peta topologi hierarkis jaringan dari Internet ISP -> Core Router -> Distribution -> Access Devices.
- 🚨 **Alert & Incident Ticketing**: Deteksi dini kegagalan koneksi, spike traffic, overheat CPU, serta manajemen tiket insiden.
- 🛡️ **Keamanan & Ancaman Jaringan**: Deteksi aktivitas anomali, Port Scanning, Bruteforce API/SSH, dan manajemen IP Blacklist.
- ⚙️ **Auto Config & Backup**: Perbandingan diff konfigurasi RouterOS, eksekusi template massal, dan otomatisasi backup.
- 📡 **Auto Discovery Scanner**: Pemindaian subnet IP otomatis untuk menemukan perangkat baru di jaringan.
- 🤖 **AI Troubleshooting Assistant**: Diagnosa otomatis masalah jaringan berbasis kecerdasan buatan.

---

## 🛠️ 2. Persyaratan Sistem (Requirements)

- **PHP**: 8.3+
- **Composer**: v2.x
- **Database**: SQLite / MySQL 8.0+ / MariaDB
- **Router MikroTik**: RouterOS v6.x / v7.x (Akses API Port 8728 / 8729 diaktifkan)

---

## 🚀 3. Langkah Instalasi & Setup

### A. Clone & Install Dependensi
```bash
git clone <repository_url>
cd Mikrotik-Api-main
composer install
```

### B. Konfigurasi Environment (`.env`)
```bash
cp .env.example .env
php artisan key:generate
```

### C. Migration & Database Seeding
```bash
php artisan migrate --force
php artisan db:seed --force
```

### D. Kredensial Login Default
- **URL**: `http://localhost:8000/login`
- **Email**: `admin@example.com`
- **Password**: `password`

---

## 🌐 4. Konfigurasi API di RouterOS MikroTik

Jalankan perintah berikut di Terminal MikroTik (Winbox / SSH):

```routeros
# 1. Aktifkan Service API RouterOS (Port 8728)
/ip service enable api

# 2. Buat Group API khusus
/user group add name=cyberitnet_group policy=read,write,api

# 3. Buat User API khusus CyberITNet
/user add name=api_cyberitnet group=cyberitnet_group password=PasswordCyberITNet123
```

---

## ⚡ 5. Menjalankan Aplikasi Web

```bash
php artisan serve
```
Akses aplikasi di browser pada: **`http://127.0.0.1:8000`**

---

&copy; {{ date('Y') }} **CyberITNet System**. Enterprise Network Operations Center Platform.
