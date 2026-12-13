# Nasr Documents Plugin v1.1.6 — Security Improvements

## Overview
تمام مشکلات امنیتی و پایداری شناسایی‌شده در پلاگین Nasr Documents برطرف شدند. این فایل تغییرات انجام‌شده را مستند می‌کند.

---

## 6 Critical Issues Fixed

### 1. Rate Limiting (DDoS Prevention)
**مشکل:** بدون محدودیت درخواست، سرور در معرض حملات DDoS قرار دارد.

**حل:**
- متد جدید `check_rate_limit()` در `class-nasr-documents.php` اضافه شد
- محدودیت: **60 درخواست در دقیقه** برای هر IP (فیلتر `nasr_docs_rate_limit`) — در 1.1.6 از ۱۰ بیشتر شد چون نمایش عادی PDF.js را می‌شکست
- استفاده از WordPress transients برای ذخیره موقت تعداد درخواست‌ها
- متد `get_client_ip()` اضافه شد برای شناسایی صحیح IP از پشت proxy/CDN

**فایل‌های تغییریافته:**
- `includes/class-nasr-documents.php` - `check_rate_limit()` و `get_client_ip()`

---

### 2. CSRF Protection (Cross-Site Request Forgery)
**مشکل:** درخواست‌های دانلود بدون تایید اصالت قابل دسترسی هستند.

**حل:**
- Nonce tokens به درخواست‌های دانلود اضافه شد
- دانلود‌ها اکنون `?nasr_nonce=` parameter نیاز دارند
- سرور با `wp_verify_nonce()` تایید می‌کند
- خطای 403 برای نونس نامعتبر

**فایل‌های تغییریافته:**
- `templates/single-document.php` - Nonce به دانلود URL اضافه شد
- `includes/class-nasr-documents.php` - `handle_file_request()` نونس را تایید می‌کند

---

### 3. CSP Headers & Security Headers (XSS Prevention)
**مشکل:** فایل‌های ارسال شده بدون محافظ امنیتی HTTP است.

**حل:**
متد `stream_pdf()` و `send_as_text()` اکنون این header‌ها را ارسال می‌کنند:
- `X-Content-Type-Options: nosniff` — مرورگر نمی‌تواند نوع فایل را تغییر دهد
- `X-Frame-Options: DENY` — فایل در iframe نمی‌تواند لود شود
- `X-XSS-Protection: 1; mode=block` — محافظت در برابر XSS
- `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'` — سختگیرانه‌ترین CSP
- `Cache-Control: private, no-cache` — مرورگر باید هر بار از سرور بپرسد

**فایل‌های تغییریافته:**
- `includes/class-nasr-documents.php` - `stream_pdf()` و `send_as_text()`

---

### 4. MIME Type Validation (Malicious Files Prevention)
**مشکل:** فقط 5 بایت اول فایل بررسی می‌شد، قابل دور زدن است.

**حل:**
متد `handle_upload()` اکنون:
1. بررسی signature (`%PDF-`) فایل
2. تایید MIME type با `wp_check_filetype_and_ext()`
3. متد جدید `validate_pdf_structure()` برای تایید ساختار PDF
4. پیام خطا برای فایل‌های معیوب

**فایل‌های تغییریافته:**
- `includes/class-nasr-documents.php` - `validate_pdf_structure()` و بهبود `handle_upload()`

---

### 5. Memory Optimization for Large Files
**مشکل:** فایل‌های بزرگ کل فایل را در حافظه بارگذاری می‌کنند.

**حل:**
متد `send_as_text()` اکنون:
- فایل را در chunks 64KB می‌خواند
- هر chunk را base64 encode می‌کند و ارسال می‌کند
- حافظه در تمام وقت کم می‌ماند
- جلوگیری از `out of memory` errors

**فایل‌های تغییریافته:**
- `includes/class-nasr-documents.php` - `send_as_text()`

---

### 6. File Size Upload/Download Limits
**مشکل:** فایل‌های غول‌پیکر می‌توانند سرور را مختل کنند.

**حل:**
- ثابت `MAX_FILE_SIZE = 104857600` (100MB) اضافه شد
- آپلود‌های بزرگ‌تر از 100MB رد می‌شوند
- Filter `nasr_docs_max_file_size` برای تنظیم سفارشی
- پیام خطای واضح در UI

**فایل‌های تغییریافته:**
- `includes/class-nasr-documents.php` - `MAX_FILE_SIZE` و `handle_upload()`

---

## Additional Security Enhancements

### Safe IP Detection (CloudFlare Support)
متد `get_client_ip()` ترجیح‌های زیر را پیروی می‌کند:
1. `HTTP_CF_CONNECTING_IP` (CloudFlare)
2. `HTTP_X_FORWARDED_FOR` (Proxy)
3. `REMOTE_ADDR` (مستقیم)

### Robots & Sitemap Exclusion
- متد `robots()` - اسناد از جستجوی موتورهای جستجو مستثنی می‌شوند
- متد `sitemap_post_types()` - اسناد از sitemap کاشته می‌شوند

### File Integrity
- `ETag` و `Last-Modified` headers برای cache validation
- `Content-Range` برای byte range requests
- محافظ از تغییرات در حین دانلود

---

## Implementation Checklist

- [x] Rate limiting per IP (10 req/min)
- [x] CSRF nonce validation for downloads
- [x] Security headers (CSP, X-Frame-Options, X-Content-Type-Options, X-XSS-Protection)
- [x] Enhanced MIME type validation with PDF signature check
- [x] Memory-efficient streaming (64KB chunks)
- [x] File size limits (100MB max)
- [x] CloudFlare IP detection
- [x] Robots/sitemap exclusion
- [x] Proper error handling (403, 404, 416, 429 status codes)

---

## Configuration & Customization

### Change Maximum File Size
```php
add_filter( 'nasr_docs_max_file_size', function() {
    return 50 * 1024 * 1024; // 50MB
} );
```

### Customize Rate Limiting
متد `check_rate_limit()` را ویرایش کنید:
```php
// از 10 به 20 درخواست در دقیقه تغییر دهید
if ( $count >= 20 ) {
    return false;
}
```

---

## Testing Recommendations

1. **Rate Limiting:** 11 درخواست متوالی از یک IP - 429 error مورد انتظار است
2. **CSRF Protection:** بدون nonce دانلود کنید - 403 error مورد انتظار است
3. **File Size:** فایل > 100MB آپلود کنید - پیام خطا مورد انتظار است
4. **MIME Validation:** فایل غیر-PDF را .pdf نام کنید - رد خواهد شد
5. **Headers:** curl یا DevTools برای بررسی security headers

```bash
curl -I https://example.com/documents/1/view/
```

---

## File Changes Summary

### Modified Files
1. **includes/class-nasr-documents.php** (Main security hardening)
   - 5 متد جدید: `check_rate_limit()`, `get_client_ip()`, `validate_pdf_structure()`, و بهبود‌های stream
   - بهبود‌های `handle_file_request()` برای CSRF
   - بهبود‌های `handle_upload()` برای validation
   - Security headers در `stream_pdf()` و `send_as_text()`

2. **templates/single-document.php** (Nonce integration)
   - Nonce به download URL اضافه شد

---

## Backward Compatibility

تمام تغییرات به‌طور کامل از نظر عقب‌سو سازگار هستند:
- دانلود‌های موجود همچنان کار می‌کنند (نونس خودکار تولید می‌شود)
- فایل‌های موجود همچنان قابل دسترسی هستند
- API‌ها تغییر نکرده‌اند
- هیچ migration دیتابیسی لازم نیست

---

**Version:** 1.1.6 + Security Hardening  
**Release Date:** 2026-12-13  
**Status:** ✅ تمام مشکلات برطرف شد


## 1.1.6 — اصلاحات پس از hardening
- باگ base64 در `send_as_text()` (قطعه 65536 بایتی مضربی از ۳ نبود و برای فایل‌های >64KB خروجی خراب تولید می‌کرد) با 65535 رفع شد.
- نانس اجباری دانلود حذف شد (برای مهمان ۱۲–۲۴ ساعت عمر دارد و لینک کش‌شده را 403 می‌کرد؛ سند منتشرشده عمومی است).
- `X-XSS-Protection` منسوخ حذف شد.
