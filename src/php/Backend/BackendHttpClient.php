<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Backend;

use Kladero\VeraTag\Bootstrap\GeneratedBuildConfig;
use Kladero\VeraTag\Domain\Decoder\JsonDecoder;
use Kladero\VeraTag\Domain\Error\{BackendFailure, ProtocolViolation};
use Kladero\VeraTag\Domain\Value\{HttpMethod, JsonObject};
use SensitiveParameter;

final readonly class BackendHttpClient
{
    public function __construct(
        private BackendErrorDescriber $errors,
    ) {
    }

    public function sendJson(
        HttpMethod $method,
        BackendEndpoint $endpoint,
        #[SensitiveParameter] ?JsonObject $body,
        #[SensitiveParameter] BearerCredential $key
    ): JsonObject {
        if ($endpoint === BackendEndpoint::RENDER) {
            throw new BackendFailure('Use the renderer download operation for JavaScript.');
        }
        $bytes = $this->jsonBytes($method, $endpoint, $body, $key);
        // A successful removal may return no content rather than an empty status object.
        if ($method === HttpMethod::DELETE && $endpoint === BackendEndpoint::PUSH && trim($bytes) === '') {
            return new JsonObject([
                'configured' => false,
                'enabled' => false,
                'endpointUrl' => null,
                'hasCredential' => false,
                'secretStub' => null,
                'lastPushAttemptAt' => null,
                'lastPushAttemptStatus' => null,
                'lastPushAttemptStatusMessage' => null,
                'lastSuccessfulPushAt' => null,
                'lastSuccessfulPushMessage' => null,
            ]);
        }
        try {
            return JsonDecoder::object($bytes, 'backend response');
        } catch (ProtocolViolation $error) {
            throw new BackendFailure('Backend returned invalid JSON.', 0, $error);
        }
    }

    private function jsonBytes(
        HttpMethod $method,
        BackendEndpoint $endpoint,
        #[SensitiveParameter] ?JsonObject $body,
        #[SensitiveParameter] BearerCredential $key
    ): string {
        return $this->request($method, $endpoint->value, $body, $key, 16777216, ['application/json']);
    }

    public function fetchRenderScript(string $version, #[SensitiveParameter] BearerCredential $key): string
    {
        $version = trim($version);
        if ($version === '' || strlen($version) > 64) {
            throw new BackendFailure('Invalid renderer version.');
        }
        return $this->request(HttpMethod::GET, BackendEndpoint::RENDER->value . '?version=' . rawurlencode($version), null, $key, 1048576, ['application/javascript', 'text/javascript']);
    }

    /** @param list<string> $contentTypes */
    private function request(
        HttpMethod $method,
        string $path,
        #[SensitiveParameter] ?JsonObject $body,
        #[SensitiveParameter] BearerCredential $key,
        int $maximum,
        array $contentTypes
    ): string {
        $url = GeneratedBuildConfig::BACKEND_BASE_URL . $path;
        $parts = parse_url($url);
        if (
            $parts === false || ($parts['scheme'] ?? null) !== 'https' || !isset($parts['host'])
            || isset($parts['port']) || isset($parts['user']) || isset($parts['pass']) || !in_array('https://' . $parts['host'], GeneratedBuildConfig::BACKEND_ALLOWED_ORIGINS, true)
        ) {
            throw new BackendFailure('Backend origin is not allowed.');
        }
        $secrets = [$key->value];
        if ($body !== null && $body->has('secret')) {
            $secrets[] = JsonDecoder::requireNonEmptyString($body, 'secret');
        }
        $handle = curl_init($url);
        if ($handle === false) {
            throw new BackendFailure('Unable to initialize backend connection.');
        }
        $response = '';
        $statusText = '';
        $tooLarge = false;
        try {
            $options = [
                CURLOPT_CUSTOMREQUEST => $method->value,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $key->value,
                    'X-Cms-Plugin-Channel-Type: channel:type:cms:neoscms',
                    'X-Cms-Plugin-Version: ' . GeneratedBuildConfig::RELEASE_VERSION,
                    'Accept: ' . implode(', ', $contentTypes),
                    'Content-Type: application/json',
                ],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS_STR => 'HTTPS',
                CURLOPT_HEADERFUNCTION => static function (\CurlHandle $curl, string $line) use (&$statusText): int {
                    if (preg_match('/\AHTTP\/\S+\s+\d{3}(?:[ \t]+([^\r\n]*))?/', $line, $match) === 1) {
                        $statusText = trim($match[1] ?? '');
                    }
                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION => static function (\CurlHandle $curl, string $chunk) use (&$response, &$tooLarge, $maximum): int {
                    if (strlen($response) + strlen($chunk) > $maximum) {
                        $tooLarge = true;
                        return 0;
                    }
                    $response .= $chunk;
                    return strlen($chunk);
                },
            ];
            if ($body !== null) {
                $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
            }
            if (!curl_setopt_array($handle, $options)) {
                throw new BackendFailure('Unable to configure backend connection.');
            }
            if (curl_exec($handle) === false) {
                if ($tooLarge) {
                    throw new BackendFailure('Backend response exceeded the size limit.');
                }
                throw new BackendFailure('Backend connection failed (cURL error ' . curl_errno($handle) . ').');
            }
            $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $type = curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
            if (!is_int($status)) {
                throw new BackendFailure('Backend did not provide an HTTP response code.');
            }
            if ($status < 200 || $status >= 300) {
                throw $this->errors->unsuccessfulResponse($status, $statusText, $response, $secrets);
            }
            if ($method === HttpMethod::DELETE && $path === BackendEndpoint::PUSH->value && trim($response) === '') {
                return '';
            }
            if (!is_string($type) || !in_array(strtolower(trim(explode(';', $type)[0])), $contentTypes, true) || trim($response) === '') {
                throw new BackendFailure('Unexpected backend content type or empty body.');
            }
            return $response;
        } catch (\JsonException | \ValueError $error) {
            throw new BackendFailure('Backend request could not be encoded or configured.', 0, $error);
        } finally {
            curl_close($handle);
        }
    }
}
