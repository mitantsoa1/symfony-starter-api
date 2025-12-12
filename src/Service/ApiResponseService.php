<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\JsonResponse;

class ApiResponseService
{
    // ========== SUCCÈS (2xx) ==========

    /**
     * Réponse de succès générique (200 OK)
     */
    public function success($data = null, string $message = 'Operation successful', int $status = 200): JsonResponse
    {
        return new JsonResponse([
            'success' => true,
            'data' => $data,
            'message' => $message
        ], $status);
    }

    /**
     * Ressource créée (201 Created)
     */
    public function created($data, string $message = 'Resource created successfully'): JsonResponse
    {
        return $this->success($data, $message, 201);
    }

    /**
     * Opération acceptée mais en cours de traitement (202 Accepted)
     */
    public function accepted($data = null, string $message = 'Request accepted, processing in progress'): JsonResponse
    {
        return $this->success($data, $message, 202);
    }

    /**
     * Succès sans contenu (204 No Content)
     */
    public function noContent(): JsonResponse
    {
        return new JsonResponse(null, 204);
    }

    // ========== ERREURS CLIENT (4xx) ==========

    /**
     * Erreur générique (400 Bad Request)
     */
    public function error(string $message, array $errors = [], int $status = 400): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], $status);
    }

    /**
     * Erreur de validation (400 Bad Request)
     */
    public function validationError(array $errors, string $message = 'Validation error'): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], 400);
    }

    /**
     * Non authentifié (401 Unauthorized)
     */
    public function unauthorized(string $message = 'Unauthenticated', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['You must be authenticated to access this resource']
        ], 401);
    }

    /**
     * Paiement requis (402 Payment Required)
     */
    public function paymentRequired(string $message = 'Payment required', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['Payment is required to access this feature']
        ], 402);
    }

    /**
     * Accès interdit (403 Forbidden)
     */
    public function forbidden(string $message = 'Access forbidden', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['You do not have the necessary permissions']
        ], 403);
    }

    /**
     * Ressource non trouvée (404 Not Found)
     */
    public function notFound(string $message = 'Resource not found', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['The requested resource does not exist']
        ], 404);
    }

    /**
     * Méthode non autorisée (405 Method Not Allowed)
     */
    public function methodNotAllowed(string $message = 'Method not allowed', array $allowedMethods = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => ['Allowed methods: ' . implode(', ', $allowedMethods)]
        ], 405);
    }

    /**
     * Format non acceptable (406 Not Acceptable)
     */
    public function notAcceptable(string $message = 'Not acceptable', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['The requested format is not supported']
        ], 406);
    }

    /**
     * Timeout d'authentification (408 Request Timeout)
     */
    public function requestTimeout(string $message = 'Request timeout', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['The request took too long']
        ], 408);
    }

    /**
     * Conflit (409 Conflict)
     */
    public function conflict(string $message = 'Conflict detected', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['The resource already exists or is in conflict']
        ], 409);
    }

    /**
     * Ressource supprimée (410 Gone)
     */
    public function gone(string $message = 'Resource permanently deleted', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['This resource is no longer available']
        ], 410);
    }

    /**
     * Contenu trop volumineux (413 Payload Too Large)
     */
    public function payloadTooLarge(string $message = 'Payload too large', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['The content size exceeds the allowed limit']
        ], 413);
    }

    /**
     * Type de média non supporté (415 Unsupported Media Type)
     */
    public function unsupportedMediaType(string $message = 'Unsupported media type', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['The content type sent is not supported']
        ], 415);
    }

    /**
     * Entité non traitable (422 Unprocessable Entity)
     */
    public function unprocessableEntity(array $errors, string $message = 'Unprocessable entity'): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], 422);
    }

    /**
     * Trop de requêtes (429 Too Many Requests)
     */
    public function tooManyRequests(string $message = 'Too many requests', int $retryAfter): JsonResponse
    {
        $response = new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => ['You have exceeded the allowed request limit'],
            'retry_after' => $retryAfter
        ], 429);

        if ($retryAfter) {
            $response->headers->set('Retry-After', $retryAfter);
        }

        return $response;
    }

    // ========== ERREURS SERVEUR (5xx) ==========

    /**
     * Erreur interne du serveur (500 Internal Server Error)
     */
    public function internalServerError(string $message = 'Internal server error', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['An unexpected error occurred']
        ], 500);
    }

    /**
     * Fonctionnalité non implémentée (501 Not Implemented)
     */
    public function notImplemented(string $message = 'Not implemented', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['This feature is not yet available']
        ], 501);
    }

    /**
     * Passerelle incorrecte (502 Bad Gateway)
     */
    public function badGateway(string $message = 'Bad gateway', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['Communication error with remote server']
        ], 502);
    }

    /**
     * Service indisponible (503 Service Unavailable)
     */
    public function serviceUnavailable(string $message = 'Service temporarily unavailable', int $retryAfter): JsonResponse
    {
        $response = new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => ['The service is temporarily unavailable, please try again later'],
            'retry_after' => $retryAfter
        ], 503);

        if ($retryAfter) {
            $response->headers->set('Retry-After', $retryAfter);
        }

        return $response;
    }

    /**
     * Timeout de la passerelle (504 Gateway Timeout)
     */
    public function gatewayTimeout(string $message = 'Gateway timeout', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: ['The remote server did not respond in time']
        ], 504);
    }
}
