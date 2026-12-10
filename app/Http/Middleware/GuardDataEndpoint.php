<?php

namespace App\Http\Middleware;

use App\Enums\PageTokenState;
use App\Support\PageToken;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class GuardDataEndpoint
{
    public function __construct(private PageToken $pageToken) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isCrossOrigin($request))
        {
            return $this->reject($request, 'cross_origin');
        }

        if (! $request->ajax())
        {
            return $this->refuse(403, 'Permintaan tidak diizinkan.');
        }

        $tokenState = $this->pageToken->inspect($request->header('X-Page-Token'), $request->session());

        if ($tokenState === PageTokenState::Forged)
        {
            return $this->reject($request, 'forged_page_token');
        }

        if ($tokenState === PageTokenState::Stale)
        {
            return $this->refuse(419, 'Halaman sudah kedaluwarsa. Memuat ulang.');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    private function isCrossOrigin(Request $request): bool
    {
        return in_array($request->header('Sec-Fetch-Site'), ['cross-site', 'same-site'], true);
    }

    private function reject(Request $request, string $reason): JsonResponse
    {
        Log::channel('security')->warning('data_endpoint_rejected', [
            'reason' => $reason,
            'path' => $request->path(),
            'ip' => $request->ip(),
            'username' => $request->user()?->username,
        ]);

        return $this->refuse(403, 'Permintaan tidak diizinkan.');
    }

    private function refuse(int $status, string $message): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}
