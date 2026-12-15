<?php

namespace App\Services;

use App\Models\PanelPlcProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Throwable;

class SifreAuthService
{
    /**
     * Girilen şifreyle eşleşen aktif profili bulur, last_used_at günceller.
     */
    public function authenticateAndGetProfile(string $inputPassword): ?PanelPlcProfile
    {
        if ($inputPassword === '') {
            return null;
        }

        try {
            $profiles = PanelPlcProfile::where('is_active', true)->get();

            foreach ($profiles as $profile) {
                if ($this->checkPasswordMatch($inputPassword, (string) $profile->password)) {
                    $profile->update(['last_used_at' => now()]);
                    return $profile;
                }
            }
        } catch (Throwable $e) {
            return null;
        }

        return null;
    }

    public function getActiveProfileById(int $profileId): ?PanelPlcProfile
    {
        return Cache::remember("efor_plc_profile_{$profileId}", 10, function () use ($profileId) {
            try {
                return PanelPlcProfile::where('id', $profileId)
                    ->where('is_active', true)
                    ->first();
            } catch (Throwable $e) {
                return null;
            }
        });
    }

    public function fingerprintForPassword(string $password): string
    {
        return substr(
            hash_hmac('sha256', $password, (string) config('app.key')),
            0,
            16
        );
    }

    public function createSessionCookie(Request $request, PanelPlcProfile $profile): void
    {
        $days = max(1, (int) config('efor_sifre.cookie_days', 90));
        $expiresAt = time() + ($days * 86400);
        $fingerprint = $this->fingerprintForPassword((string) $profile->password);
        $sid = bin2hex(random_bytes(16));

        Cache::put($this->sessionCacheKey($sid), [
            'profile_id' => $profile->id,
            'parmak' => $fingerprint,
            'bitis' => $expiresAt,
            'ip' => $request->ip(),
        ], $expiresAt - time());

        $payload = "ok|{$expiresAt}|{$profile->id}|{$fingerprint}|{$sid}";
        $token = $this->base64UrlEncode($payload . '|' . $this->sign($payload));

        Cookie::queue(
            $this->cookieName(),
            $token,
            $days * 1440,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'Lax'
        );
    }

    /**
     * Oturum geçerliyse aktif PanelPlcProfile nesnesini, değilse null döner.
     */
    public function currentProfile(Request $request): ?PanelPlcProfile
    {
        $rawToken = (string) $request->cookie($this->cookieName(), '');
        if ($rawToken === '') {
            return null;
        }

        $decoded = $this->base64UrlDecode($rawToken);
        if ($decoded === null) {
            $this->destroySessionCookie($request);
            return null;
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 6) {
            $this->destroySessionCookie($request);
            return null;
        }

        [$label, $expiresAt, $profileId, $fingerprint, $sid, $signature] = $parts;
        $expiresAt = (int) $expiresAt;
        $profileId = (int) $profileId;

        if ($expiresAt < time() || $profileId <= 0 || !hash_equals('ok', $label)) {
            $this->destroySessionCookie($request);
            return null;
        }

        $payload = "{$label}|{$expiresAt}|{$profileId}|{$fingerprint}|{$sid}";
        if (!hash_equals($this->sign($payload), $signature)) {
            $this->destroySessionCookie($request);
            return null;
        }

        $profile = $this->getActiveProfileById($profileId);
        if ($profile === null) {
            $this->destroySessionCookie($request);
            return null;
        }

        $currentFingerprint = $this->fingerprintForPassword((string) $profile->password);
        if (!hash_equals($currentFingerprint, $fingerprint)) {
            $this->destroySessionCookie($request);
            return null;
        }

        $serverSession = Cache::get($this->sessionCacheKey($sid));
        if (
            !is_array($serverSession) ||
            (int) ($serverSession['bitis'] ?? 0) < time() ||
            (int) ($serverSession['profile_id'] ?? 0) !== $profileId ||
            !hash_equals($currentFingerprint, (string) ($serverSession['parmak'] ?? ''))
        ) {
            $this->destroySessionCookie($request);
            return null;
        }

        return $profile;
    }

    public function isAuthenticated(Request $request): bool
    {
        return $this->currentProfile($request) !== null;
    }

    public function destroySessionCookie(Request $request): void
    {
        $rawToken = (string) $request->cookie($this->cookieName(), '');
        if ($rawToken !== '') {
            $decoded = $this->base64UrlDecode($rawToken);
            if ($decoded !== null) {
                $parts = explode('|', $decoded);
                if (count($parts) >= 5) {
                    $sid = preg_replace('/[^a-f0-9]/', '', strtolower($parts[4]));
                    if ($sid !== '') {
                        Cache::forget($this->sessionCacheKey($sid));
                    }
                }
            }
        }

        Cookie::queue(Cookie::forget($this->cookieName(), '/'));
    }

    public function deviceKey(Request $request): string
    {
        $rawToken = (string) $request->cookie($this->cookieName(), '');
        return $rawToken !== '' ? hash('sha256', $rawToken) : (string) $request->ip();
    }

    private function checkPasswordMatch(string $input, string $stored): bool
    {
        if (
            str_starts_with($stored, '$2y$') ||
            str_starts_with($stored, '$2a$') ||
            str_starts_with($stored, '$argon2')
        ) {
            return Hash::check($input, $stored);
        }

        return hash_equals($stored, $input);
    }

    private function cookieName(): string
    {
        return (string) config('efor_sifre.cookie_name', 'efor_sifre_oturum_v2');
    }

    private function sessionCacheKey(string $sid): string
    {
        $clean = preg_replace('/[^a-f0-9]/', '', strtolower($sid));
        return "efor_sifre_session_{$clean}";
    }

    private function sign(string $data): string
    {
        return hash_hmac('sha256', $data, (string) config('app.key'));
    }

    private function base64UrlEncode(string $text): string
    {
        return rtrim(strtr(base64_encode($text), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $token): ?string
    {
        $pad = strlen($token) % 4;
        if ($pad > 0) {
            $token .= str_repeat('=', 4 - $pad);
        }
        $raw = base64_decode(strtr($token, '-_', '+/'), true);
        return $raw === false ? null : $raw;
    }
}
