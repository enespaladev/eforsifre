<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Efor Kuruyemiş Makinaları · Şifre / Lisans</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="format-detection" content="telephone=no">
    <meta name="efor-modul" content="sifre-lisans">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>

<body class="efor-sifre-app" data-oturum="{{ $oturumAcik ? '1' : '0' }}" data-url-giris="{{ route('sifre.giris') }}"
    data-url-kilit="{{ route('sifre.kilit') }}" data-url-dogrula="{{ route('sifre.dogrula') }}"
    data-url-coz="{{ route('sifre.coz') }}" data-url-lisans="{{ route('sifre.lisans') }}">
    <div id="efor-sifre-app">
        <header class="header">
            <div class="brand">
                <img class="brand-logo" src="{{ asset('img/logo.png') }}" width="56" height="56"
                    alt="Efor Kuruyemiş Makinaları">
                <div>
                    <p class="brand-name">Efor Kuruyemiş Makinaları</p>
                    <p class="brand-sub" id="brand-sub">Şifre Çözücü</p>
                </div>
            </div>
        </header>

        <div class="page">
            <nav class="tabs" role="tablist" aria-label="Pencere seçimi">
                <button type="button" class="tab is-active" role="tab" aria-selected="true" data-tab="decode"
                    id="tab-decode">
                    {!! efor_icon('unlock', 'ico ico-tab') !!}
                    <span>Şifre Çözücü</span>
                </button>
                <button type="button" class="tab" role="tab" aria-selected="false" data-tab="license"
                    id="tab-license">
                    {!! efor_icon('badge', 'ico ico-tab') !!}
                    <span>Lisanslama</span>
                </button>
            </nav>

            @if ($oturumAcik)
                <div class="auth-box auth-box--locked">
                    <div class="auth-locked">
                        <div class="auth-locked-left">
                            <span class="lock-badge" aria-hidden="true">{!! efor_icon('lock', 'ico') !!}</span>
                            <div>
                                <p class="auth-locked-title">Oturum kayıtlı ({{ $aktifProfilAdi }})</p>
                                <p class="auth-locked-dots">••••••••</p>
                            </div>
                        </div>
                        <form method="post" action="{{ route('sifre.cikis') }}" class="cikis-form" autocomplete="off">
                            @csrf
                            <input type="hidden" name="return_query" value="{{ $sorgu }}">
                            <button type="submit" class="btn-cikis">
                                {!! efor_icon('logout', 'ico ico-sm') !!}
                                <span>Çıkış yap</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="auth-box" id="shared-auth">
                    <div class="pm-decoy" aria-hidden="true">
                        <input type="text" name="username" tabindex="-1" autocomplete="username" value="">
                        <input type="password" name="password" tabindex="-1" autocomplete="new-password"
                            value="">
                    </div>
                    <div class="field">
                        <label for="ef-ref-b">
                            {!! efor_icon('user', 'ico ico-label') !!}
                            <span>Profil Şifresi</span>
                        </label>
                        <input type="text" id="ef-ref-b" name="ef_ref_b" class="no-pm masked-input"
                            placeholder="Profil Şifresi" autocomplete="off" autocorrect="off" autocapitalize="off"
                            spellcheck="false" data-lpignore="true" data-1p-ignore="true" data-bwignore="true"
                            data-form-type="other">
                    </div>
                    <p class="caps-hint" id="caps-hint" hidden>Caps Lock açık</p>
                    <p class="auth-lock-msg" id="auth-lock-msg" hidden></p>
                </div>
            @endif

            <main class="main">
                <section class="panel tab-panel is-active" id="panel-decode" role="tabpanel"
                    aria-labelledby="tab-decode">
                    <h1 class="title">
                        {!! efor_icon('scan', 'ico ico-title') !!}
                        <span>Şifre Çözücü</span>
                    </h1>
                    <p class="lead">
                        @if ($oturumAcik)
                            Linki veya kodu girip çözümleyebilirsiniz.
                        @else
                            Profil şifrenizi girin, ardından linki veya kodu giriniz.
                        @endif
                    </p>

                    <form id="decode-form" class="form" autocomplete="off" data-lpignore="true"
                        data-form-type="other">
                        <div class="field">
                            <label for="manual-code">
                                {!! efor_icon('code', 'ico ico-label') !!}
                                <span>Manuel Şifre Girişi</span>
                            </label>
                            <textarea id="manual-code" name="manualCode" rows="3" placeholder="Şifrelenmiş metni buraya yazın"
                                spellcheck="false" autocomplete="off" data-lpignore="true" data-form-type="other"></textarea>
                        </div>
                        <button type="submit" class="btn" id="solve-btn">
                            {!! efor_icon('wand', 'ico ico-btn') !!}
                            <span>Çözümle</span>
                        </button>
                    </form>

                    <div class="result" id="result" hidden>
                        <p class="result-label">
                            {!! efor_icon('check', 'ico ico-sm') !!}
                            <span>Çözülen Kod</span>
                        </p>
                        <p class="result-code" id="result-code"></p>
                        <p class="result-meta" id="result-meta"></p>
                    </div>
                    <div class="error" id="error" hidden></div>
                </section>

                <section class="panel tab-panel" id="panel-license" role="tabpanel" aria-labelledby="tab-license"
                    hidden>
                    <h1 class="title">
                        {!! efor_icon('shield', 'ico ico-title') !!}
                        <span>Lisanslama</span>
                    </h1>
                    <p class="lead">
                        @if ($oturumAcik)
                            Makine seri numarası ve PLC MAC adresi ile lisans üretin.
                        @else
                            Profil şifrenizi girin, ardından seri numarası ve MAC adresi ile lisans üretin.
                        @endif
                    </p>

                    <form id="license-form" class="form" autocomplete="off" data-lpignore="true"
                        data-form-type="other">
                        <div class="field">
                            <label for="serial-input">
                                {!! efor_icon('barcode', 'ico ico-label') !!}
                                <span>Makine Seri Numarası</span>
                            </label>
                            <input type="text" id="serial-input" maxlength="12" placeholder="Örn: EFOR12345"
                                spellcheck="false" autocomplete="off" autocapitalize="characters"
                                data-lpignore="true" data-form-type="other">
                        </div>
                        <div class="field">
                            <label for="mac-input">
                                {!! efor_icon('network', 'ico ico-label') !!}
                                <span>PLC MAC Adresi</span>
                            </label>
                            <input type="text" id="mac-input" placeholder="Örn: 11:22:33:44:55:66"
                                spellcheck="false" autocomplete="off" data-lpignore="true" data-form-type="other">
                        </div>
                        <button type="submit" class="btn" id="license-btn">
                            {!! efor_icon('sparkles', 'ico ico-btn') !!}
                            <span>Lisans Üret</span>
                        </button>
                    </form>

                    <div class="license-result" id="license-result" hidden>
                        <div class="license-block">
                            <div class="license-block-head">
                                <p class="result-label">
                                    {!! efor_icon('fingerprint', 'ico ico-sm') !!}
                                    <span>Kök Lisans (License Seed)</span>
                                </p>
                                <button type="button" class="btn-copy" id="copy-seed" hidden>
                                    {!! efor_icon('copy', 'ico ico-sm') !!}
                                    <span>Kopyala</span>
                                </button>
                            </div>
                            <p class="license-seed" id="license-seed"></p>
                        </div>
                        <div class="license-block">
                            <div class="license-block-head">
                                <p class="result-label">
                                    {!! efor_icon('terminal', 'ico ico-sm') !!}
                                    <span>ISPSoft MOV Komutları</span>
                                </p>
                                <button type="button" class="btn-copy" id="copy-mov" hidden>
                                    {!! efor_icon('copy', 'ico ico-sm') !!}
                                    <span>Kopyala</span>
                                </button>
                            </div>
                            <pre class="license-mov" id="license-mov"></pre>
                        </div>
                    </div>
                    <div class="error" id="license-error" hidden></div>
                </section>
            </main>

            <footer class="footer">
                <p class="footer-brand">Efor Kuruyemiş Makinaları</p>
                <p>Eskihisar mah. 8016 sok No:8 Merkezefendi Denizli</p>
                <p class="footer-contact">
                    {!! efor_icon('phone', 'ico ico-sm') !!}
                    <a href="tel:+902582411060">0(258) 241 10 60</a>
                    ·
                    <a href="tel:+905325671060">0(532) 567 10 60</a>
                </p>
                <p class="footer-contact">
                    {!! efor_icon('mail', 'ico ico-sm') !!}
                    <a href="mailto:info@eformaksan.com">info@eformaksan.com</a>
                </p>
            </footer>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>

</html>
