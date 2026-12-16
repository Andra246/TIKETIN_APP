# TIKETIN APP

Aplikasi pemesanan tiket konser K-Pop berbasis web dan mobile. Proyek ini terdiri dari backend menggunakan CodeIgniter 4 dan aplikasi mobile menggunakan React Native dengan Expo.

## Teknologi yang Digunakan

### Backend
- PHP
- CodeIgniter 4
- MySQL
- Composer

### Mobile
- React Native
- Expo
- TypeScript
- Node.js dan npm

## Struktur Proyek

```text
TIKETIN_APP/
├── backend/             # Backend API CodeIgniter 4
│   ├── app/
│   ├── public/
│   ├── tests/
│   ├── writable/
│   ├── env
│   └── composer.json
│
├── mobile/              # Aplikasi mobile React Native
│   ├── app/
│   ├── assets/
│   ├── src/
│   ├── package.json
│   └── .env.example
│
├── .gitignore
└── README.md
```

## Persyaratan

Pastikan perangkat sudah memiliki:
- PHP dan ekstensi yang dibutuhkan CodeIgniter 4.
- Composer.
- MySQL atau XAMPP.
- Node.js dan npm.
- Expo Go pada perangkat Android/iOS (jika ingin menjalankan aplikasi melalui HP).

## 1. Clone Repository

Clone repository ke komputer:

```bash
git clone https://github.com/hannnz-02/TIKETIN_APP.git
```

Masuk ke direktori proyek:

```bash
cd TIKETIN_APP
```

## 2. Menjalankan Backend

### A. Masuk ke folder backend

```bash
cd backend
```

### B. Install dependencies

```bash
composer install
```

### C. Konfigurasi environment

Salin file `env` menjadi `.env`.

Windows PowerShell:

```powershell
Copy-Item env .env
```

Linux/macOS:

```bash
cp env .env
```

Buka file `.env`, kemudian sesuaikan konfigurasi database:

```ini
database.default.hostname = localhost
database.default.database = ticketin_db
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Buat database dengan nama `ticketin_db` melalui phpMyAdmin atau MySQL.

Tambahkan konfigurasi akun admin pada `.env`:

```ini
TICKETIN_ADMIN_EMAIL = admin@example.com
TICKETIN_ADMIN_PASSWORD = password-admin
TICKETIN_ADMIN_PHONE = 08xxxxxxxxxx
```

Ganti nilai tersebut dengan kredensial admin yang ingin digunakan. Jangan membagikan atau mengunggah file `.env` ke repository.

### D. Jalankan migration

Pastikan MySQL sudah aktif, kemudian jalankan:

```bash
php spark migrate
```

### E. Jalankan seeder

Jalankan seeder secara berurutan:

```bash
php spark db:seed RolesSeeder
php spark db:seed EventCategoriesSeeder
php spark db:seed EventsSeeder
php spark db:seed TicketCategoriesSeeder
php spark db:seed AdminSeeder
```

Pastikan konfigurasi `TICKETIN_ADMIN_EMAIL` dan `TICKETIN_ADMIN_PASSWORD` sudah diisi sebelum menjalankan `AdminSeeder`.

Seeder data awal ini ditujukan untuk database baru yang masih kosong.

### F. Jalankan backend

```bash
php spark serve --host 0.0.0.0
```

Secara default, backend berjalan pada:

```text
http://localhost:8080
```

Backend API dapat diakses melalui:

```text
http://localhost:8080/api/v1
```

Untuk menguji endpoint, misalnya:

```text
http://localhost:8080/api/v1/events
```

## 3. Menjalankan Aplikasi Mobile

Buka terminal baru, kemudian masuk ke folder utama proyek:

```bash
cd TIKETIN_APP/mobile
```

### A. Install dependencies

```bash
npm ci
```

### B. Konfigurasi API URL

Salin file `.env.example` menjadi `.env.local`.

Windows PowerShell:

```powershell
Copy-Item .env.example .env.local
```

Linux/macOS:

```bash
cp .env.example .env.local
```

Buka `.env.local`, kemudian sesuaikan alamat backend.

Contoh jika backend berjalan di komputer lokal:

```env
EXPO_PUBLIC_API_URL=http://192.168.1.6:8080
```

Ganti `192.168.1.6` dengan alamat IP lokal komputer yang menjalankan backend.

**Catatan:**
- Pastikan HP dan komputer terhubung ke jaringan Wi-Fi yang sama.
- Gunakan alamat IP komputer, bukan `localhost`, jika aplikasi dijalankan melalui HP.
- Pastikan backend sedang berjalan.
- Jika backend sudah di-deploy, gunakan URL domain backend yang dapat diakses publik dan menggunakan HTTPS.

### C. Jalankan aplikasi

```bash
npx expo start
```

Setelah Expo berjalan:
- Scan QR code menggunakan Expo Go untuk menjalankan aplikasi di HP.
- Tekan `a` untuk menjalankan melalui Android Emulator jika tersedia.
- Tekan `w` untuk menjalankan versi web jika didukung.

## 4. Alur Menjalankan Proyek

Untuk menjalankan aplikasi secara lokal, lakukan langkah berikut:

1. Aktifkan MySQL melalui XAMPP.
2. Jalankan backend dari folder `backend`.
3. Pastikan konfigurasi API URL pada `mobile/.env.local` sudah sesuai.
4. Jalankan aplikasi mobile dari folder `mobile`.
5. Buka aplikasi melalui Expo Go atau emulator.

## 5. Konfigurasi untuk Deployment

Jika aplikasi akan dijalankan pada server atau VPS:

- Siapkan server dengan PHP, Composer, dan MySQL.
- Upload atau clone repository pada server.
- Jalankan `composer install` pada folder backend.
- Buat database dan sesuaikan konfigurasi `.env`.
- Jalankan migration dan seeder pada database baru.
- Konfigurasikan web server agar mengarah ke folder `backend/public`.
- Jalankan atau konfigurasikan backend agar dapat diakses melalui domain.
- Ubah `EXPO_PUBLIC_API_URL` pada konfigurasi mobile agar mengarah ke domain backend.
- Gunakan HTTPS untuk koneksi API pada lingkungan production.

Jangan menggunakan `localhost` atau IP lokal komputer sebagai alamat API untuk aplikasi yang akan digunakan dari luar jaringan lokal.

## 6. Catatan Penting

- File `.env` dan `.env.local` tidak disertakan dalam repository karena berisi konfigurasi lokal dan informasi sensitif.
- File `vendor/` dan `node_modules/` tidak disertakan. Install dependencies menggunakan Composer dan npm setelah clone.
- Sesuaikan konfigurasi database dan API URL dengan lingkungan masing-masing.
- Jangan mengunggah password, API key, atau kredensial pribadi ke GitHub.

## Repository

GitHub: https://github.com/hannnz-02/TIKETIN_APP
