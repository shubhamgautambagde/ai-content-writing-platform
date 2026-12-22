<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\Controller;
use App\Services\Http;
use App\Services\Provider\ProviderException;
use App\Services\ProviderService;

class ProviderApiController extends Controller
{
    public function test(): void
    {
        $input = Http::input();
        $baseUrl = trim((string)($input['base_url'] ?? ''));
        $model = trim((string)($input['model'] ?? ''));
        $apiKey = isset($input['api_key']) && trim((string)$input['api_key']) !== ''
            ? trim((string)$input['api_key'])
            : null;
        if ($baseUrl === '') {
            $this->jsonFail('validation_failed', 'base_url is required to test a connection.', 422);
        }
        try {
            $result = ProviderService::testConnection($this->wsId(), $baseUrl, $model, $apiKey);
        } catch (ProviderException $e) {
            $status = $e->getCode() === ProviderException::DISABLED ? 422 : 502;
            $this->jsonFail($e->getCode() ?: 'provider_upstream_error', $e->getMessage(), $status);
        }
        // Deliberately excludes the key from the response; only the reachability result is returned.
        $this->jsonOk($result);
    }
}
