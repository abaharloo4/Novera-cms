# SPEC-007: Payments & Wallet
Priority: M | Depends: 001, 006, 009 | Modules: `Payments`, `Wallet`(زیرماژول Customers)

## 1. هدف
قرارداد واحد درگاه‌ها، پرداخت امن و Idempotent، تراکنش Immutable و کیف پول با دفتر Append-only.

## 2. نیازمندی‌ها
**معماری درگاه**
- FR-PAY-01 [M] `PaymentGatewayInterface`: `createPayment`، `verifyPayment`، `inquiry`، و اختیاری `refund`، `capabilities()`.
- FR-PAY-02 [M] هر درگاه افزونه است؛ نصب/حذف بدون تغییر Core (Registry).
- FR-PAY-03 [M] چرخه: ایجاد تراکنش ← انتقال ← Callback ← **تأیید سرور به سرور** ← ثبت نتیجه ← تأیید سفارش.
- FR-PAY-04 [M] جلوگیری از تأیید تکراری (قفل بر تراکنش + Idempotency) و Callback تکراری بی‌اثر.
- FR-PAY-05 [M] ثبت کامل Request/Response، Callback خام، زمان‌ها؛ فیلدهای حساس ماسک.
- FR-PAY-06 [M] Job استعلام تراکنش‌های Pending و تطبیق خودکار (Reconciliation).

**درگاه‌های اولیه**
- FR-PAY-10 [M] Zarinpal، Zibal، IDPay (افزونه‌های رسمی).
- FR-PAY-11 [M] درگاه مستقیم بانکی (قرارداد؛ پیاده‌سازی به‌صورت افزونه به‌ازای بانک).
- FR-PAY-12 [M] **پرداخت در محل (COD)** با محدودیت مبلغ/شهر و کارمزد.
- FR-PAY-13 [M] **کارت‌به‌کارت هوشمند**: نمایش کارت، آپلود رسید، تایمر، تأیید/رد دستی مدیر، یادآوری به مدیر، کد پیگیری، انقضا.
- FR-PAY-14 [V2] قرارداد `InstallmentProvider` (BNPL/اقساطی) برای اتصال سرویس‌های خرید اعتباری.
- FR-PAY-15 [V2] پرداخت بیعانه/پیش‌پرداخت و باقی‌مانده.
- FR-PAY-16 [V2] پرداخت ترکیبی (کیف پول + درگاه).
- FR-PAY-17 [V2] **لینک پرداخت** برای سفارش دستی/تلفنی.
- FR-PAY-18 [V3] پرداخت با QR.

**بازپرداخت**
- FR-PAY-20 [M] بازپرداخت به درگاه (در صورت پشتیبانی)، به کیف پول، یا ثبت دستی.

**کیف پول**
- FR-WAL-01 [M] دفتر `wallet_transactions` Append-only (شارژ، مصرف، بازپرداخت، تنظیم مدیر، پاداش)؛ هر ردیف: مبلغ، جهت، مانده بعد، مرجع، دلیل.
- FR-WAL-02 [M] مانده = جمع دفتر (Cache شده با بازسازی).
- FR-WAL-03 [M] شارژ کیف پول از درگاه؛ مصرف در Checkout؛ تنظیم دستی مدیر با Permission و Audit.
- FR-WAL-04 [M] مصرف Atomic (قفل ردیف کیف پول) بدون مانده منفی.
- FR-WAL-05 [V2] انقضا و محدودیت مصرف اعتبار؛ اعتبار هدیه/باشگاه.

## 3. قوانین
- BR-PAY-01 تراکنش پرداخت پس از ثبت نهایی ویرایش‌ناپذیر است (اصلاح با تراکنش جدید).
- BR-PAY-02 پرداخت موفق فقط پس از Verify سرور موفق شمرده می‌شود؛ مبلغ Verify باید با مبلغ سفارش برابر باشد.
- BR-PAY-03 تأیید پرداخت و تأیید سفارش در یک Transaction با Idempotency.
- BR-PAY-04 اگر Verify موفق ولی سفارش لغو شده: بازپرداخت خودکار/هشدار به مدیر.
- BR-PAY-05 اطلاعات کارت هرگز ذخیره نمی‌شود.

## 4. داده
`payment_methods`، `payment_transactions`، `payment_callbacks`، `payment_refunds`، `payment_receipts`(کارت‌به‌کارت)، `wallets`، `wallet_transactions`، `payment_links`، `installment_plans`.

## 5. Event
`payment.created`، `payment.confirmed`، `payment.failed`، `payment.refunded`، `wallet.credited`، `wallet.debited`.

## 6. معیار پذیرش
- ۱۰ Callback هم‌زمان برای یک تراکنش → یک تأیید.
- Verify با مبلغ ناهمخوان رد می‌شود و هشدار می‌دهد.
- مصرف هم‌زمان کیف پول هرگز مانده منفی نمی‌سازد.
- مانده Cache پاک‌شده از روی دفتر دقیقاً بازسازی می‌شود.
- افزونه درگاه تازه بدون تغییر Core نصب و استفاده می‌شود.
