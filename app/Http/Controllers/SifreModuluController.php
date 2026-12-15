<?php

namespace App\Http\Controllers;

use App\Services\CryptoService;
use App\Services\LicenseService;
use App\Services\SifreAuthService;
use App\Services\SifreRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SifreModuluController extends Controller
{
    public function __construct(
        private SifreAuthService $auth,
        private SifreRateLimiter $rateLimiter,
        private CryptoService $crypto,
        private LicenseService $license
    ) {}

    public function index(Request $request): View
    {
        $aktifProfil = $this->auth->currentProfile($request);

        return view('sifre.index', [
            'oturumAcik' => $aktifProfil !== null,
            'aktifProfilAdi' => $aktifProfil?->name,
            'sorgu' => (string) $request->getQueryString(),
        ]);
    }

    public function kilitDurumu(Request $request): JsonResponse
    {
        $kalan = $this->rateLimiter->remainingSeconds($request);

        return response()->json([
            'ok' => true,
            'kilitli' => $kalan > 0,
            'bekle_saniye' => $kalan,
            'hata' => $kalan > 0 ? $this->rateLimiter->formatMessage($kalan) : '',
        ]);
    }

    public function giris(Request $request): JsonResponse
    {
        $kalan = $this->rateLimiter->remainingSeconds($request);
        if ($kalan > 0) {
            return response()->json([
                'ok' => false,
                'kilitli' => true,
                'bekle_saniye' => $kalan,
                'hata' => $this->rateLimiter->formatMessage($kalan),
            ], 429);
        }

        $profilSifresi = trim((string) $request->input('profilSifresi', ''));

        if ($profilSifresi === '') {
            return response()->json([
                'ok' => false,
                'hata' => 'Profil Şifresi zorunludur.',
            ], 400);
        }

        $profil = strlen($profilSifresi) <= 128
            ? $this->auth->authenticateAndGetProfile($profilSifresi)
            : null;

        if ($profil === null) {
            $bekle = $this->rateLimiter->recordFailure($request);
            usleep(300000 + random_int(0, 200000));

            return response()->json([
                'ok' => false,
                'kilitli' => $bekle > 0,
                'bekle_saniye' => $bekle,
                'hata' => $bekle > 0 ? $this->rateLimiter->formatMessage($bekle) : 'Profil Şifresi hatalı.',
            ], 401);
        }

        $this->rateLimiter->clear($request);
        $this->auth->createSessionCookie($request, $profil);

        return response()->json([
            'ok' => true,
            'kilitli' => false,
            'bekle_saniye' => 0,
        ]);
    }

    public function dogrula(Request $request): JsonResponse
    {
        $gecerli = $this->auth->isAuthenticated($request);

        return response()->json([
            'ok' => true,
            'gecerli' => $gecerli,
            'mesaj' => $gecerli ? '' : 'Oturum geçersiz. Profil şifrenizi tekrar girin.',
        ]);
    }

    public function cikis(Request $request): RedirectResponse
    {
        $this->auth->destroySessionCookie($request);

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $geri = route('sifre.index');
        $returnQuery = ltrim((string) $request->input('return_query', ''), '?');

        if (
            $returnQuery !== '' &&
            strlen($returnQuery) <= 512 &&
            preg_match('/^[A-Za-z0-9_\-=%&.+]+$/', $returnQuery) &&
            !str_contains($returnQuery, '//') &&
            stripos($returnQuery, 'http') === false
        ) {
            $geri .= '?' . $returnQuery;
        }

        return redirect()->to($geri);
    }

    public function coz(Request $request): JsonResponse
    {
        $kod = (string) $request->input('kod', '');
        $cihazAnahtari = $this->auth->deviceKey($request);

        $sonuc = $this->crypto->otomatikCoz($kod, $cihazAnahtari);

        return response()->json($sonuc);
    }

    public function lisansUret(Request $request): JsonResponse
    {
        $serial = (string) $request->input('serial', '');
        $mac = (string) $request->input('mac', '');

        $sonuc = $this->license->generate($serial, $mac);

        return response()->json($sonuc);
    }
}
