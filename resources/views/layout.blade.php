<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('kassa::portal.title') }} · {{ config('kassa.brand.name') }}</title>
    <style>
        :root {
            --k-accent: {{ preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) config('kassa.brand.accent')) ? config('kassa.brand.accent') : '#4f46e5' }};
            --k-bg: #f6f7f9; --k-card: #ffffff; --k-text: #111827; --k-muted: #6b7280; --k-border: #e5e7eb;
            --k-ok: #047857; --k-warn: #b45309; --k-bad: #b91c1c;
        }
        @media (prefers-color-scheme: dark) {
            :root { --k-bg: #0b0d12; --k-card: #141821; --k-text: #f3f4f6; --k-muted: #9ca3af; --k-border: #262b36;
                    --k-ok: #34d399; --k-warn: #fbbf24; --k-bad: #f87171; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--k-bg); color: var(--k-text);
               font: 15px/1.5 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        a { color: var(--k-accent); }
        .k-wrap { max-width: 960px; margin: 0 auto; padding: 24px 16px 64px; }
        .k-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 24px; }
        .k-brand { display: flex; align-items: center; gap: 10px; font-weight: 600; }
        .k-brand img { height: 28px; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        h2 { font-size: 17px; margin: 0 0 12px; }
        .k-sub { color: var(--k-muted); margin: 0 0 24px; }
        .k-card { background: var(--k-card); border: 1px solid var(--k-border); border-radius: 12px; padding: 20px; margin-bottom: 20px; }
        .k-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .k-muted { color: var(--k-muted); }
        .k-badge { display: inline-block; font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 999px; border: 1px solid currentColor; }
        .k-ok { color: var(--k-ok); } .k-warn { color: var(--k-warn); } .k-bad { color: var(--k-bad); }
        .k-btn { display: inline-block; cursor: pointer; border: 1px solid var(--k-border); background: var(--k-card); color: var(--k-text);
                 padding: 8px 14px; border-radius: 8px; font: inherit; font-weight: 600; text-decoration: none; }
        .k-btn:hover { border-color: var(--k-accent); }
        .k-btn-primary { background: var(--k-accent); border-color: var(--k-accent); color: #fff; }
        .k-btn-danger { color: var(--k-bad); }
        .k-btn[disabled] { opacity: .5; cursor: default; }
        .k-alert { border-radius: 10px; padding: 12px 16px; margin-bottom: 20px; border: 1px solid; }
        .k-alert-ok { color: var(--k-ok); } .k-alert-bad { color: var(--k-bad); }
        .k-toggle { display: inline-flex; border: 1px solid var(--k-border); border-radius: 999px; padding: 3px; margin-bottom: 16px; background: var(--k-card); }
        .k-toggle input { position: absolute; opacity: 0; pointer-events: none; }
        .k-toggle label { padding: 6px 14px; border-radius: 999px; cursor: pointer; font-weight: 600; font-size: 14px; }
        .k-plans { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
        .k-plan { display: flex; flex-direction: column; gap: 10px; }
        .k-plan.k-hl { border-color: var(--k-accent); box-shadow: 0 0 0 1px var(--k-accent); }
        .k-price { font-size: 28px; font-weight: 700; }
        .k-plan ul { margin: 0; padding-left: 18px; color: var(--k-muted); flex: 1; }
        .k-y { display: none; }
        #k-int-yearly:checked ~ .k-plans .k-m { display: none; }
        #k-int-yearly:checked ~ .k-plans .k-y { display: block; }
        #k-int-monthly:checked ~ .k-toggle label[for=k-int-monthly],
        #k-int-yearly:checked ~ .k-toggle label[for=k-int-yearly] { background: var(--k-accent); color: #fff; }
        .k-radio { position: absolute; opacity: 0; pointer-events: none; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--k-border); font-size: 14px; }
        th { color: var(--k-muted); font-weight: 600; }
        form { margin: 0; display: inline; }
        .k-foot { color: var(--k-muted); font-size: 13px; margin-top: 32px; text-align: center; }
    </style>
</head>
<body>
<div class="k-wrap">
    <div class="k-top">
        <div class="k-brand">
            @if (config('kassa.brand.logo_url'))
                <img src="{{ config('kassa.brand.logo_url') }}" alt="">
            @endif
            <span>{{ config('kassa.brand.name') }}</span>
        </div>
        @if (config('kassa.brand.back_url'))
            <a class="k-btn" href="{{ url(config('kassa.brand.back_url')) }}">{{ __('kassa::portal.back') }}</a>
        @endif
    </div>

    @if (session('kassa.status'))
        <div class="k-alert k-alert-ok" role="status">{{ session('kassa.status') }}</div>
    @endif
    @if (session('kassa.error'))
        <div class="k-alert k-alert-bad" role="alert">{{ session('kassa.error') }}</div>
    @endif
    @if ($errors->any())
        <div class="k-alert k-alert-bad" role="alert">{{ $errors->first() }}</div>
    @endif

    @yield('content')

    <p class="k-foot">
        {{ __('kassa::portal.secure_payments') }}
        @if (config('kassa.brand.terms_url'))
            · <a href="{{ config('kassa.brand.terms_url') }}">{{ __('kassa::portal.terms') }}</a>
        @endif
        @if (config('kassa.brand.support_email'))
            · <a href="mailto:{{ config('kassa.brand.support_email') }}">{{ __('kassa::portal.support') }}</a>
        @endif
    </p>
</div>
</body>
</html>
