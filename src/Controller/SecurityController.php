<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use OpenApi\Attributes as OA;
use App\Entity\User;

#[OA\Tag(name: 'Authentication')]
class SecurityController extends AbstractController
{
    /**
     * Get a JWT token by providing user credentials.
     */
    #[Route('/api/login_check', name: 'api_login_check', methods: ['POST'])]
    #[OA\RequestBody(
        description: 'User credentials for login',
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'user@example.com'),
                new OA\Property(property: 'password', type: 'string', example: 'password123'),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the JWT token',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'token', type: 'string'),
                new OA\Property(property: 'refresh_token', type: 'string'),
                new OA\Property(
                    property: 'user',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 1),
                        new OA\Property(property: 'email', type: 'string', example: 'user@example.com'),
                        new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string', example: 'ROLE_USER')),
                    ]
                ),
            ]
        )
    )]
    #[OA\Response(
        response: 401,
        description: 'Invalid credentials',
    )]
    public function login(): JsonResponse
    {
        // This action is handled by LexikJWTAuthenticationBundle, so this method will not be executed.
        // It's here for documentation purposes only.
        return new JsonResponse(['message' => 'This should not be reached']);
    }

    /**
     * Refresh the JWT token.
     */
    #[Route('/api/token/refresh', name: 'api_token_refresh', methods: ['POST'])]
    #[OA\RequestBody(
        description: 'The refresh token to get a new JWT token',
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'refresh_token', type: 'string'),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns a new JWT token and a new refresh token',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'token', type: 'string'),
                new OA\Property(property: 'refresh_token', type: 'string'),
            ]
        )
    )]
    #[OA\Response(
        response: 401,
        description: 'Invalid refresh token',
    )]
    public function refresh(): JsonResponse
    {
        // This action is handled by GesdinetJWTRefreshTokenBundle, so this method will not be executed.
        // It's here for documentation purposes only.
        return new JsonResponse(['message' => 'This should not be reached']);
    }
}
