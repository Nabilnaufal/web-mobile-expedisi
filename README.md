<div align="center">
  <img src="./assets/antar-barang-logo.png" alt="PT. Antar Barang" width="720">

  <h1>PT. Antar Barang — Expedition & Freight Management</h1>

  <p>
    A logistics management system for shipment orders, warehouse operations, fleet manifests,
    delivery tracking, billing, and role-based access.
  </p>

  <p>
    <img src="https://img.shields.io/badge/Backend-Laravel_12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel">
    <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
    <img src="https://img.shields.io/badge/Database-MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
    <img src="https://img.shields.io/badge/Auth-Laravel_Sanctum-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel Sanctum">
    <img src="https://img.shields.io/badge/Testing-PHPUnit-3C873A?style=for-the-badge&logo=php&logoColor=white" alt="PHPUnit">
  </p>
</div>

## Overview

PT. Antar Barang is a backend-first expedition and freight management system. It exposes a REST API for external clients such as a Flutter driver application and web portals for suppliers, customers, warehouse staff, and administrators.

The system covers the complete shipment lifecycle: tariff calculation, booking, manifest planning, dispatch, delivery tracking, billing, and audit history.

## Features

- JSON REST API with consistent response and error formats.
- Laravel Sanctum bearer-token authentication.
- Five role-based workflows:
  - `supplier` — creates and monitors shipments.
  - `customer` — receives and tracks shipments.
  - `kepala_gudang` — manages administration and finance.
  - `warehouse_staff` — handles warehouse operations.
  - `driver` — manages assigned manifests and deliveries.
- Priority scoring for shipment queues using service, urgency, waiting-time, and weight/volume factors.
- Greedy best-fit scheduling for allocating shipments to vehicles by corridor and capacity.
- Internal tariff provider with RajaOngkir as an optional reference and fallback provider.
- Automatic tracking numbers in the `AB-YYYYMMDD-XXXXX` format.
- Automatic invoice numbers in the `INV-YYYYMMDD-XXXXX` format.
- Shipment status machine that rejects illegal transitions with `409 Conflict`.
- Manifest, vehicle, shipment, and billing management.
- Delivery tracking and shipment status history.
- Audit log for important operational changes.
- Automated billing and reporting services.

## Tech Stack

| Layer | Technology |
| --- | --- |
| Framework | [Laravel 12](https://laravel.com/) |
| Language | [PHP 8.2+](https://www.php.net/) |
| Database | [MySQL](https://www.mysql.com/) |
| Authentication | [Laravel Sanctum](https://laravel.com/docs/sanctum) |
| API style | REST / JSON |
| Testing | [PHPUnit](https://phpunit.de/) |
| Tariff reference | [RajaOngkir](https://rajaongkir.com/) with internal fallback |

## Project Structure

```text
.
|-- assets/
|   `-- antar-barang-logo.png
|-- backend/
|   |-- app/
|   |   |-- Contracts/          # Service contracts such as tariff providers
|   |   |-- Enums/              # Shipment, billing, manifest, and role states
|   |   |-- Http/Controllers/   # Versioned REST API controllers
|   |   |-- Models/             # Users, shipments, manifests, vehicles, billing
|   |   |-- Policies/           # Authorization rules
|   |   `-- Services/           # Shipment, tracking, tariff, billing, and scheduling logic
|   |-- database/               # Migrations, factories, and seeders
|   |-- routes/                 # API routes
|   |-- tests/                  # Automated tests
|   |-- composer.json
|   |-- artisan
|   |-- README.md               # Backend API documentation
|   `-- .env.example
`-- README.md
```

## Requirements

- PHP 8.2 or newer.
- Composer.
- MySQL 8 or compatible MySQL server.
- PHP extensions required by Laravel and the database driver.
- Optional RajaOngkir credentials for external tariff references.

## Quick Start

```bash
git clone https://github.com/Nabilnaufal/web-mobile-expedisi.git
cd web-mobile-expedisi/backend
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database and service credentials in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve
```

The API is available at `http://localhost:8000`.

## Run the Tests

```bash
cd backend
php artisan test
```

## Documentation

Detailed backend documentation is available in `backend/docs/`:

- [Demo credentials](backend/docs/demo-credentials.md)
- [REST API specification](backend/docs/api.md)
- [OpenAPI specification](backend/docs/openapi.yaml)
- [Database schema](backend/docs/database.md)
- [Roles and permissions](backend/docs/roles-and-permissions.md)
- [Business flow](backend/docs/business-flow.md)
- [RajaOngkir integration](backend/docs/rajaongkir-integration.md)
- [Priority scoring](backend/docs/priority-scoring.md)
- [Greedy best-fit scheduling](backend/docs/greedy-algorithm.md)
- [Production deployment](backend/docs/deployment.md)

For backend-specific setup and API details, see [backend/README.md](backend/README.md).

## Notes

- Keep `.env` and access tokens out of version control.
- Use sandbox credentials while testing payments or external tariff services.
- The application is designed as a backend/API foundation for mobile and web clients.
