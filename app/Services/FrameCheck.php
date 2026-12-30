<?php

namespace App\Services;

use GuzzleHttp\Psr7\Response;

class FrameCheck
{
    /** false = ditolak X-Frame-Options/CSP, true = tidak ada larangan. */
    public static function fromHeaders(array $headers): bool
    {
        $r = new Response(200, $headers);
        if (preg_match('/frame-ancestors([^;,]*)/', strtolower($r->getHeaderLine('Content-Security-Policy')), $m)) {
            return in_array('*', preg_split('/\s+/', trim($m[1])), true);
        }

        return $r->getHeaderLine('X-Frame-Options') === '';
    }
}
