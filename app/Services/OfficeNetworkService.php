<?php

namespace App\Services;

use Illuminate\Http\Request;

class OfficeNetworkService
{
    public function allowsRequest(Request $request): bool
    {
        // Alamat proxy/tunnel dan loopback bukan bukti perangkat berada di kantor.
        $peer = $request->server('REMOTE_ADDR');
        if (! $peer || $peer === '::1' || str_starts_with($peer, '127.') || str_starts_with(strtolower($peer), '::ffff:127.')) {
            return false;
        }
        foreach (['forwarded', 'x-forwarded-for', 'x-forwarded-host', 'x-forwarded-proto', 'x-real-ip', 'cf-connecting-ip'] as $header) {
            if ($request->headers->has($header)) {
                return false;
            }
        }

        return $this->isAllowed($peer);
    }

    public function isAllowed(?string $ip): bool
    {
        if (! config('attendance.allow_http_office_network') || ! $ip) {
            return false;
        }
        foreach (config('attendance.office_networks', []) as $network) {
            if ($this->matches($ip, $network)) {
                return true;
            }
        }

        return false;
    }

    private function matches(string $ip, string $network): bool
    {
        if (! str_contains($network, '/')) {
            return $ip === $network;
        }
        [$subnet, $prefix] = explode('/', $network, 2);
        $ipBinary = @inet_pton($ip);
        $subnetBinary = @inet_pton($subnet);
        if ($ipBinary === false || $subnetBinary === false || strlen($ipBinary) !== strlen($subnetBinary)) {
            return false;
        }
        $prefix = (int) $prefix;
        $maxBits = strlen($ipBinary) * 8;
        if ($prefix < 0 || $prefix > $maxBits) {
            return false;
        }
        $bytes = intdiv($prefix, 8);
        $bits = $prefix % 8;
        if ($bytes && substr($ipBinary, 0, $bytes) !== substr($subnetBinary, 0, $bytes)) {
            return false;
        }
        if (! $bits) {
            return true;
        }
        $mask = (0xFF << (8 - $bits)) & 0xFF;

        return (ord($ipBinary[$bytes]) & $mask) === (ord($subnetBinary[$bytes]) & $mask);
    }
}
