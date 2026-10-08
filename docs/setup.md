# Setup Project

Dokumen ini berisi langkah-langkah untuk menjalankan project **Metronix** di komputer lokal.

## 1. Clone Repository

Clone repository Metronix dari GitHub:

```bash
git clone https://github.com/SyahrizalFarhan/metronix.git
```

Setelah selesai, folder `metronix` akan dibuat di lokasi saat ini.

---

## 2. Masuk ke Folder Laravel

Karena Metronix menggunakan struktur monorepo, aplikasi Laravel berada di dalam folder `apps/web`.

```bash
cd metronix/apps/web
```

Pastikan di dalam folder tersebut terdapat file seperti:

```text
artisan
composer.json
package.json
.env.example
```

---

## 3. Install Dependency

Install dependency PHP menggunakan Composer:

```bash
composer install
```

Kemudian install dependency JavaScript menggunakan NPM:

```bash
npm install
```

---

## 4. Membuat File Environment

Salin file `.env.example` menjadi `.env`.

```bash
cp .env.example .env
```

> **Windows:** Jika perintah `cp` tidak dapat digunakan, kamu dapat menyalin `.env.example` secara manual dan mengubah namanya menjadi `.env`.

File `.env` digunakan untuk menyimpan konfigurasi lokal seperti database, aplikasi, dan environment.

---

## 5. Generate Application Key

Generate application key Laravel:

```bash
php artisan key:generate
```

Jika berhasil, Laravel akan memperbarui nilai:

```env
APP_KEY=
```

menjadi application key yang digunakan oleh aplikasi.

---

## 6. Konfigurasi Database

Sebelum menjalankan migration, buat database untuk Metronix di MySQL.

Kemudian buka file:

```text
apps/web/.env
```

Sesuaikan konfigurasi database, contohnya:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=metronix_db
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan konfigurasi MySQL di komputer masing-masing.

---

## 7. Menjalankan Migration

Setelah database dikonfigurasi, jalankan migration:

```bash
php artisan migrate
```

Migration akan membuat tabel yang diperlukan oleh aplikasi ke dalam database.

---

## 8. Menjalankan Project

Jalankan project menggunakan:

```bash
composer run dev
```

Perintah ini digunakan untuk menjalankan environment development Laravel.

Setelah berhasil, buka alamat yang ditampilkan di terminal, biasanya:

```text
http://localhost:8000
```

---

# Urutan Setup

Jika project sudah di-clone, secara sederhana urutannya adalah:

```text
Clone Repository
       ↓
Masuk ke apps/web
       ↓
composer install
       ↓
npm install
       ↓
Buat .env
       ↓
php artisan key:generate
       ↓
Konfigurasi Database
       ↓
php artisan migrate
       ↓
composer run dev
       ↓
Metronix berjalan
```

# Quick Setup

Untuk setup berikutnya, setelah repository sudah di-clone dan konfigurasi `.env` sudah tersedia:

```bash
cd metronix/apps/web

composer install
npm install

php artisan key:generate
php artisan migrate

composer run dev
```

> **Catatan:** `php artisan key:generate` hanya diperlukan ketika file `.env` baru dibuat atau application key belum tersedia.