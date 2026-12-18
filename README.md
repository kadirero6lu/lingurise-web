# lingurise-web

[lingurise.com](https://lingurise.com) — Lingurise International Academy'nin web sitesi.

- **Teknoloji:** Astro (statik site), düz CSS, GSAP + Lenis animasyonları
- **Kod:** `site/` klasörü
- **Yayın:** `main` dalına her push'ta GitHub Actions siteyi derleyip cPanel hostinge FTP ile yükler (`.github/workflows/deploy.yml`).

## Yerelde çalıştırma

```bash
cd site
npm install
npm run dev
```

## Deploy için gereken GitHub Secrets

| Ad | Açıklama |
| --- | --- |
| `FTP_SERVER` | cPanel FTP sunucusu (ör. `ftp.lingurise.com`) |
| `FTP_USERNAME` | FTP kullanıcı adı |
| `FTP_PASSWORD` | FTP şifresi |
| `FTP_SERVER_DIR` | (isteğe bağlı) hedef klasör, varsayılan `public_html/` |
