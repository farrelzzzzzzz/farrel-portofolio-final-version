<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Untuk form admin yang dikirim lewat XHR (header X-Upload-Token):
 * redirect sukses controller dijawab sebagai JSON, dan token yang sama tidak disimpan dua kali.
 * Request biasa tidak terpengaruh.
 */
class AdminAsyncForm
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) $request->header('X-Upload-Token');

        if (! preg_match('/^[A-Za-z0-9-]{8,64}$/', $token) || $request->isMethodSafe() || ! $request->user()) {
            return $next($request);
        }

        $key = 'admin-upload:'.$request->user()->getAuthIdentifier().':'.$token;

        if (! Cache::add($key, 'pending', 300)) {
            $done = Cache::get($key);
            if (! is_array($done)) {
                return response()->json(['message' => 'Data ini masih diproses server. Tunggu sebentar lalu coba lagi.'], 409);
            }
            $request->session()->flash('success', $done['message']);

            return response()->json($done);
        }

        $response = $next($request);

        if ($response instanceof RedirectResponse && $request->session()->has('success')) {
            $result = [
                'ok' => true,
                'message' => $request->session()->get('success'),
                'redirect' => $response->getTargetUrl(),
                'media_url' => $request->session()->get('media_url'),
            ];
            Cache::put($key, $result, 600);

            return response()->json($result);
        }

        Cache::forget($key); // gagal: boleh dicoba lagi

        return $response;
    }
}
