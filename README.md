# Inventra — Inventory Multi Cabang & Gudang

Backend + web: Laravel 12, Blade, Tailwind CSS. Mobile: Flutter (Dart) di `mobile/`.

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
composer run dev
```

Login demo: `super-admin@inventra.test` / `password` (seeder untuk development saja).

Dokumentasi: [CLAUDE.md](CLAUDE.md) dan folder [docs/](docs/).
