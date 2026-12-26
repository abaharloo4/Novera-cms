<?php

declare(strict_types=1);

namespace App\Cloud\Http;

use App\Cloud\Actions\LicenseIssuer;
use App\Cloud\Domain\PlanCatalog;
use App\Cloud\Models\CloudOrder;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Novera\LicenseGuard\LicenseGuard;

final class CheckoutController extends Controller
{
    public function landing(): View
    {
        return view('landing', [
            'plans' => PlanCatalog::all(),
        ]);
    }

    public function show(string $plan): View
    {
        $selected = PlanCatalog::find($plan);
        if ($selected === null) {
            abort(404);
        }

        return view('checkout.form', [
            'plan' => $selected,
            'plans' => PlanCatalog::all(),
        ]);
    }

    public function store(Request $request, string $plan): RedirectResponse
    {
        $selected = PlanCatalog::find($plan);
        if ($selected === null) {
            abort(404);
        }

        $rules = [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:190'],
            'domain' => ['required', 'string', 'max:190'],
            'gateway' => ['required', 'in:sandbox,zarinpal'],
        ];

        if ($request->user() === null) {
            $rules['password'] = ['required', 'string', 'min:6', 'max:100'];
        }

        /** @var array{customer_name: string, customer_email: string, domain: string, gateway: string, password?: string} $validated */
        $validated = $request->validate($rules, [
            'customer_name.required' => 'نام و نام خانوادگی الزامی است.',
            'customer_email.required' => 'ایمیل الزامی است.',
            'customer_email.email' => 'فرمت ایمیل معتبر نیست.',
            'domain.required' => 'آدرس دامنه سایت برای فعال‌سازی لایسنس الزامی است.',
            'password.required' => 'رمز عبور الزامی است.',
            'password.min' => 'رمز عبور باید حداقل ۶ کاراکتر باشد.',
        ]);
        $email = strtolower(trim($validated['customer_email']));
        $domain = LicenseGuard::canonicalDomain($validated['domain']);
        if ($domain === '') {
            return back()->withErrors(['domain' => 'آدرس دامنه معتبر نیست.'])->withInput();
        }

        if ($validated['gateway'] === 'sandbox' && ! app()->environment(['local', 'testing'])) {
            return back()->withErrors(['gateway' => 'درگاه آزمایشی فقط در محیط توسعه مجاز است.'])->withInput();
        }

        $user = $request->user();
        if ($user === null) {
            $existingUser = User::query()->where('email', $email)->first();
            $rawPassword = (string) ($validated['password'] ?? '');

            if ($existingUser !== null) {
                return redirect()
                    ->route('portal.login', ['redirect_to' => route('checkout.show', $selected['slug'], false)])
                    ->withErrors(['customer_email' => 'حسابی با این ایمیل وجود دارد. لطفاً ابتدا از صفحه ورود وارد شوید.'])
                    ->withInput($request->except('password'));
            }

            $user = User::query()->create([
                'name' => $validated['customer_name'],
                'email' => $email,
                'password' => $rawPassword !== '' ? $rawPassword : Str::random(24),
            ]);
            $user->forceFill(['is_admin' => false])->save();
            Auth::login($user, remember: true);
        }

        $orderNumber = 'NV-'.strtoupper(Str::random(8));

        if ($validated['gateway'] === 'sandbox') {
            $authority = 'SBX-'.strtoupper(Str::random(12));
            $order = CloudOrder::query()->create([
                'order_number' => $orderNumber,
                'plan_slug' => $selected['slug'],
                'customer_name' => $validated['customer_name'],
                'customer_email' => $email,
                'domain' => $domain,
                'amount_toman' => $selected['price_toman'],
                'gateway' => 'sandbox',
                'gateway_ref' => $authority,
                'status' => 'pending',
            ]);

            return redirect()->route('checkout.callback', [
                'order' => $order->order_number,
                'Status' => 'OK',
                'Authority' => $authority,
            ]);
        }

        $merchantId = (string) config('services.zarinpal.merchant_id', '');
        if ($merchantId === '') {
            return back()->withErrors(['gateway' => 'پیکربندی درگاه زرین‌پال انجام نشده است.'])->withInput();
        }

        $amountRials = $selected['price_toman'] * 10;
        $response = Http::timeout(10)
            ->acceptJson()
            ->post('https://payment.zarinpal.com/pg/v4/payment/request.json', [
                'merchant_id' => $merchantId,
                'amount' => $amountRials,
                'callback_url' => route('checkout.callback', ['order' => $orderNumber]),
                'description' => "خرید پلن {$selected['name']} ({$orderNumber})",
                'metadata' => ['email' => $email],
            ]);

        $authority = (string) ($response->json('data.authority') ?? '');
        if (! $response->successful() || $authority === '') {
            return back()->withErrors(['gateway' => 'خطا در اتصال به درگاه زرین‌پال.'])->withInput();
        }

        CloudOrder::query()->create([
            'order_number' => $orderNumber,
            'plan_slug' => $selected['slug'],
            'customer_name' => $validated['customer_name'],
            'customer_email' => $email,
            'domain' => $domain,
            'amount_toman' => $selected['price_toman'],
            'gateway' => 'zarinpal',
            'gateway_ref' => $authority,
            'status' => 'pending',
        ]);

        return redirect()->away("https://payment.zarinpal.com/pg/StartPay/{$authority}");
    }

    public function callback(Request $request, string $orderNumber, LicenseIssuer $issuer): View
    {
        $initialOrder = CloudOrder::query()->where('order_number', $orderNumber)->firstOrFail();
        $plan = PlanCatalog::find($initialOrder->plan_slug);
        if ($plan === null) {
            abort(404);
        }

        $status = (string) $request->query('Status', 'NOK');
        $authority = (string) $request->query('Authority', '');
        $authorityMatches = $authority !== ''
            && is_string($initialOrder->gateway_ref)
            && $initialOrder->gateway_ref !== ''
            && hash_equals($initialOrder->gateway_ref, $authority);

        $viewer = $request->user();
        $isOwnerOrAdmin = $viewer !== null && (
            $viewer->is_admin === true
            || strtolower((string) $viewer->email) === strtolower((string) $initialOrder->customer_email)
        );

        if (! $isOwnerOrAdmin && ! $authorityMatches) {
            abort(403);
        }

        $rawKey = session("order_raw_key_{$initialOrder->order_number}");

        if ($status === 'OK' && $authorityMatches) {
            $verified = $this->verifyGateway($initialOrder, $authority);

            if ($verified) {
                $issuedKey = DB::transaction(function () use ($orderNumber, $plan, $issuer): ?string {
                    $locked = CloudOrder::query()->where('order_number', $orderNumber)->lockForUpdate()->firstOrFail();
                    if ($locked->status === 'paid') {
                        return null;
                    }

                    $issued = $issuer->issueLicense(
                        customerEmail: $locked->customer_email,
                        entitlements: $plan['entitlements'],
                        seatLimit: $plan['seat_limit'],
                        expiresAt: Carbon::now('UTC')->addYear(),
                    );

                    $locked->update([
                        'status' => 'paid',
                        'cloud_license_id' => $issued['license']->id,
                        'paid_at' => Carbon::now('UTC'),
                    ]);

                    if (is_string($locked->domain) && $locked->domain !== '') {
                        $issuer->activate($issued['raw_key'], $locked->domain);
                    }

                    return $issued['raw_key'];
                });

                if ($issuedKey !== null) {
                    $rawKey = $issuedKey;
                    session()->put("order_raw_key_{$initialOrder->order_number}", $rawKey);
                }
            }
        }

        return view('checkout.receipt', [
            'order' => $initialOrder->fresh(),
            'plan' => $plan,
            'rawKey' => is_string($rawKey) ? $rawKey : null,
        ]);
    }

    private function verifyGateway(CloudOrder $order, string $authority): bool
    {
        if ($order->gateway === 'sandbox') {
            return app()->environment(['local', 'testing']);
        }

        $merchantId = (string) config('services.zarinpal.merchant_id', '');
        if ($merchantId === '') {
            return false;
        }

        $response = Http::timeout(10)
            ->acceptJson()
            ->post('https://payment.zarinpal.com/pg/v4/payment/verify.json', [
                'merchant_id' => $merchantId,
                'amount' => $order->amount_toman * 10,
                'authority' => $authority,
            ]);

        $code = $response->json('data.code');

        return $response->successful() && in_array($code, [100, 101], true);
    }
}
