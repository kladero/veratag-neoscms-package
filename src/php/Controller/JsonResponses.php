<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Controller;

use Kladero\VeraTag\Domain\Error\AccessDeniedException;
use Kladero\VeraTag\Domain\Error\BackendFailure;
use Kladero\VeraTag\Domain\Error\CredentialStorageFailure;
use Kladero\VeraTag\Domain\Error\PersistenceException;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Features\Verification\VerificationConflict;
use Neos\Flow\Mvc\Controller\ActionController;

/** The HTTP boundary: named domain failures become the error envelope the admin UI and vera[tag] read. */
abstract class JsonResponses extends ActionController
{
    /** @var list<string> The media types a client may ask for. */
    protected $supportedMediaTypes = ['application/json'];

    /** @param \Closure(): (array<array-key, mixed>|\stdClass) $operation */
    protected function respond(\Closure $operation): string
    {
        try {
            return $this->json(200, $operation());
        } catch (ProtocolViolation $error) {
            return $this->failure(400, 'veratag_invalid_request', $error);
        } catch (AccessDeniedException $error) {
            return $this->failure(403, 'veratag_forbidden', $error);
        } catch (VerificationConflict $error) {
            return $this->failure(409, 'veratag_conflict', $error);
        } catch (BackendFailure $error) {
            return $this->failure(502, 'veratag_backend_failure', $error);
        } catch (CredentialStorageFailure $error) {
            return $this->failure(500, 'veratag_credential_storage', $error);
        } catch (PersistenceException $error) {
            return $this->failure(500, 'veratag_storage', $error);
        }
    }

    /** @param array<array-key, mixed>|\stdClass $data */
    protected function json(int $status, array|\stdClass $data): string
    {
        $this->response->setStatusCode($status);
        $this->response->setContentType('application/json; charset=utf-8');
        $this->response->setHttpHeader('Cache-Control', 'no-store');
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    protected function error(int $status, string $code, string $message): string
    {
        return $this->json($status, ['code' => $code, 'message' => $message, 'data' => ['status' => $status]]);
    }

    private function failure(int $status, string $code, \Throwable $error): string
    {
        // Messages that already are vera[tag] error codes keep their identity.
        $message = $error->getMessage();
        return $this->error($status, preg_match('/\Averatag_[a-z_]+\z/', $message) === 1 ? $message : $code, $message);
    }
}
