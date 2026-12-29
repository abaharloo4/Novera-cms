<?php

declare(strict_types=1);

use App\Notifications\Actions\NotificationDispatcher;
use App\Notifications\Actions\OtpService;

it('issues hashed OTP codes, enforces cooldown and max attempts lockout, and verifies accurately', function (): void {
    $otp = new OtpService;

    $issued = $otp->issue('09121234567', length: 6, ttlSeconds: 180, cooldownSeconds: 60, maxAttempts: 3);
    expect($issued['issued'])->toBeTrue();
    expect(strlen($issued['code']))->toBe(6);

    $cooldownBlocked = $otp->issue('09121234567', cooldownSeconds: 60);
    expect($cooldownBlocked['issued'])->toBeFalse();
    expect($cooldownBlocked['reason'])->toBe('cooldown');

    expect($otp->verify('09121234567', '000000')['verified'])->toBeFalse();
    expect($otp->verify('09121234567', '000001')['verified'])->toBeFalse();
    expect($otp->verify('09121234567', '000002')['verified'])->toBeFalse();

    $locked = $otp->verify('09121234567', $issued['code']);
    expect($locked['verified'])->toBeFalse();
    expect($locked['reason'])->toBe('locked');

    $fresh = $otp->issue('09129998877', cooldownSeconds: 0);
    expect($otp->verify('09129998877', $fresh['code'])['verified'])->toBeTrue();
    expect($otp->verify('09129998877', $fresh['code'])['verified'])->toBeFalse();
});

it('renders pattern variables and falls back to secondary SMS provider when primary fails', function (): void {
    $attempts = [];
    $dispatcher = new NotificationDispatcher([
        'kavenegar' => static function (string $to, string $message) use (&$attempts): bool {
            $attempts[] = 'kavenegar';

            return false;
        },
        'melipayamak' => static function (string $to, string $message) use (&$attempts): bool {
            $attempts[] = 'melipayamak';

            return true;
        },
    ]);

    $result = $dispatcher->sendWithFallback(
        recipient: '09121234567',
        template: 'سفارش {order.number} ثبت شد، {customer.name}',
        variables: ['order.number' => 'NV-104', 'customer.name' => 'امیر'],
    );

    expect($result['sent'])->toBeTrue();
    expect($result['provider'])->toBe('melipayamak');
    expect($result['message'])->toBe('سفارش NV-104 ثبت شد، امیر');
    expect($attempts)->toBe(['kavenegar', 'melipayamak']);
});
