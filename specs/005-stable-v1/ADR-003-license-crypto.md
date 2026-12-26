# ADR-003: الگوی رمزنگاری توکن لایسنس Novera Cloud

**وضعیت:** پیشنهادی (Proposed) — در انتظار تأیید Product/Tech Lead  
**تاریخ:** ۸ دسامبر ۲۰۲۶  
**تask:** V1-P0-T03  
**مرجع:** constitution principle 3, FR-CLD-02, FR-CLD-11, Spec-003 §2.1/§2.2

---

## ۱. مسئله (Problem)

Spec و constitution الگوی **Ed25519** را برای امضای توکن لایسنس الزامی دارند:
- constitution principle 3: پلاگین‌های تجاری payload امضاء‌شده Ed25519 را از Novera Cloud دریافت و با کلید عمومی خود تأیید می‌کنند.
- FR-CLD-02: توکن فعال‌سازی یک canonical JSON است که با کلید خصوصی Ed25519 امضاء می‌شود.
- FR-CLD-11: کلید عمومی رمزگذاری شده پلاگین، امضا را با Ed25519 تأیید می‌کند.

اما کد فعلی `novera-cloud` و `license-guard` از **ECDSA P-256 / `OPENSSL_ALGO_SHA256`** استفاده می‌کند:
- `AsymmetricSigner` و `LicenseIssuer` در Cloud
- `LicenseGuard::verify()` در `packages/license-guard/src/LicenseGuard.php` با `openssl_verify(..., OPENSSL_ALGO_SHA256)`

نتایج این ناسازگاری:
1. تضاد Spec ↔ Code (خلاف اصل ۳ و FR-CLD-02/11).
2. مهاجرت به Ed25519 نیاز به Rotation با `key_id` دارد تا توکن‌های قدیمی ECDSA منقضی شوند.
3. `ext-sodium` برای Ed25519 در تمام میزبانی‌های cPanel ایرانolu فعال نیست؛ نیاز به بررسی است.

---

## ۲. گزینه‌ها

| گزینه | توضیح | مزایا | معایب |
| :--- | :--- | :--- | :--- |
| **A (توصیه‌شده)** | مهاجرت به **Ed25519** با `ext-sodium`؛ نگه داشتن Verifier ECDSA برای دورهٔ گذار (`key_id: legacy-ec-p256`); Rotation در فروش Cloud | مطابق constitution و Spec؛ یک الگوی واحد در بلندمدت؛ Rotation امن | نیاز به به‌روزرسانی Cloud + license-guard + توکن‌های صادرشده قبلی؛ sodium باید روی cPanel فعال باشد |
| **B** | تغییر Spec به ECDSA P-256 (تضاد با constitution) | کد فعلی بدون تغییر باقی می‌ماند | خلاف constitution (اصل ۳ نیاز به تأیید رسمی دارد); Spec/Code divergence |
| **C** | پشتیبانی دوگانه دائمی Ed25519 + ECDSA | أجلی است | پیچیدگی بیشتر؛ سطح تعرض بیشتر |

---

## ۴. تصمیم پیشنهادی

**گزینه A** با اجرا در سه مرحله:

1. **مرحله ۱ (فاز ۰)**: ADR ثبت + کد Cloud و license-guard را هم‌تراز Ed25519 کنید؛ ECDSA را به عنوان legacy verifier با `key_id: legacy-ec-p256` نگه دارید.
2. **مرحله ۲ (فاز ۴)**: Release pipeline Ed25519 را صادر می‌کند؛ legacy ECDSA توکن‌ها با grace منقضی می‌شوند.
3. **مرحله ۳ (بعد از v1.0)**: legacy ECDSA کاملاً حذف شود.

---

## ۵. اقدامات لازم (تask V1-P0-T03)

- [x] ADR را در `specs/005-stable-v1/ADR-003-license-crypto.md` ثبت شد.
- [ ] `AsymmetricSigner` و `LicenseIssuer` در Cloud را به Ed25519 (`sodium_crypto_sign_*`) مهاجرت کنید.
- [ ] `LicenseGuard::verify()` را به `sodium_crypto_sign_verify()` برای `key_id`های Ed25519 تغییر دهید.
- [ ] Verifier ECDSA legacy را برای `key_id: legacy-ec-p256` حفظ کنید.
- [ ] تست Tamper را به‌روزرسانی کنید (هر دو الگوی امضا).
- [ ] دستurăesium cPanel برای sodium را 확인 کنید (در steadfast محیط تست).

---

## ۶.ione / نتیجه‌آما

| مورد | نتیجه |
| :--- | :--- |
| Ed25519 signing/verification | در Cloud + license-guard (در حال اجرا) |
| ECDSA legacy verifier | برای `key_id` قدیمی (حفاظت شده) |
| Spec Ed25519 با کد هم‌خطی | در حال تحقق |
| تست Tamper passes | در حال بررسی |
