<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $direction ?? 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'ویرایشگر نوورا' }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/estedad/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/space-grotesk/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/ibm-plex-mono/index.css') }}">
    @vite(['resources/css/app.css', 'resources/builder/main.tsx'])
    @foreach($pluginEditorBundles ?? [] as $bundleUrl)
        <script type="module" src="{{ $bundleUrl }}"></script>
    @endforeach
</head>
<body class="bg-[#111521] text-[#F4F6FA] antialiased">
    <div id="novera-builder-root" data-config='@json($builderConfig)'></div>
</body>
</html>
