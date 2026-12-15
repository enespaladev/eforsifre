<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SifreRateLimiter
{
    public function clientIp(Request $request): string
    {
        $cfIp = trim((string) $request->header('CF-Connecting-IP', ''));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }

        $xff = (string) $request->header('X-Forwarded-For', '');
        if ($xff !== '') {
            $first = trim(explode(',', $xff)[0]);
            if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP)) {
                return $first;
            }
        }

        $ip = (string) $request->ip();
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public function remainingSeconds(Request $request): int
    {
        $state = $this->read($request);
        $remaining = (int) $state['lock_until'] - time();
        return $remaining > 0 ? $remaining : 0;
    }

    public function recordFailure(Request $request): int
    {
        $state = $this->read($request);
        $now = time();

        if ($state['lock_until'] > $now) {
            return $state['lock_until'] - $now;
        }

        $state['fails'] = ((int) $state['fails']) + 1;
        $wait = $this->lockDurationForFails($state['fails']);
        $state['lock_until'] = $wait > 0 ? ($now + $wait) : 0;
        $state['updated'] = $now;

        Cache::put($this->cacheKey($request), $state, now()->addHours(24));

        return $wait;
    }

    public function clear(Request $request): void
    {
        Cache::forget($this->cacheKey($request));
    }

    public function formatMessage(int $remaining): string
    {
        if ($remaining <= 0) {
            return 'Profil Şifresi hatalı.';
        }

        $dk = intdiv($remaining, 60);
        $sn = $remaining % 60;

        if ($dk > 0) {
            return sprintf('Çok fazla hatalı deneme. %d dk %02d sn sonra tekrar deneyin.', $dk, $sn);
        }

        return "Çok fazla hatalı deneme. {$remaining} saniye sonra tekrar deneyin.";
    }

    private function lockDurationForFails(int $fails): int
    {
        return match (true) {
            $fails <= 2 => 0,
            $fails === 3 => 15,
            $fails === 4 => 30,
            $fails === 5 => 60,
            $fails === 6 => 120,
            $fails === 7 => 300,
            $fails === 8 => 600,
            default => 900,
        };
    }

    private function read(Request $request): array
    {
        $default = [
            'fails' => 0,
            'lock_until' => 0,
            'updated' => time(),
        ];

        $data = Cache::get($this->cacheKey($request));
        if (!is_array($data)) {
            return $default;
        }

        $updated = (int) ($data['updated'] ?? 0);
        if ($updated > 0 && (time() - $updated) > 86400) {
            $this->clear($request);
            return $default;
        }

        return [
            'fails' => (int) ($data['fails'] ?? 0),
            'lock_until' => (int) ($data['lock_until'] ?? 0),
            'updated' => $updated,
        ];
    }

    private function cacheKey(Request $request): string
    {
        $hash = hash_hmac('sha256', $this->clientIp($request), (string) config('app.key'));
        return "efor_sifre_rate_{$hash}";
    }
}
