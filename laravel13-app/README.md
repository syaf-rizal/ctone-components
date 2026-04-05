# Laravel 13 Menu Access Project (Concept Implementation)

Project ini berisi implementasi konsep akses menu:

- Default akses: `group + role`
- Override akses: per user (`allow`/`deny`)
- Prioritas keputusan: `deny user > allow user > allow role/group > deny`
- Caching: MySQL source of truth + Redis cache

## Catatan

Pembuatan project via `composer create-project laravel/laravel ^13.0` gagal pada environment ini karena keterbatasan koneksi ke Packagist (HTTP 403 CONNECT tunnel). Karena itu struktur dibuat manual agar Anda tetap bisa review konsep implementasinya.

Jika dijalankan di environment normal, Anda bisa:

```bash
composer create-project laravel/laravel . "^13.0"
```

Lalu copy folder berikut dari repo ini:

- `app/Http/Middleware/CheckMenuAccess.php`
- `app/Services/Authorization/MenuAccessService.php`
- `app/Models/Menu*.php`
- `database/migrations/*menus*`
- `config/menu_access.php`

