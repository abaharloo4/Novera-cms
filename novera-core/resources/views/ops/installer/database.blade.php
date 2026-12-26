<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>نصب نوورا CMS: پیکربندی دیتابیس</title>
    <link rel="stylesheet" href="{{ asset('fonts/estedad/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/ibm-plex-mono/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/vazirmatn/index.css') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Estedad', 'Vazirmatn', system-ui, sans-serif; background: #111521; color: #F4F6FA; line-height: 1.75; padding: 1.5rem; min-height: 100vh; }
        .container { max-inline-size: 46rem; margin-inline: auto; background: #252C3A; border-radius: 0.75rem; padding: 2rem; border: 1px solid #343E52; }
        .brand { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid #343E52; }
        .brand-tag { font-family: 'IBM Plex Mono', monospace; font-size: 0.75rem; color: #78C9D4; letter-spacing: 0.08em; }
        h1 { color: #F4F6FA; font-size: 1.35rem; }
        .steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem; margin-bottom: 1.5rem; font-size: 0.85rem; }
        .step { display: flex; align-items: center; gap: 0.5rem; padding: 0.6rem 0.75rem; border-radius: 0.5rem; background: #1A2030; border: 1px solid #343E52; color: #9BA6B8; }
        .step.active { border-color: #6658E8; color: #F4F6FA; }
        .step.completed { border-color: rgba(199, 243, 107, 0.45); color: #F4F6FA; }
        .step-number { font-family: 'IBM Plex Mono', monospace; background: #343E52; color: #F4F6FA; width: 1.5rem; height: 1.5rem; border-radius: 0.25rem; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.75rem; }
        .step.active .step-number { background: #6658E8; }
        .step.completed .step-number { background: #C7F36B; color: #111521; }
        form { display: grid; gap: 1rem; }
        label { display: block; font-weight: 500; font-size: 0.875rem; color: #D5DCE6; margin-bottom: 0.35rem; }
        input[type="text"], input[type="email"], input[type="password"], select { width: 100%; min-height: 44px; padding: 0.65rem 0.85rem; border: 1px solid #343E52; border-radius: 0.5rem; background: #111521; color: #F4F6FA; font-family: inherit; font-size: 0.9rem; }
        input:focus, select:focus { outline: 2px solid #6658E8; outline-offset: 1px; }
        .db-choice { display: flex; flex-wrap: wrap; gap: 1rem; }
        .db-choice label { display: inline-flex; align-items: center; gap: 0.4rem; min-height: 44px; font-weight: normal; cursor: pointer; margin: 0; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; background: #6658E8; color: #fff; padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 600; margin-top: 0.5rem; border: none; cursor: pointer; font-family: inherit; font-size: 0.95rem; }
        .btn:hover { background: #5345D6; }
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
            <div class="brand-tag">NOVERA INSTALLER // STEP 02</div>
            <h1>پیکربندی دیتابیس و حساب مدیر</h1>
        </div>
    </div>

    @if(session('error'))
        <div class="alert error">{{ session('error') }}</div>
    @endif

    <div class="steps">
        <div class="step completed">
            <span class="step-number">01</span>
            <span>پیش‌نیازها (تایید شده)</span>
        </div>
        <div class="step active">
            <span class="step-number">02</span>
            <span>پیکربندی دیتابیس</span>
        </div>
        <div class="step">
            <span class="step-number">03</span>
            <span>ایجاد حساب مدیر</span>
        </div>
    </div>

    <form method="POST" action="{{ route('novera.installer.store') }}">
        @csrf

        <div>
            <label>نوع دیتابیس</label>
            <div class="db-choice">
                <label><input type="radio" name="db_connection" value="mysql" checked> MySQL 8.0+</label>
                <label><input type="radio" name="db_connection" value="pgsql"> PostgreSQL 14+</label>
                <label><input type="radio" name="db_connection" value="sqlite"> SQLite</label>
            </div>
        </div>

        <div>
            <label for="db_host">هاست دیتابیس</label>
            <input id="db_host" type="text" name="db_host" value="127.0.0.1" placeholder="127.0.0.1" dir="ltr">
        </div>

        <div>
            <label for="db_port">پورت دیتابیس</label>
            <input id="db_port" type="text" name="db_port" value="3306" placeholder="3306" dir="ltr">
        </div>

        <div>
            <label for="db_database">نام دیتابیس</label>
            <input id="db_database" type="text" name="db_database" value="novera" placeholder="novera" dir="ltr">
        </div>

        <div>
            <label for="db_username">نام کاربری دیتابیس</label>
            <input id="db_username" type="text" name="db_username" value="root" placeholder="root" dir="ltr">
        </div>

        <div>
            <label for="db_password">رمز عبور دیتابیس</label>
            <input id="db_password" type="password" name="db_password" placeholder="رمز عبور">
        </div>

        <div>
            <label for="site_name">نام سایت</label>
            <input id="site_name" type="text" name="site_name" value="نوورا CMS" placeholder="نام سایت شما">
        </div>

        <div>
            <label for="locale">زبان پیش‌فرض</label>
            <select id="locale" name="locale">
                <option value="fa" selected>فارسی (RTL)</option>
                <option value="en">English (LTR)</option>
            </select>
        </div>

        <div>
            <label for="admin_email">ایمیل مدیر سایت</label>
            <input id="admin_email" type="email" name="admin_email" placeholder="admin@example.ir" dir="ltr">
        </div>

        <div>
            <label for="admin_password">رمز عبور مدیریت</label>
            <input id="admin_password" type="password" name="admin_password" placeholder="حداقل ۸ کاراکتر">
        </div>

        <button type="submit" class="btn">نصب نوورا CMS</button>
    </form>

    <p style="margin-top: 2rem; font-size: 0.8rem; color: #9BA6B8; border-top: 1px solid #343E52; padding-top: 1rem;">
        نوورا CMS، سیستم مدیریت محتوای بومی.
    </p>
</div>
</body>
</html>
