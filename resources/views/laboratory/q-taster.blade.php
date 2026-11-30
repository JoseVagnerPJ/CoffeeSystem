<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4e342e">
    <meta name="robots" content="noindex">
    <title>Q-Taster | Q-Grader</title>
    <base href="{{ asset('q-taster-assets') }}/">
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="icons/Icon-192.png">
    <style>
        body { margin: 0; background: #f5f5f5; color: #4e342e; font: 16px system-ui, sans-serif; }
        #taster-loading { min-height: 100vh; min-height: 100dvh; display: grid; place-content: center; gap: 12px; padding: 1rem; box-sizing: border-box; text-align: center; }
        #taster-loading[hidden] { display: none; }
        #taster-loading p { margin: 0; }
        #taster-loading a { color: inherit; }
    </style>
</head>
<body>
    <main id="taster-loading">
        <strong>Q-Taster</strong>
        <p id="taster-loading-message" role="status">{{ $buildVersion ? __('Carregando as mesas de prova…') : __('Q-Taster indisponível no momento.') }}</p>
        <a href="{{ $host['returnUrl'] }}">{{ __('Voltar ao Cupping') }}</a>
    </main>
    @if($buildVersion)
        <script>
            window.qTasterHost = {{ Illuminate\Support\Js::from($host) }};
            window.addEventListener('flutter-first-frame', () => {
                document.getElementById('taster-loading').hidden = true;
            }, { once: true });
            function showTasterLoadError() {
                document.getElementById('taster-loading-message').textContent =
                    {{ Illuminate\Support\Js::from(__('Não foi possível carregar o Q-Taster. Recarregue a página para tentar novamente.')) }};
            }
        </script>
        <script src="flutter_bootstrap.js?v={{ $buildVersion }}" onerror="showTasterLoadError()" defer></script>
    @endif
</body>
</html>
