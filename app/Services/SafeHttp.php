<?php

namespace App\Services;

use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * GET ke URL yang tidak tepercaya (anti-SSRF): hanya http/https port 80/443, semua IP hasil DNS harus publik,
 * koneksi dikunci ke IP yang sudah diperiksa, setiap redirect diperiksa ulang, ukuran & waktu dibatasi.
 * Jangan pakai opsi 'stream': Guzzle akan memakai handler non-cURL sehingga penguncian IP diabaikan.
 */
class SafeHttp
{
    private const BLOCKED_V4 = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
        '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24',
        '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4', '168.63.129.16/32',
    ];

    // IPv6: hanya global unicast, tanpa rentang transisi yang bisa membungkus IPv4 internal
    private const BLOCKED_V6 = ['2001::/32', '2001:db8::/32', '2002::/16'];

    /** Periksa URL. Melempar RuntimeException bila tidak boleh diakses. */
    public function target(string $url): array
    {
        $p = parse_url($url) ?: [];
        $scheme = strtolower($p['scheme'] ?? '');
        $host = strtolower(rtrim($p['host'] ?? '', '.'));
        $port = $p['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || preg_match('/[\s\\\\]/', $url)) {
            throw new RuntimeException('URL harus diawali http:// atau https://.');
        }
        if (isset($p['user']) || isset($p['pass'])) {
            throw new RuntimeException('URL tidak boleh berisi kredensial.');
        }
        if (! in_array($port, [80, 443], true)) {
            throw new RuntimeException('Hanya port 80 dan 443 yang diizinkan.');
        }

        $bare = trim($host, '[]');
        if (filter_var($bare, FILTER_VALIDATE_IP)) {
            $ips = [$bare];
        } else {
            // Bentuk IP tersamar (2130706433, 0x7f.1, 010.0.0.1) ditolak: label akhir domain selalu berawalan huruf
            $labels = explode('.', $host);
            if (count($labels) < 2 || ! preg_match('/^(xn--[a-z0-9-]+|[a-z]{2,})$/', end($labels))
                || preg_match('/\.(localhost|local|internal|lan|home\.arpa)$/', $host)) {
                throw new RuntimeException('Alamat lokal atau internal tidak diizinkan.');
            }
            $ips = $this->resolve($host);
        }
        if (! $ips) {
            throw new RuntimeException('Domain tidak ditemukan (DNS).');
        }
        foreach ($ips as $ip) {
            if (! $this->isPublic($ip)) {
                throw new RuntimeException('Alamat lokal atau internal tidak diizinkan.');
            }
        }

        return ['host' => $host, 'port' => $port, 'ips' => $ips];
    }

    protected function resolve(string $host): array
    {
        $v6 = @dns_get_record($host, DNS_AAAA) ?: [];

        return array_merge(gethostbynamel($host) ?: [], array_column($v6, 'ipv6'));
    }

    private function isPublic(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return ! IpUtils::checkIp($ip, self::BLOCKED_V4);
        }

        return IpUtils::checkIp($ip, '2000::/3') && ! IpUtils::checkIp($ip, self::BLOCKED_V6);
    }

    /**
     * @param  array<string,string>  $headers  hanya dikirim ke URL pertama, tidak ikut redirect
     * @return array{status:int, body:string, headers:array, url:string, truncated:bool}
     */
    public function get(string $url, int $maxBytes, int $seconds, array $headers = []): array
    {
        if (! function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi PHP cURL wajib ada.');
        }
        $deadline = microtime(true) + $seconds;

        for ($hop = 0; $hop <= 3; $hop++) {
            $t = $this->target($url);
            $left = (int) ceil($deadline - microtime(true));
            if ($left <= 0) {
                throw new RuntimeException('Waktu habis saat mengakses website.');
            }
            $pinned = array_map(fn ($ip) => str_contains($ip, ':') ? "[$ip]" : $ip, $t['ips']);

            $buffer = Utils::streamFor(fopen('php://temp', 'w+'));
            $truncated = false;
            $head = null;
            $sink = FnStream::decorate($buffer, ['write' => function (string $chunk) use ($buffer, $maxBytes, &$truncated) {
                if ($buffer->getSize() + strlen($chunk) > $maxBytes) {
                    $buffer->write(substr($chunk, 0, max(0, $maxBytes - $buffer->getSize())));
                    $truncated = true;

                    return 0; // membatalkan transfer cURL
                }

                return $buffer->write($chunk);
            }]);

            try {
                $response = Http::timeout($left)->connectTimeout(min(5, $left))
                    ->withHeaders(($hop === 0 ? $headers : []) + ['User-Agent' => 'Mozilla/5.0 (compatible; PortfolioPreview/1.0)'])
                    ->withOptions([
                        'allow_redirects' => false,
                        'sink' => $sink,
                        'on_headers' => function ($r) use (&$head) {
                            $head = $r;
                        },
                        'curl' => [
                            CURLOPT_RESOLVE => [$t['host'].':'.$t['port'].':'.implode(',', $pinned)],
                            CURLOPT_PROXY => '',
                            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                        ],
                    ])->get($url);
                $status = $response->status();
                $head = $response->toPsrResponse();
                $body = $response->body();
            } catch (\Throwable $e) {
                if (! $truncated || ! $head) {
                    // Hanya host dan kode cURL: pesan lengkap bisa memuat key
                    preg_match('/cURL error (\d+)/', $e->getMessage(), $m);
                    logger()->warning('Preview: request gagal', ['host' => $t['host'], 'curl_errno' => $m[1] ?? null, 'exception' => get_class($e)]);
                    // Pesan asli bisa memuat URL layanan beserta key, jadi tidak diteruskan
                    throw new RuntimeException('Website tidak dapat diakses (gagal tersambung atau waktu habis).');
                }
                $status = $head->getStatusCode();
                $body = (string) $buffer;
            }

            $location = $head->getHeaderLine('Location');
            if ($status >= 300 && $status < 400 && $location !== '') {
                $url = (string) UriResolver::resolve(Utils::uriFor($url), Utils::uriFor($location));

                continue;
            }
            if (strlen($body) > $maxBytes) {
                [$body, $truncated] = [substr($body, 0, $maxBytes), true];
            }

            return ['status' => $status, 'body' => $body, 'headers' => $head->getHeaders(), 'url' => $url, 'truncated' => $truncated];
        }

        throw new RuntimeException('Terlalu banyak redirect.');
    }
}
