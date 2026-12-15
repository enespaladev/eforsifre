<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CryptoService
{
    private const HATA_GECERSIZ = 'Kod geçersiz.';
    private const YONTEM_FORM = 'EFORoast form şifresi';
    private const YONTEM_AYARLAR_QR = 'EFORoast ayarlar QR';
    private const YONTEM_DOP = 'DOP (8 karakter)';

    private const CERCEVE_BAS = 'EFOR꧁☬';
    private const CERCEVE_SON = '☬꧂EFOR';
    private const AYIRAC = 'Ѫ';

    private const SEMBOL_TABLO = [
        '☉Ж¤' => '0',
        '∆Ф§' => '1',
        '¤Ж∆' => '2',
        'Ж⊗Ω' => '3',
        '⊗Ф⌬' => '4',
        '⌬☉§' => '5',
        'ΩЖ⊗' => '6',
        '§Фλ' => '7',
        'λ∆¤' => '8',
        'Ф⌬☉' => '9',
    ];

    private const ALFABE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const CIFT_INDEKSLERI = [0, 2, 3, 4, 5, 7, 8, 9, 10, 12, 13, 15];

    private const DOP_TABLO = [
        'KX' => '0',
        '42' => '1',
        'RM' => '2',
        '97' => '3',
        '6V' => '4',
        'TQ' => '5',
        '24' => '6',
        '8N' => '7',
        'PZ' => '8',
        '36' => '9',
    ];

    private const DOP_TTL_SECONDS = 300; // 5 dakika

    public function otomatikCoz(string $ham, string $cihazAnahtari = 'default'): array
    {
        $metin = trim($ham);

        if ($metin === '') {
            return $this->basarisiz();
        }

        if ($this->dopGibiGorunuyor($metin)) {
            $dop = $this->cozDop($metin, $cihazAnahtari);
            return $dop['ok'] ? $dop : $this->basarisiz();
        }

        if ($this->formSifresiGibiGorunuyor($metin)) {
            $form = $this->cozEforoastFormSifresi($metin);
            return $form['ok'] ? $form : $this->basarisiz();
        }

        if ($this->ayarlarQrGibiGorunuyor($metin)) {
            $ayarlar = $this->cozEforoastAyarlarQr($metin);
            return $ayarlar['ok'] ? $ayarlar : $this->basarisiz();
        }

        $denemeler = [
            fn() => $this->cozDop($metin, $cihazAnahtari),
            fn() => $this->cozEforoastFormSifresi($metin),
            fn() => $this->cozEforoastAyarlarQr($metin),
        ];

        foreach ($denemeler as $deneme) {
            $sonuc = $deneme();
            if ($sonuc['ok']) {
                return $sonuc;
            }
        }

        return $this->basarisiz();
    }

    public function cozEforoastAyarlarQr(string $ham): array
    {
        $metin = trim($ham);
        $basLen = mb_strlen(self::CERCEVE_BAS, 'UTF-8');
        $sonLen = mb_strlen(self::CERCEVE_SON, 'UTF-8');
        $totLen = mb_strlen($metin, 'UTF-8');

        if (
            mb_strpos($metin, self::CERCEVE_BAS, 0, 'UTF-8') !== 0 ||
            mb_strpos($metin, self::CERCEVE_SON, 0, 'UTF-8') !== ($totLen - $sonLen)
        ) {
            return $this->basarisiz();
        }

        $icerik = mb_substr($metin, $basLen, $totLen - $basLen - $sonLen, 'UTF-8');
        $parcalar = explode(self::AYIRAC, $icerik);

        if (count($parcalar) !== 3) {
            return $this->basarisiz();
        }

        $orta = $parcalar[1];
        $ortaLen = mb_strlen($orta, 'UTF-8');

        if ($orta === '' || $ortaLen % 3 !== 0) {
            return $this->basarisiz();
        }

        $sifre = '';
        for ($i = 0; $i < $ortaLen; $i += 3) {
            $grup = mb_substr($orta, $i, 3, 'UTF-8');
            if (!isset(self::SEMBOL_TABLO[$grup])) {
                return $this->basarisiz();
            }
            $sifre .= self::SEMBOL_TABLO[$grup];
        }

        if (strlen($sifre) !== 6) {
            return $this->basarisiz();
        }

        return $this->basarili($sifre, self::YONTEM_AYARLAR_QR);
    }

    public function cozEforoastFormSifresi(string $ham): array
    {
        $duz = $this->normalizeFormSifresi($ham);

        if (strlen($duz) !== 16) {
            return $this->basarisiz();
        }

        $sifre = '';
        for ($pos = 0; $pos < 6; $pos++) {
            $i1 = self::CIFT_INDEKSLERI[$pos * 2];
            $i2 = self::CIFT_INDEKSLERI[$pos * 2 + 1];
            $cift = $duz[$i1] . $duz[$i2];
            $bulundu = false;

            for ($rakam = 0; $rakam <= 9; $rakam++) {
                if ($this->encodeFormSifresiCift($pos, $rakam) === $cift) {
                    $sifre .= (string) $rakam;
                    $bulundu = true;
                    break;
                }
            }

            if (!$bulundu) {
                return $this->basarisiz();
            }
        }

        return $this->basarili($sifre, self::YONTEM_FORM);
    }

    public function cozDop(string $ham, string $cihazAnahtari = 'default'): array
    {
        $kod = preg_replace('/[\s-]/', '', strtoupper(trim($ham)));

        if (strlen($kod) !== 8) {
            return $this->basarisiz();
        }

        $b1 = substr($kod, 0, 2);
        $b2 = substr($kod, 2, 2);
        $b3 = substr($kod, 4, 2);
        $b4 = substr($kod, 6, 2);

        // Tuzak blok (b3) tabloda geçerli olmalı
        if (!isset(self::DOP_TABLO[$b3])) {
            return $this->basarisiz();
        }

        if (!isset(self::DOP_TABLO[$b1], self::DOP_TABLO[$b2], self::DOP_TABLO[$b4])) {
            return $this->basarisiz();
        }

        $cacheKey = 'efor_dop_' . hash('sha256', $cihazAnahtari . '|' . $kod);
        $hafizadaki = Cache::get($cacheKey);

        if (is_string($hafizadaki) && strlen($hafizadaki) === 6) {
            return $this->basarili($hafizadaki, self::YONTEM_DOP);
        }

        $sifre = self::DOP_TABLO[$b1] . random_int(0, 9)
               . self::DOP_TABLO[$b2] . random_int(0, 9)
               . self::DOP_TABLO[$b4] . random_int(0, 9);

        Cache::put($cacheKey, $sifre, self::DOP_TTL_SECONDS);

        return $this->basarili($sifre, self::YONTEM_DOP);
    }

    private function normalizeFormSifresi(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($value));
    }

    private function encodeFormSifresiCift(int $pozisyon, int $rakam): string
    {
        $a = ($rakam * 3 + $pozisyon * 5 + 7) % 32;
        $b = ($rakam * 11 + $pozisyon * 7 + 13) % 32;
        return self::ALFABE[$a] . self::ALFABE[$b];
    }

    private function dopGibiGorunuyor(string $metin): bool
    {
        $kod = preg_replace('/[\s-]/', '', strtoupper($metin));
        if (strlen($kod) !== 8) {
            return false;
        }
        return isset(
            self::DOP_TABLO[substr($kod, 0, 2)],
            self::DOP_TABLO[substr($kod, 2, 2)],
            self::DOP_TABLO[substr($kod, 6, 2)]
        );
    }

    private function formSifresiGibiGorunuyor(string $metin): bool
    {
        return strlen($this->normalizeFormSifresi($metin)) === 16;
    }

    private function ayarlarQrGibiGorunuyor(string $metin): bool
    {
        return mb_strpos($metin, self::CERCEVE_BAS, 0, 'UTF-8') === 0
            || mb_strpos($metin, '꧁', 0, 'UTF-8') !== false;
    }

    private function basarisiz(): array
    {
        return ['ok' => false, 'hata' => self::HATA_GECERSIZ];
    }

    private function basarili(string $sifre, string $yontem): array
    {
        return ['ok' => true, 'sifre' => $sifre, 'yontem' => $yontem];
    }
}
