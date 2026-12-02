<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('http-error.css') }}">
</head>
<body class="sip-error-body">
    <main class="sip-error" aria-labelledby="error-title">
        <div class="sip-error__frame">
            <div class="sip-error__content">
                <div class="sip-error__brand">
                    <img src="{{ asset('BNPB.png') }}" alt="" width="36" height="36">
                    <span>{{ config('app.name') }}</span>
                </div>
                <div class="sip-error__message">
                    <h1 id="error-title">{{ $title }}</h1>
                    <p class="sip-error__description">{{ $description }}</p>
                    @if ($reference)
                        <p class="sip-error__reference">
                            Kode referensi <code>{{ $reference }}</code>
                        </p>
                    @endif
                </div>
                <a class="sip-error__action" href="{{ $status === 419 ? '/login' : '/' }}">
                    {{ $status === 419 ? 'Masuk kembali' : 'Kembali ke halaman utama' }}
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
            <div class="sip-error__plate">
                <span class="sip-error__code">{{ $status }}</span>
            </div>
        </div>
    </main>
</body>
</html>
