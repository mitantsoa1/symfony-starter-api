<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use OpenApi\Attributes as OA;

use App\Service\ApiResponseService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Exception;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Tag(name: 'Authentication')]
class RegistrationController extends AbstractController
{
    /**
     * Register a new user.
     */
    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    #[OA\RequestBody(
        description: 'User credentials to register',
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'user@example.com'),
                new OA\Property(property: 'password', type: 'string', example: 'password123'),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: 'User registered successfully',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: true),
                new OA\Property(property: 'message', type: 'string', example: 'User registered successfully'),
                new OA\Property(
                    property: 'data',
                    type: 'object',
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
                ),
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Invalid input',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'Validation failed'),
                new OA\Property(
                    property: 'errors',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'email', type: 'array', items: new OA\Items(type: 'string')),
                        new OA\Property(property: 'password', type: 'array', items: new OA\Items(type: 'string')),
                    ]
                ),
            ]
        )
    )]
    #[OA\Response(
        response: 409,
        description: 'Email already registered',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'Email already registered'),
            ]
        )
    )]
    #[OA\Response(
        response: 500,
        description: 'Internal server error',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'An error occurred during registration'),
            ]
        )
    )]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        JWTTokenManagerInterface $jwtManager,
        RefreshTokenManagerInterface $refreshTokenManager,
        ApiResponseService $apiResponse
    ): JsonResponse {
        // Vérifier le contenu JSON
        $data = json_decode($request->getContent(), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $apiResponse->error('Invalid JSON payload');
        }

        // Contraintes de validation
        $constraint = new Assert\Collection([
            'email' => [
                new Assert\NotBlank(['message' => 'Email cannot be blank']),
                new Assert\Email(['message' => 'Please provide a valid email address'])
            ],
            'password' => [
                new Assert\NotBlank(['message' => 'Password cannot be blank']),
                new Assert\Length([
                    'min' => 6,
                    'minMessage' => 'Password must be at least {{ limit }} characters long'
                ])
            ],
        ]);

        $errors = $validator->validate($data, $constraint);

        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $field = str_replace(['[', ']'], '', $error->getPropertyPath());
                $errorMessages[$field][] = $error->getMessage();
            }

            return $apiResponse->validationError($errorMessages, 'Validation failed');
        }

        // Vérifier si l'email existe déjà
        $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $data['email']]);
        if ($existingUser) {
            return $apiResponse->conflict('Email already registered');
        }

        try {
            $user = new User();
            $user->setEmail($data['email']);

            // Hash the password
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $data['password']
            );
            $user->setPassword($hashedPassword);

            $entityManager->persist($user);
            $entityManager->flush();
        } catch (UniqueConstraintViolationException $e) {
            return $apiResponse->conflict('Email already registered');
        } catch (Exception $e) {
            // Log l'erreur complète pour le debugging
            // error_log('Registration error: ' . $e->getMessage());

            return $apiResponse->internalServerError('An error occurred during registration');
        }

        // Generate JWT
        $token = $jwtManager->create($user);

        // Generate refresh token
        try {
            $refreshToken = $refreshTokenManager->create();
            $refreshToken->setUsername($user->getEmail());
            $refreshToken->setRefreshToken();
            $refreshToken->setValid((new \DateTime())->modify('+1 month'));
            $refreshTokenManager->save($refreshToken);

            $refreshTokenString = $refreshToken->getRefreshToken();
        } catch (Exception $e) {
            // En cas d'erreur avec le refresh token, on continue sans
            $refreshTokenString = null;
            // error_log('Refresh token generation error: ' . $e->getMessage());
        }

        // Formatage manuel des données utilisateur
        $userData = [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
        ];

        return $apiResponse->created([
            'user' => $userData,
            'token' => $token,
            'refresh_token' => $refreshTokenString,
        ], 'User registered successfully');
    }
}
