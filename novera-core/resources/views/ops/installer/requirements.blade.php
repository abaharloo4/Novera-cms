<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>نصب نوورا CMS: بررسی پیش‌نیازها</title>
    <link rel="stylesheet" href="{{ asset('fonts/estedad/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/ibm-plex-mono/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/vazirmatn/index.css') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Estedad', 'Vazirmatn', system-ui, sans-serif; background: #111521; color: #F4F6FA; line-height: 1.75; padding: 1.5rem; min-height: 100vh; }
        .container { max-inline-size: 46rem; margin-inline: auto; background: #252C3A; border-radius: 0.75rem; padding: 2rem; border: 1px solid #343E52; }
        .brand { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #343E52; }
        .brand-tag { font-family: 'IBM Plex Mono', monospace; font-size: 0.75rem; color: #78C9D4; letter-spacing: 0.08em; }
        h1 { color: #F4F6FA; font-size: 1.35rem; margin-bottom: 0.5rem; }
        .checklist { margin: 1.5rem 0; }
        .checklist h2 { font-size: 0.9rem; margin-bottom: 0.75rem; color: #9BA6B8; border-bottom: 1px solid #343E52; padding-bottom: 0.5rem; }
        .item { display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem; border-radius: 0.5rem; margin-bottom: 0.5rem; border: 1px solid #343E52; background: #1A2030; }
        .item.ok { border-color: rgba(199, 243, 107, 0.45); }
        .item.fail { border-color: rgba(248, 113, 113, 0.55); background: rgba(127, 29, 29, 0.25); }
        .item.warn { border-color: rgba(251, 191, 36, 0.5); }
        .badge { font-family: 'IBM Plex Mono', monospace; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 0.25rem; }
        .badge.ok { background: #C7F36B; color: #111521; }
        .badge.fail { background: #F87171; color: #111521; }
        .badge.warn { background: #FBBF24; color: #111521; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; background: #6658E8; color: #fff; padding: 0.75rem 1.5rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600; border: none; cursor: pointer; font-family: inherit; font-size: 0.9rem; }
        .btn:hover:not(:disabled) { background: #5345D6; }
        .btn:disabled { background: #343E52; color: #9BA6B8; cursor: not-allowed; }
        .alert.error { padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem; background: rgba(127, 29, 29, 0.35); color: #FECACA; border: 1px solid rgba(248, 113, 113, 0.5); }
    </style>
</head>
<body>
<div class="container">
    <div class="brand">
        <svg width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <polygon points="4,28 4,4 11,4 21,20 21,4 28,4 28,28 21,28 11,12 11,28" fill="#6658E8"/>
            <polygon points="11,4 21,20 21,12 15,4" fill="#C7F36B"/>
        </svg>
        <div>
            <div class="brand-tag">NOVERA INSTALLER // STEP 01</div>
            <h1>بررسی پیش‌نیازهای نصب نوورا CMS</h1>
        </div>
    </div>

    @if(session('error'))
        <div class="alert error">{{ session('error') }}</div>
    @endif

    <div class="checklist">
        <h2>وضعیت محیط سرور</h2>
        <div class="item {{ $ok ? 'ok' : 'fail' }}">
            <span class="badge {{ $ok ? 'ok' : 'fail' }}">{{ $ok ? 'OK' : 'ERR' }}</span>
            <span>نسخه PHP: <strong dir="ltr">{{ $php_version }}</strong> (حداقل 8.2)</span>
        </div>
        <div class="item {{ $db_ok ? 'ok' : 'fail' }}">
            <span class="badge {{ $db_ok ? 'ok' : 'fail' }}">{{ $db_ok ? 'OK' : 'ERR' }}</span>
            <span>اتصال به دیتابیس: <strong>{{ $db_ok ? 'قابل دسترس' : 'غیر قابل دسترس' }}</strong></span>
        </div>

        @foreach($messages as $msg)
            @php
                $isFail = str_contains($msg, 'نشد') || str_contains($msg, 'ندارد');
            @endphp
            <div class="item {{ $isFail ? 'fail' : 'warn' }}">
                <span class="badge {{ $isFail ? 'fail' : 'warn' }}">{{ $isFail ? 'ERR' : 'WARN' }}</span>
                <span>{{ $msg }}</span>
            </div>
        @endforeach
    </div>

    @if($ok)
        <a href="{{ route('novera.installer.database') }}" class="btn">ادامه به پیکربندی دیتابیس</a>
    @else
        <button type="button" class="btn" disabled>ابتدا خطاهای بالا را برطرف کنید</button>
        <p style="margin-top: 1rem; color: #9BA6B8; font-size: 0.875rem;">
            برای راهنمایی بیشتر به مستندات نصب مراجعه کنید.
        </p>
    @endif
</div>
</body>
</html>
