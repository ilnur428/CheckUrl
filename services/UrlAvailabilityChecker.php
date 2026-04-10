<?php

namespace app\services;

class UrlAvailabilityChecker
{
    public function isAvailable(string $url): bool
    {
        if (function_exists('curl_init')) {
            return $this->checkWithCurl($url);
        }

        return $this->checkWithStream($url);
    }

    private function checkWithCurl(string $url): bool
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }

        [$statusCode, $hasError] = $this->executeCurlRequest($ch, true, true);
        if (!$hasError && $this->isAllowedStatusCode($statusCode)) {
            curl_close($ch);
            return true;
        }

        [$statusCode, $hasError] = $this->executeCurlRequest($ch, false, true);
        if (!$hasError && $this->isAllowedStatusCode($statusCode)) {
            curl_close($ch);
            return true;
        }

        if ($this->isHttpsUrl($url)) {
            [$statusCode, $hasError] = $this->executeCurlRequest($ch, true, false);
            if (!$hasError && $this->isAllowedStatusCode($statusCode)) {
                curl_close($ch);
                return true;
            }

            [$statusCode, $hasError] = $this->executeCurlRequest($ch, false, false);
        }

        curl_close($ch);

        return !$hasError && $this->isAllowedStatusCode($statusCode);
    }

    private function checkWithStream(string $url): bool
    {
        if ($this->runStreamRequest($url, 'HEAD', true) || $this->runStreamRequest($url, 'GET', true)) {
            return true;
        }

        if ($this->isHttpsUrl($url)) {
            return $this->runStreamRequest($url, 'HEAD', false) || $this->runStreamRequest($url, 'GET', false);
        }

        return false;
    }

    private function executeCurlRequest($ch, bool $headOnly, bool $verifySsl): array
    {
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'CheckUrlBot/1.0',
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            CURLOPT_NOBODY => $headOnly,
            CURLOPT_HTTPGET => !$headOnly,
        ]);

        curl_exec($ch);

        return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), curl_errno($ch) !== 0];
    }

    private function runStreamRequest(string $url, string $method, bool $verifySsl): bool
    {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'timeout' => 10,
                'ignore_errors' => true,
                'follow_location' => 1,
                'max_redirects' => 5,
                'user_agent' => 'CheckUrlBot/1.0',
            ],
            'ssl' => [
                'verify_peer' => $verifySsl,
                'verify_peer_name' => $verifySsl,
            ],
        ]);

        $result = @file_get_contents($url, false, $context);
        if ($result === false && empty($http_response_header)) {
            return false;
        }

        $statusCode = $this->extractStatusCode($http_response_header ?? []);

        return $this->isAllowedStatusCode($statusCode);
    }

    private function extractStatusCode(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        return 0;
    }

    private function isAllowedStatusCode(int $statusCode): bool
    {
        return $statusCode >= 200 && $statusCode < 400;
    }

    private function isHttpsUrl(string $url): bool
    {
        return parse_url($url, PHP_URL_SCHEME) === 'https';
    }
}