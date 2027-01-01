# SPEC-021: Public API & Webhooks
Priority: M | Depends: all domain modules | Module: `Api`

## 1. هدف
API عمومی نسخه‌دار از روز اول، روی همان Application Serviceهای پنل/Storefront (D-24)، با OpenAPI و Webhook امن.

## 2. API
- FR-API-01 [M] Base: `/api/v1`. منابع: products، variants، categories، brands، orders، customers، inventory (+adjustments)، coupons (+validate)، shipments، payments (خواندنی)، pages/posts، media، reports مجاز، settings مجاز، webhooks.
- FR-API-02 [M] Storefront API عمومی (بدون احراز برای خواندن محصول/دسته)، Admin API با Token، Customer API با Token مشتری.
- FR-API-03 [M] Laravel Sanctum؛ Token Abilities (`orders:read`)، انقضا، ابطال، نام و آخرین استفاده؛ مدیریت در پنل.
- FR-API-04 [M] Authorization: Ability ∩ Permission نقش صاحب Token.
- FR-API-05 [M] Rate Limiting به‌ازای Token/IP/Route با هدرهای `X-RateLimit-*` و `Retry-After`.
- FR-API-06 [M] JSON، صفحه‌بندی (Cursor/Offset)، Filtering، Sorting، `fields`، `include`، Validation، **خطای یکسان** (RFC 7807 با `code` ماشینی).
- FR-API-07 [M] `Idempotency-Key` برای POSTهای حساس.
- FR-API-08 [M] Versioning: تغییر Breaking فقط در `/v2`؛ Deprecation Header.
- FR-API-09 [M] OpenAPI 3.1 خودکار + UI مستندات + Contract Test.
- FR-API-10 [M] زبان/ارز از Header؛ مبالغ Integer واحد پایه + Currency.
- FR-API-11 [V2] Sandbox، ETag، Bulk Endpoints.
- FR-API-12 [M] لاگ درخواست‌ها (ماسک) در پنل.
- FR-API-13 [M] Route/Scope از افزونه با Capability.

## 3. Webhook خروجی
- FR-WHK-01 [M] رویدادها: `order.created|paid|updated|cancelled|refunded|shipped`، `product.created|updated|deleted`، `inventory.updated`، `customer.created`، `payment.confirmed`، `form.submitted` + رویداد افزونه‌ها.
- FR-WHK-02 [M] Endpoint: URL، رویدادها، Secret، فعال/غیرفعال، فیلتر.
- FR-WHK-03 [M] امضا HMAC-SHA256 (`X-Novera-Signature`)، Timestamp (تحمل ±۵ دقیقه)، Delivery ID یکتا (Replay Protection).
- FR-WHK-04 [M] Retry نمایی، Timeout ۱۰ ثانیه، Dead-letter و غیرفعال‌سازی خودکار پس از شکست‌های پیاپی.
- FR-WHK-05 [M] Delivery Log (ماسک) و بازارسال دستی.
- FR-WHK-06 [M] ارسال از Outbox؛ ترتیب نسبی با `event_id` و `occurred_at`؛ مصرف‌کننده باید Idempotent باشد.
- FR-WHK-07 [M] محافظت SSRF (Loopback/Private/Metadata بسته)، HTTPS اجباری (به‌جز Dev).
- FR-WHK-08 [V2] Webhook ورودی با تأیید امضا.

## 4. قوانین
- BR-API-01 منطق تجاری در Controller API نیست.
- BR-API-02 Secret/Token/اطلاعات کارت هرگز در پاسخ نیست.
- BR-API-03 افزودن فیلد مجاز در همان نسخه؛ حذف/تغییر نوع Breaking.
- BR-API-04 زمان‌ها ISO 8601 UTC.

## 5. داده
`api_tokens`، `api_request_logs`، `webhook_endpoints`، `webhook_events`، `webhook_deliveries`، `idempotency_keys`.

## 6. معیار پذیرش
- Token با `products:read` سفارش نمی‌خواند (۴۰۳).
- POST سفارش با Idempotency-Key تکراری → یک سفارش و پاسخ یکسان.
- Webhook به `http://127.0.0.1` ثبت نمی‌شود.
- OpenAPI با پاسخ‌های واقعی در Contract Test مطابقت دارد.
