# Panduan Deployment & Instalasi Produksi

Dokumen ini memuat panduan deployment backend Sistem Informasi Manajemen Pengiriman Barang PT. Antar Barang.

---

## 1. Kebutuhan Sistem Minimum

* **PHP**: Versi 8.2 atau lebih tinggi (Direkomendasikan PHP 8.3 / 8.5)
* **Ekstensi PHP Wajib**: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `xml`, `zip`, `bcmath`
* **Basis Data**: MySQL 8.0+ atau MariaDB 10.5+
* **Composer**: Versi 2.x
* **Web Server**: Nginx atau Apache HTTP Server

---

## 2. Langkah Instalasi Langkah Demi Langkah

### A. Clone & Dependensi
```bash
git clone <repository-url> /var/www/pt-antar-barang
cd /var/www/pt-antar-barang
composer install --no-dev --optimize-autoloader
```

### B. Konfigurasi Lingkungan (`.env`)
Salin file `.env.example` ke `.env`:
```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan variabel basis data dan RajaOngkir:
```ini
APP_NAME="PT. Antar Barang"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.antarbarang.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pt_antar_barang
DB_USERNAME=antarbarang_user
DB_PASSWORD=secret_db_password

RAJAONGKIR_BASE_URL=https://api.rajaongkir.com/starter
RAJAONGKIR_API_KEY=your_rajaongkir_api_key_here
RAJAONGKIR_TIMEOUT=10
```

### C. Migrasi & Seeding
```bash
php artisan migrate --force
php artisan db:seed --force
```

### D. Optimasi Cache Laravel
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### E. Izin Direktori
```bash
chown -R www-data:www-data /var/www/pt-antar-barang/storage /var/www/pt-antar-barang/bootstrap/cache
chmod -R 775 /var/www/pt-antar-barang/storage /var/www/pt-antar-barang/bootstrap/cache
```

---

## 3. Konfigurasi Nginx Server Block (Contoh)

```nginx
server {
    listen 80;
    server_name api.antarbarang.com;
    root /var/www/pt-antar-barang/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
