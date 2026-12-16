# TIKETIN_APP

# TicketIn

TicketIn adalah aplikasi pemesanan tiket konser yang terdiri dari backend berbasis CodeIgniter 4 dan aplikasi mobile berbasis React Native dengan Expo.

## Struktur Proyek

```text
TIKETIN_APP/
├── backend/    # Backend API dan website (CodeIgniter 4)
├── mobile/     # Aplikasi mobile (React Native + Expo)
└── README.md
```

## Teknologi

**Backend**
- PHP
- CodeIgniter 4
- MySQL
- Composer

**Mobile**
- React Native
- Expo
- TypeScript
- Expo Router

## Persyaratan

Pastikan sudah menginstal:
- PHP dan Composer
- MySQL
- Node.js dan npm
- Git
- Expo Go (untuk pengujian di perangkat Android/iOS)

## 1. Clone Repository

```bash
git clone https://github.com/hannnz-02/TIKETIN_APP.git
cd TIKETIN_APP
```

## 2. Menjalankan Backend

Masuk ke folder backend:

```bash
cd backend
```

Instal dependency:

```bash
composer install
```

Salin file konfigurasi:

```powershell
Copy-Item env .env
```

Atur konfigurasi database di file `.env`:

```ini
database.default.hostname = localhost
database.default.database = ticketin_db
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Buat database `ticketin_db` melalui MySQL/phpMyAdmin.

Atur juga konfigurasi akun admin pada `.env`:

```ini
TICKETIN_ADMIN_EMAIL =
TICKETIN_ADMIN_PASSWORD =
TICKETIN_ADMIN_PHONE =
```

Jalankan migration:

```bash
php spark migrate
```

Jalankan seeder sesuai kebutuhan dan urutan dependensinya, dimulai dari `RolesSeeder`, kemudian data kategori, tiket, event, dan admin.

Contoh:

```bash
php spark db:seed RolesSeeder
```

Jalankan backend:

```bash
php spark serve --host 0.0.0.0
```

Backend berjalan pada port `8080`.

## 3. Menjalankan Mobile

Buka terminal baru dan masuk ke folder mobile:

```bash
cd mobile
```

Instal dependency:

```bash
npm ci
```

Salin konfigurasi:

```powershell
Copy-Item .env.example .env.local
```

Atur alamat backend pada `.env.local`:

```env
EXPO_PUBLIC_API_URL=http://ALAMAT_IP_KOMPUTER:8080
```

Ganti `ALAMAT_IP_KOMPUTER` dengan IP lokal komputer yang menjalankan backend.

Jalankan Expo:

```bash
npx expo start
```

Scan QR Code menggunakan Expo Go. Pastikan perangkat dan komputer terhubung ke jaringan Wi-Fi yang sama.

## Catatan Konfigurasi

- File `.env` dan `.env.local` tidak disertakan dalam repository.
- Jangan mengunggah password, API key, atau kredensial pribadi ke GitHub.
- Untuk deployment, gunakan URL backend yang dapat diakses publik dan konfigurasi database production.
- Jangan menggunakan `localhost` atau IP lokal komputer sebagai alamat API pada aplikasi yang sudah di-deploy.

## Repository

GitHub: https://github.com/hannnz-02/TIKETIN_APP
