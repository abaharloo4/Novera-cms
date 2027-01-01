# SPEC-022: Installer, Updater, Backup & Operations
Priority: M | Depends: 001 | Modules: `Installer`, `Updater`, `Backup`, `Health`

## 1. هدف
نصب، به‌روزرسانی، پشتیبان‌گیری و سلامت سیستم، خودکار و قابل آزمون روی MySQL و PostgreSQL.

## 2. Installer
- FR-INS-01 [M] مراحل: نیازمندی‌ها (PHP، Extension، دسترسی نوشتن، Memory) ← اتصال DB ← بررسی سازگاری (نسخه، Collation، Charset) ← Migration + Seed ← مدیر اصلی ← تنظیم فروشگاه (نام، زبان، ارز، Timezone) ← Setup Wizard نوع فروشگاه (SPEC-016) ← کلید امنیتی ← **قفل نصب**.
- FR-INS-02 [M] پس از قفل، Installer کاملاً غیرقابل دسترس.
- FR-INS-03 [M] ادامه از مرحله شکست‌خورده؛ Rollback امن؛ لاگ نصب.
- FR-INS-04 [M] هشدار اگر کل پروژه زیر Web Root است.
- FR-INS-05 [V2] نصب CLI غیرتعاملی و Docker Image رسمی.

## 3. Updater
- FR-UPD-01 [M] Release Manifest: نسخه، حداقل PHP/Core، Hash فایل‌ها، نسخه Migration، یادداشت انتشار، امضا.
- FR-UPD-02 [M] بررسی نسخه ← دریافت ← تأیید امضا/Hash ← Backup ← فضای دیسک ← Maintenance ← Migration ← جایگزینی فایل ← پاک‌سازی کش ← Health Check ← خروج از Maintenance.
- FR-UPD-03 [M] **Rollback** با Backup یا Migration معکوس تست‌شده؛ بازگشت فایل‌ها به‌تنهایی کافی نیست.
- FR-UPD-04 [M] بررسی سازگاری افزونه/قالب و غیرفعال‌سازی موقت ناسازگارها.
- FR-UPD-05 [M] کانال Stable/Beta و Changelog؛ [V2] Patch خودکار.
- FR-UPD-06 [M] به‌روزرسانی با آپلود دستی بسته نیز ممکن است (بدون سرویس مرکزی).

## 4. Backup و Restore
- FR-BKP-01 [M] Backup کامل: دیتابیس (Export منطقی قابل حمل)، storage، تنظیمات، افزونه/قالب.
- FR-BKP-02 [M] زمان‌بندی، Retention، رمزنگاری، مقصد Local/S3/FTP/SFTP، اعلان نتیجه.
- FR-BKP-03 [M] Restore از پنل/CLI روی نصب خالی؛ اعتبارسنجی قبل از Restore؛ تست Restore دوره‌ای (Smoke).
- FR-BKP-04 [M] Backup اجباری قبل از هر Migration/Update.
- FR-BKP-05 [V2] انتقال MySQL ↔ PostgreSQL با Export/Import منطقی.

## 5. سلامت و مشاهده‌پذیری
- FR-HLT-01 [M] Health: DB، Queue (Worker زنده)، Scheduler (Heartbeat)، Storage، دیسک، PHP/Extension، Cache، ایمیل/پیامک.
- FR-HLT-02 [M] صفحه سلامت در پنل + Endpoint `/health` توکنی.
- FR-HLT-03 [M] لاگ ساختاریافته با Correlation ID و Retention.
- FR-HLT-04 [V2] Sentry/OpenTelemetry/Prometheus.
- FR-HLT-05 [M] Maintenance Mode با Bypass Token و صفحه قابل ویرایش.

## 6. Queue و Scheduler (D-14)
- FR-OPS-01 [M] پروفایل‌ها: DB Queue + Cron، Redis + Supervisor، Docker Worker.
- FR-OPS-02 [M] قابلیت‌های حیاتی (آزادسازی رزرو، لغو سفارش پرداخت‌نشده، Webhook، پیامک) با `schedule:run` بدون Worker دائمی کار می‌کنند؛ پنل «حالت محدود» را هشدار می‌دهد.
- FR-OPS-03 [M] Queue Monitoring و Retry دستی.

## 7. سازگاری و CI
- FR-CI-01 [M] ماتریس Compatibility (PHP، MySQL، MariaDB، PostgreSQL، Web Server).
- FR-CI-02 [M] CI: Dependency، PHPStan، Pint، Unit، Feature، Integration روی MySQL و PostgreSQL، Build Asset، بسته انتشار، اعتبارسنجی.
- FR-CI-03 [M] بسته انتشار: vendor، Asset کامپایل‌شده، Installer، Manifest، Upgrade Scripts، مستندات؛ بدون نیاز به npm.
- FR-CI-04 [M] تست نصب (خالی، MySQL، PostgreSQL، cPanel)، ارتقا، Backup/Restore.

## 8. قوانین
- BR-OPS-01 Migration مخرب بدون Backup معتبر اجرا نمی‌شود.
- BR-OPS-02 Update نیمه‌کاره سایت را در Maintenance نگه می‌دارد تا Rollback/Resume.
- BR-OPS-03 Installer Secret را لاگ نمی‌کند.

## 9. داده
`installation_state`، `system_updates`، `backups`، `backup_schedules`، `health_checks`، `scheduler_heartbeats`.

## 10. معیار پذیرش
- نصب از صفر روی PostgreSQL و MySQL با ورود موفق.
- شکست عمدی Migration در Update → بازگشت خودکار با داده صحیح.
- Backup نصب A و Restore روی نصب خالی B همه سفارش/مشتری/صفحه/رسانه را بازمی‌گرداند.
- با قطع Worker، آزادسازی رزرو از طریق Cron کار می‌کند.
