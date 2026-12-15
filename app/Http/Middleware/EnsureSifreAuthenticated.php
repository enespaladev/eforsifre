<?php

namespace App\Http\Middleware;

use App\Services\SifreAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSifreAuthenticated
{
    public function __construct(private SifreAuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->auth->isAuthenticated($request)) {
            return response()->json([
                'ok' => false,
                'oturumDustu' => true,
                'hata' => 'Oturum geçersiz. Profil şifrenizi tekrar girin.',
            ], 403);
        }

        return $next($request);
    }
}
