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
        #taster-sca-dialog { border: 0; border-radius: 12px; padding: 0; width: min(900px, 96vw); max-width: none; height: 92vh; height: 92dvh; max-height: none; color: #4e342e; background: #fff; }
        #taster-sca-dialog::backdrop { background: rgb(25 17 14 / 65%); }
        .taster-sca-panel { display: flex; flex-direction: column; height: 100%; }
        .taster-sca-panel form { margin: 0; padding: 8px 14px; display: flex; justify-content: flex-end; background: #f5f1ef; }
        .taster-sca-panel button { color: inherit; background: white; border: 1px solid #a88e81; border-radius: 8px; padding: 8px 14px; font: inherit; cursor: pointer; }
        #taster-sca-frame { flex: 1; width: 100%; min-height: 0; border: 0; }
        @media (max-width: 600px) {
            #taster-sca-dialog { width: 100%; height: 100%; height: 100dvh; border-radius: 0; }
        }
    </style>
</head>
<body>
    <main id="taster-loading">
        <strong>Q-Taster</strong>
        <p id="taster-loading-message" role="status">{{ $buildVersion ? __('Carregando as mesas de prova…') : __('Q-Taster indisponível no momento.') }}</p>
        <a href="{{ $host['returnUrl'] }}">{{ __('Voltar ao Cupping') }}</a>
    </main>
    <dialog id="taster-sca-dialog" aria-label="{{ __('Protocolo SCA') }}">
        <div class="taster-sca-panel">
            <form method="dialog"><button type="submit">{{ __('Voltar à prova') }}</button></form>
            <iframe id="taster-sca-frame" title="{{ __('Protocolo SCA') }}"></iframe>
        </div>
    </dialog>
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
        <script src="{{ asset('js/q-taster-sca.js') }}" defer></script>
        <script src="flutter_bootstrap.js?v={{ $buildVersion }}" onerror="showTasterLoadError()" defer></script>
    @endif
</body>
</html>
