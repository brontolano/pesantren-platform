# Pesantren.online Admin Demo

Aplikasi Angular berbasis template Skote untuk demo ruang kerja Pesantren.online.

## Menjalankan

```bash
npm install
npm start
```

Buka `http://localhost:4200`. Landing publik tersedia di `/`, login di `/login`, dan panel di `/dashboard`.

## Akun demo

Semua akun memakai password `password`:

- `superadmin@pesantren.online` — Super Admin
- `admin@pesantren.online` — Admin
- `staff@pesantren.online` — Staff
- `user@pesantren.online` — User

Data utama memakai mock service yang terpisah agar mudah diganti REST API melalui environment configuration. Template Skote, lazy loading modul, reactive form, auth guard, interceptor, dan layout responsif dipertahankan.
