# Deskora

## 1. Overview

Deskora adalah aplikasi toko online untuk perlengkapan meja dan ruang kerja. Pengunjung dapat melihat katalog, memilih jumlah produk, mengelola keranjang tanpa membuat akun, melakukan checkout, menggunakan simulasi pembayaran, dan melacak pesanan. Admin dapat mengelola produk, kategori, stok, serta status pesanan melalui dashboard.

## 2. Tech stack

| Teknologi | Penggunaan dan alasan |
|---|---|
| Next.js 15, React 19, TypeScript | Antarmuka storefront dan admin; rendering server membantu menyajikan katalog, sedangkan TypeScript membantu menjaga konsistensi tipe data. |
| Tailwind CSS | Penyusunan tampilan responsif langsung pada komponen dengan iterasi UI yang cepat. |
| Laravel 12 / PHP 8.2 | REST API, validasi request, aturan bisnis, serta autentikasi admin menggunakan Sanctum. |
| PostgreSQL | Basis data relasional untuk katalog, inventori, keranjang, dan pesanan. |
| Docker Compose | Menjalankan frontend, API, scheduler, dan database lokal dengan konfigurasi yang konsisten. |
| Vercel dan Railway | Hosting frontend dan API pada lingkungan staging yang terpisah. |

## 3. Menjalankan project secara lokal

### Persyaratan

- Docker Desktop atau Docker Engine dengan Docker Compose v2.
- Git untuk mengambil source code.

### Instalasi dan konfigurasi environment

Dari root repository:

```sh
git clone <URL_REPOSITORY>
cd deskora-minishop
cp .env.example .env
```

Edit `.env` sebelum menjalankan aplikasi. Isi setidaknya password database lokal dan kredensial admin lokal. Contoh variabel yang digunakan:

```dotenv
POSTGRES_PASSWORD=password-lokal-anda
DESKORA_ADMIN_EMAIL=admin@deskora.id
DESKORA_ADMIN_PASSWORD=password-admin-lokal
```

Jangan gunakan password lokal tersebut pada layanan publik. Variabel tambahan dan port dapat dilihat pada `.env.example` serta `compose.yaml`.

### Menjalankan aplikasi dan seed katalog demo

```sh
docker compose up -d --build
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan db:seed --force
```

Seeder utama membuat akun admin dari `DESKORA_ADMIN_EMAIL` dan `DESKORA_ADMIN_PASSWORD`, lalu memanggil seeder katalog demo yang idempotent. Seeder katalog mengisi kategori, produk, dan stok awal.

- Storefront: <http://localhost:3001>
- Admin: <http://localhost:3001/admin/login>
- API health: <http://localhost:8000/api/health>
- Base API: <http://localhost:8000/api>

Perintah pemeriksaan:

```sh
docker compose ps
docker compose exec backend php artisan migrate:status
docker compose exec backend ./vendor/bin/phpunit
docker compose exec frontend npm run typecheck
```

## 4. Endpoint API

Base URL lokal: `http://localhost:8000/api`. Respons sukses umumnya berbentuk `{"success":true,"message":"...","data":...}`. Error validasi mengembalikan HTTP `422`. Endpoint admin membutuhkan header `Authorization: Bearer <token>` setelah login. Keranjang guest menggunakan cookie capability; checkout dan pelacakan pesanan menggunakan token capability sesuai respons API.

| Method | Endpoint | Contoh request | Fungsi / contoh respons singkat |
|---|---|---|---|
| GET | `/health` | — | Status layanan, misalnya `{"success":true,"data":{"status":"healthy"}}`. |
| GET | `/categories` | — | Mengambil kategori aktif. |
| GET | `/products?search=mat&page=1` | — | Mencari dan mengambil produk secara paginasi. Respons memuat `data` dan `meta`. |
| GET | `/products/{slug}` | — | Detail produk, kategori, harga, dan ketersediaan stok. |
| GET | `/cart` | Cookie cart | Membaca keranjang guest, termasuk baris produk dan quantity. |
| POST | `/cart/items` | `{"product_id":"<uuid>","quantity":2}` | Menambahkan produk ke keranjang. |
| PATCH | `/cart/items/{itemId}` | `{"quantity":3}` | Mengubah quantity pada satu baris keranjang. |
| DELETE | `/cart/items/{itemId}` | — | Menghapus satu baris keranjang. |
| POST | `/checkout` | `{"full_name":"Demo User","email":"demo@example.test","phone":"08123456789","shipping_address":"Alamat demo"}` | Membuat pesanan guest; respons memberikan informasi/token untuk proses berikutnya. |
| GET | `/orders/track/{trackingToken}` | — | Mengambil status pesanan menggunakan token pelacakan. |
| GET | `/orders/{orderId}/payment` | — | Membaca instruksi pembayaran simulasi dengan capability token pesanan. |
| PATCH | `/orders/{orderId}/payment/method` | `{"payment_method":"e_wallet"}` | Memilih metode pembayaran simulasi. |
| POST | `/orders/{orderId}/payment/confirm` | — | Mengonfirmasi pembayaran simulasi sebelum batas waktunya. |
| POST | `/admin/auth/login` | `{"email":"admin@deskora.id","password":"<password-lokal>"}` | Login admin; respons mengandung `data.token` untuk bearer authentication. |
| GET, POST | `/admin/categories` | `POST`: `{"name":"Aksesori","description":"Contoh"}` | Membaca daftar atau membuat kategori (admin). Endpoint kategori juga mendukung GET detail, PATCH/PUT, dan DELETE. |
| GET, POST | `/admin/products` | `POST`: `{"name":"Produk demo","sku":"DEMO-101","category_id":"<uuid>","price":100000,"initial_stock":5}` | Membaca daftar atau membuat produk (admin). Endpoint produk juga mendukung GET detail, PATCH/PUT, dan DELETE/arsip. |
| GET | `/admin/inventory` | — | Membaca stok (admin). Penyesuaian dilakukan melalui POST `/admin/inventory/{inventoryId}/adjustments` dengan `{"quantity_change":1,"reason":"Restock"}`; pergerakan stok dapat dibaca lewat `/admin/inventory/{inventoryId}/movements`. |
| GET, PATCH | `/admin/orders` | `PATCH /admin/orders/{orderId}/status`: `{"order_status":"shipped"}` | Membaca daftar/detail pesanan dan memperbarui status pesanan (admin). Order bukan resource CRUD penuh pada dashboard. |
| GET | `/admin/dashboard?days=30` | — | Ringkasan katalog, pesanan, pembayaran, dan analitik admin. |

Contoh membaca katalog:

```sh
curl http://localhost:8000/api/products
```

Contoh respons produk (disingkat):

```json
{
  "success": true,
  "message": "Products retrieved",
  "data": [{"id": "<uuid>", "name": "Orbit Felt Desk Mat", "price": "349000.00", "available": true}],
  "meta": {"current_page": 1, "last_page": 1, "per_page": 12, "total": 1}
}
```

Daftar lengkap subroute admin, filter, field request, dan detail token capability tersedia pada [`docs/API.md`](docs/API.md). Pembayaran pada aplikasi ini hanya simulasi dan tidak memproses uang sungguhan.

## 5. Known limitations

- Pembayaran masih simulasi; belum terhubung ke payment gateway, kurir, tarif ongkir, maupun proses fulfillment sungguhan.
- **Media storage untuk unggah foto dari lokal belum memadai untuk deployment ter-host.** File upload saat ini disimpan pada disk lokal aplikasi; filesystem container dapat bersifat sementara dan tidak otomatis dibagi antar-replica. Belum ada object storage persisten seperti S3/R2 atau layanan media terkelola. Karena itu, foto yang diunggah dapat hilang saat container diganti atau tidak tersedia konsisten di semua replica. Untuk penggunaan hosted yang andal, perlu mengonfigurasi media storage persisten beserta URL publik/CDN.
- Fitur gambar dari URL Unsplash tersedia pada alur produk, tetapi bukan pengganti penyimpanan dan pengelolaan media produksi.
- Katalog demo di-seed, tetapi tidak menyediakan data pesanan pelanggan yang representatif; buat pesanan melalui checkout guest untuk menguji alur tersebut.
- Automated browser end-to-end tests, pengujian lintas perangkat/browser, dan load test belum disiapkan secara menyeluruh.
- Backup, observability, alert operasional, dan pengaturan domain khusus belum termasuk cakupan demo.
- Pengaturan stok memiliki riwayat pergerakan; perubahan stok yang dibatalkan tetap tercatat sebagai dua pergerakan audit.
