# AI Social Media SaaS (Bootstrap + Hosting Ready)

Bu repo, **PHP 8.2+ / MySQL / custom MVC** ile hızlı başlangıç sağlar.
Amaç: projeyi hostinge atıp temel akışları doğrudan çalıştırmak.

## Özellikler (hazır)

- Custom MVC iskeleti (`app`, `public`, `cron`, `config`, `storage`)
- Session tabanlı auth (`register`, `login`, `logout`)
- CSRF token endpoint ve POST koruması
- Login rate limit (DB tabanlı)
- AI queue endpoint + failover orchestrator + retry_count
- Çoklu görsel upload (MIME kontrol, max dosya limiti, WebP dönüşüm, watermark)
- Scheduled post ve AI task cron workerları
- Health check endpoint (`/health`)
- Basit admin kullanıcı yönetim endpointleri
- Otomatik installer + root super admin seed
- Apache rewrite (`.htaccess`) ile `public/index.php` routing

---

## 1) Kurulum

1. `.env.example` dosyasını `.env` olarak kopyalayın.
2. DB bilgilerini doldurun.
3. Kurulum scriptini çalıştırın:

```bash
php install.php
```

4. Local geliştirme:

```bash
php -S localhost:8000 -t public
```

---

## 2) Hosting (Plesk / cPanel / Apache)

### Önerilen yapı
- Domain document root: `public/`
- Eğer document root değiştiremiyorsanız repo kökündeki `.htaccess` public'e yönlendirir.

### Gerekli PHP eklentileri
- `pdo_mysql`
- `mbstring`
- `fileinfo`
- `gd` veya `imagick` (imagick varsa watermark + webp kalite yönetimi daha iyi)

### Dosya izinleri
- `storage/uploads` yazılabilir olmalı
- `storage/logs` yazılabilir olmalı

---

## 3) API uçları

### CSRF token al
`GET /api/csrf-token`

Dönen:
```json
{ "ok": true, "token_name": "_token", "token": "..." }
```

### Auth
- `POST /api/auth/register`
- `POST /api/auth/login`
- `POST /api/auth/logout`

Tüm POST çağrılarında body içinde CSRF alanı gönderin:
- field adı: `CSRF_TOKEN_NAME` (`_token`)
- value: `/api/csrf-token` çıktısındaki token

### Admin (admin / super_admin)
- `GET /api/admin/users`
- `POST /api/admin/user/status`
  - alanlar: `_token`, `user_id`, `status(active|passive|banned)`

### AI
- `POST /api/ai/queue`
  - alanlar: `_token`, `image_path`
  - aktif abonelik + ai_limit kontrolü yapar

### Upload
- `POST /api/upload/photos`
  - multipart form-data
  - alanlar: `_token`, `photos[]`
  - max dosya sayısı `.env` ile kontrol edilir (`UPLOAD_MAX_FILES`)

---

## 4) Cron işleri

### AI worker (öneri: her 5 dk)
```bash
php cron/process_ai_tasks.php
```

### Scheduled posts worker (öneri: her 5 dk)
```bash
php cron/process_scheduled_posts.php
```

---

## 5) Installer sonrası default veriler

- Root Super Admin:
  - Email: `root@system.com`
  - Şifre: `198585`
- Starter subscription seed
- `openai` ve `gemini` servis seed

> Canlıya çıkmadan önce root şifresini ve `.env` değerlerini mutlaka değiştirin.
