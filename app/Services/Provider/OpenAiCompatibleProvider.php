<?php
declare(strict_types=1);

namespace App\Services\Provider;

/**
 * OpenAI-compatible chat completions client (server-side cURL only).
 * Never instantiated with a browser-supplied key; keys are read from encrypted workspace settings.
 */
class OpenAiCompatibleProvider
{
    public function __construct(
        private string $baseUrl,
        private string $apiKey,
        private string $model,
        private int $timeout = 8
    ) {
    }

    /** @return array{reachable:bool, detail:string, latency_ms:int} */
    public function testConnection(): array
    {
        $start = microtime(true);
        [$code, $body, $error] = $this->request('GET', '/models', null);
        $latency = (int)round((microtime(true) - $start) * 1000);

        if ($code === 401 || $code === 403) {
            return ['reachable' => false, 'detail' => 'Authentication rejected (check the API key).', 'latency_ms' => $latency];
        }
        if ($code === 0) {
            return ['reachable' => false, 'detail' => 'Network/TLS error: ' . $error, 'latency_ms' => $latency];
        }
        if ($code >= 400) {
            return ['reachable' => false, 'detail' => 'Upstream responded HTTP ' . $code, 'latency_ms' => $latency];
        }
        return ['reachable' => true, 'detail' => 'Endpoint reachable; model namespace accepted.', 'latency_ms' => $latency];
    }

    /** @param array<array{role:string, content:string}> $messages */
    public function chat(array $messages): string
    {
        [$code, $body, $error] = $this->request('POST', '/chat/completions', [
            'model'       => $this->model,
            'messages'    => $messages,
            'temperature' => 0.7,
        ]);

        if ($code === 429) {
            throw new ProviderException('Provider rate limit reached; retry later.', ProviderException::RATE_LIMITED);
        }
        if ($code === 401 || $code === 403) {
            throw new ProviderException('Provider rejected the API key.', ProviderException::UNAUTHORIZED);
        }
        if ($code === 0) {
            throw new ProviderException('Network error contacting provider: ' . $error, ProviderException::NETWORK);
        }
        if ($code >= 400) {
            throw new ProviderException('Provider returned HTTP ' . $code, ProviderException::UPSTREAM);
        }

        $data = json_decode($body, true);
        $content = $data['choices'][0]['message']['content'] ?? null;
        if (!is_string($content) || trim($content) === '') {
            throw new ProviderException('Provider response had no usable content.', ProviderException::UPSTREAM);
        }
        return $content;
    }

    /** @return array{0:int,1:string,2:string} [httpCode, body, curlError] */
    private function request(string $method, string $path, ?array $payload): array
    {
        $url = rtrim($this->baseUrl, '/') . $path;
        // Scheme allow-list and private-host guard (SSRF defense).
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = (string)parse_url($url, PHP_URL_HOST);
        if (!in_array($scheme, ['https'], true) || $host === '') {
            return [0, '', 'Only https:// provider endpoints are allowed.'];
        }
        $ip = @gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
            && $ip !== $host) {
            return [0, '', 'Provider host resolves to a private address; blocked.'];
        }

        $ch = curl_init($url);
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
        ];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER      => $headers,
        ];
        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $headers;
        }
        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        return [$code, is_string($body) ? $body : '', $error];
    }
}
