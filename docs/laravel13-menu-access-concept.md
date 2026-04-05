# Konsep Menu Authorization (Laravel 13)

Dokumen ini merangkum arsitektur akses menu yang fleksibel untuk kasus:

- Akses dasar by **group + role**.
- Bisa **override per user** (grant/deny menu tertentu).
- Menu tree pada UI hanya menampilkan menu yang benar-benar boleh diakses user.
- Tidak hardcode rule akses di aplikasi.

## 1) Jawaban singkat atas pertanyaan Anda

1. Jika kebutuhan Anda **hanya** akses berdasarkan kombinasi group+role, tabel `tr_menus` + `tr_menus_role` sudah cukup.
2. Karena Anda sudah punya kebutuhan pengecualian per user (mis. user B boleh menu reporting walau role/group sama), maka perlu tabel tambahan untuk **user-level override**.
3. Best practice: **source of truth tetap di MySQL**; Redis dipakai sebagai **cache** permission/menu tree agar cepat.

## 2) Model otorisasi yang direkomendasikan

Gunakan model hybrid RBAC + User Override:

- Layer 1 (default): permission dari `group + role`.
- Layer 2 (override): grant/deny spesifik di level user.
- Prioritas evaluasi: `DENY user` > `GRANT user` > `GRANT role/group` > default deny.

Dengan urutan ini, rule jadi eksplisit dan minim hardcode.

## 3) Struktur tabel yang disarankan

> Anda boleh tetap pakai nama tabel saat ini. Di bawah ini contoh struktur tambahan/penyesuaian.

### A. `tr_menus` (master menu)

Tambahan kolom yang disarankan:

- `MENU_KEY` (unik, mis. `reporting.index`) agar stabil meski URL berubah.
- `MENU_URL` tetap ada untuk route target.
- `MENU_PARENT` untuk tree.
- `MENU_STATUS` (aktif/nonaktif).

### B. `tr_menus_role` (default policy by group + role)

Saran perubahan:

- Pastikan `MENU_ID` konsisten tipenya dengan `tr_menus.MENU_ID` (saat ini beda: varchar vs int).
- Tambahkan kolom `ALLOW` tinyint(1) default 1 (opsional, tapi berguna jika ingin explicit deny di role-level).

Unique key:

- (`MENU_ID`, `MENU_GROUP`, `MENU_ROLE_ID`)

### C. `tr_menus_user` (override policy by user)

Tabel baru:

- `USER_ID` (FK ke `users.ID`)
- `MENU_ID` (FK ke `tr_menus.MENU_ID`)
- `EFFECT` enum('allow','deny')
- `START_AT`, `END_AT` (opsional untuk grant sementara)
- audit fields (`CREATED_BY`, `CREATED_AT`, dst)

Unique key:

- (`USER_ID`, `MENU_ID`)

## 4) Kenapa perlu tabel user override?

Kasus Anda:

- **Case A**: user A & user B role/group sama, tapi user B boleh menu reporting.
  - Solusi: tambah row `allow` untuk user B pada menu reporting di `tr_menus_user`.
- **Case B**: user A role 2, user B role 3, user B dapat granted menu tertentu.
  - Solusi tetap sama: override `allow` untuk user B pada menu itu.

Dengan ini Anda tidak hardcode if-else berdasarkan user di kode.

## 5) Query konsep evaluasi akses (MySQL)

Pseudo-logika cek satu URL:

1. Resolve `MENU_ID` dari route/menu key/url.
2. Cek override user aktif:
   - Jika ada `deny` => tolak.
   - Jika ada `allow` => izinkan.
3. Jika tidak ada override user, cek `tr_menus_role` berdasarkan `USER_GROUP` + `USER_ROLE`.
4. Jika tidak ketemu => tolak (default deny).

Contoh SQL ringkas (konseptual):

```sql
-- ambil decision paling prioritas
SELECT decision FROM (
    -- 1) user deny
    SELECT 1 AS priority, 'deny' AS decision
    FROM tr_menus_user mu
    WHERE mu.USER_ID = :user_id
      AND mu.MENU_ID = :menu_id
      AND mu.EFFECT = 'deny'
      AND (mu.START_AT IS NULL OR mu.START_AT <= NOW())
      AND (mu.END_AT IS NULL OR mu.END_AT >= NOW())

    UNION ALL

    -- 2) user allow
    SELECT 2 AS priority, 'allow' AS decision
    FROM tr_menus_user mu
    WHERE mu.USER_ID = :user_id
      AND mu.MENU_ID = :menu_id
      AND mu.EFFECT = 'allow'
      AND (mu.START_AT IS NULL OR mu.START_AT <= NOW())
      AND (mu.END_AT IS NULL OR mu.END_AT >= NOW())

    UNION ALL

    -- 3) role/group allow
    SELECT 3 AS priority, 'allow' AS decision
    FROM tr_menus_role mr
    JOIN users u ON u.ID = :user_id
    WHERE mr.MENU_ID = :menu_id
      AND mr.MENU_GROUP = u.USER_GROUP
      AND mr.MENU_ROLE_ID = u.USER_ROLE
) t
ORDER BY priority
LIMIT 1;
```

## 6) Implementasi di Laravel 13 (konsep)

### A. Data access layer

- Buat service: `App\Services\Authorization\MenuAccessService`.
- Method utama:
  - `canAccessUrl(User $user, string $url): bool`
  - `getAccessibleMenuTree(User $user): array`
  - `forgetUserCache(int $userId): void`

### B. Middleware

Buat middleware, misalnya `CheckMenuAccess`:

1. Mapping request ke `MENU_KEY`/`MENU_URL`.
2. Panggil `MenuAccessService::canAccessUrl(...)`.
3. Jika false -> redirect ke dashboard + flash message "Anda tidak punya akses".

### C. Gate/Policy (opsional)

- Register Gate `access-menu`.
- Bisa dipakai di controller/blade/livewire untuk pengecekan tambahan.

### D. Menu tree builder

- Saat login (atau first request), hitung set `allowed_menu_ids`.
- Ambil semua menu aktif lalu filter berdasarkan allowed set.
- Bangun tree parent-child.
- Simpan ke cache per user agar render cepat.

## 7) Caching strategy (MySQL + Redis)

Rekomendasi praktis:

- **MySQL**: source of truth.
- **Redis**: cache hasil komputasi permission.

Key contoh:

- `menu_access:user:{id}:v{permission_version}` -> set menu yang allowed
- `menu_tree:user:{id}:v{permission_version}` -> struktur tree siap render

Invalidasi cache ketika:

- user berubah group/role,
- ada perubahan `tr_menus_role`,
- ada perubahan `tr_menus_user`,
- ada perubahan menu aktif/urutan/url.

Saran tambahan:

- Simpan `permission_version` per user (integer di users atau tabel terpisah).
- Setiap ada perubahan rule terkait user, increment version.
- Ini memudahkan invalidasi tanpa scanning key Redis.

## 8) Saran desain menu route

Agar tahan perubahan URL:

- Authorization pakai `MENU_KEY` (stabil).
- `MENU_URL` hanya untuk navigasi.
- Mapping route name -> `MENU_KEY` di DB.

Dengan cara ini, refactor URL tidak memecahkan rule akses.

## 9) Index database yang penting

Minimal index:

- `tr_menus`: index `MENU_PARENT`, `MENU_STATUS`, unique `MENU_KEY`.
- `tr_menus_role`: composite index `(MENU_GROUP, MENU_ROLE_ID, MENU_ID)`.
- `tr_menus_user`: composite index `(USER_ID, MENU_ID, EFFECT, START_AT, END_AT)`.
- `users`: index `(ID, USER_GROUP, USER_ROLE)`.

## 10) Ringkasan keputusan arsitektur

1. Tetap gunakan tabel role/group (sebagai baseline).
2. Tambah tabel override user untuk pengecualian.
3. Terapkan prioritas keputusan: deny user > allow user > allow role/group > deny.
4. Simpan policy di MySQL, cache hasilnya di Redis.
5. Generate menu tree berdasarkan permission efektif user (bukan hardcode frontend).

Dengan model ini, semua kasus Anda ter-cover, scalable, dan maintainable.
