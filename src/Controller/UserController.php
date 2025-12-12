<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\ApiResponseService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[Route('/api/users')]
#[OA\Tag(name: 'Users')]
// #[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{
    /**
     * List all users.
     */
    #[Route('', name: 'api_users_index', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns the list of users',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'email', type: 'string'),
                    new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string')),
                ]
            )
        )
    )]
    public function index(
        UserRepository $userRepository,
        ApiResponseService $apiResponse
    ): JsonResponse {
        try {
            $users = $userRepository->findAll();

            // Formatage manuel des données
            $formattedUsers = array_map(function (User $user) {
                return [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'roles' => $user->getRoles(),
                ];
            }, $users);

            return $apiResponse->success($formattedUsers, 'Users retrieved successfully');
        } catch (\Exception $e) {
            return $apiResponse->internalServerError('Unable to retrieve users');
        }
    }

    /**
     * Get a single user.
     */
    #[Route('/{id}', name: 'api_users_show', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single user',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'email', type: 'string'),
                new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string')),
            ]
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'User not found',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'User not found'),
            ]
        )
    )]
    public function show(User $user, ApiResponseService $apiResponse): JsonResponse
    {
        if (!$user) {
            return $apiResponse->notFound('User not found');
        }

        try {
            // Formatage manuel des données
            $formattedUser = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
            ];

            return $apiResponse->success($formattedUser, 'User retrieved successfully');
        } catch (\Exception $e) {
            return $apiResponse->internalServerError('Unable to retrieve user');
        }
    }

    /**
     * Create a new user.
     */
    #[Route('', name: 'api_users_create', methods: ['POST'])]
    #[OA\RequestBody(
        description: 'User object to create',
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'email', type: 'string'),
                new OA\Property(property: 'password', type: 'string'),
                new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string')),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: 'User created successfully',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: true),
                new OA\Property(property: 'message', type: 'string', example: 'User created successfully'),
                new OA\Property(property: 'data', type: 'object'),
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Validation error',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'Validation error'),
                new OA\Property(property: 'errors', type: 'object'),
            ]
        )
    )]
    #[OA\Response(
        response: 409,
        description: 'Email already exists',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'Email already registered'),
            ]
        )
    )]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
        ApiResponseService $apiResponse
    ): JsonResponse {
        // Vérifier le contenu JSON
        $data = json_decode($request->getContent(), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $apiResponse->error('Invalid JSON payload');
        }

        $constraint = new Assert\Collection([
            'email' => [
                new Assert\NotBlank(['message' => 'Email cannot be blank']),
                new Assert\Email(['message' => 'Please provide a valid email address'])
            ],
            'password' => [
                new Assert\NotBlank(['message' => 'Password cannot be blank']),
                new Assert\Length(['min' => 6, 'minMessage' => 'Password must be at least {{ limit }} characters long'])
            ],
            'roles' => [
                new Assert\Optional([
                    new Assert\Type(['type' => 'array', 'message' => 'Roles must be an array']),
                    new Assert\All([
                        new Assert\Type(['type' => 'string', 'message' => 'Each role must be a string'])
                    ])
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
            return $apiResponse->validationError($errorMessages);
        }

        // Vérifier si l'email existe déjà
        $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $data['email']]);
        if ($existingUser) {
            return $apiResponse->conflict('Email already registered');
        }

        try {
            $user = new User();
            $user->setEmail($data['email']);
            $user->setRoles($data['roles'] ?? ['ROLE_USER']);

            $hashedPassword = $passwordHasher->hashPassword($user, $data['password']);
            $user->setPassword($hashedPassword);

            $entityManager->persist($user);
            $entityManager->flush();

            // Formatage manuel des données
            $formattedUser = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
            ];

            return $apiResponse->created($formattedUser, 'User created successfully');
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
            return $apiResponse->conflict('Email already registered');
        } catch (\Exception $e) {
            return $apiResponse->internalServerError('Unable to create user');
        }
    }

    /**
     * Update a user.
     */
    #[Route('/{id}', name: 'api_users_update', methods: ['PUT'])]
    #[OA\RequestBody(
        description: 'User object to update',
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'email', type: 'string'),
                new OA\Property(property: 'password', type: 'string', nullable: true),
                new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string')),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'User updated successfully',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: true),
                new OA\Property(property: 'message', type: 'string', example: 'User updated successfully'),
                new OA\Property(property: 'data', type: 'object'),
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Validation error',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'Validation error'),
                new OA\Property(property: 'errors', type: 'object'),
            ]
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'User not found',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'User not found'),
            ]
        )
    )]
    #[OA\Response(
        response: 409,
        description: 'Email already exists',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'Email already registered'),
            ]
        )
    )]
    public function update(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
        ApiResponseService $apiResponse
    ): JsonResponse {
        if (!$user) {
            return $apiResponse->notFound('User not found');
        }

        // Vérifier le contenu JSON
        $data = json_decode($request->getContent(), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $apiResponse->error('Invalid JSON payload');
        }

        $constraint = new Assert\Collection([
            'email' => [
                new Assert\Optional([
                    new Assert\NotBlank(['message' => 'Email cannot be blank']),
                    new Assert\Email(['message' => 'Please provide a valid email address'])
                ])
            ],
            'password' => [
                new Assert\Optional([
                    new Assert\NotBlank(['message' => 'Password cannot be blank']),
                    new Assert\Length(['min' => 6, 'minMessage' => 'Password must be at least {{ limit }} characters long'])
                ])
            ],
            'roles' => [
                new Assert\Optional([
                    new Assert\Type(['type' => 'array', 'message' => 'Roles must be an array']),
                    new Assert\All([
                        new Assert\Type(['type' => 'string', 'message' => 'Each role must be a string'])
                    ])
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
            return $apiResponse->validationError($errorMessages);
        }

        // Vérifier si l'email existe déjà (si modifié)
        if (isset($data['email']) && $data['email'] !== $user->getEmail()) {
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $data['email']]);
            if ($existingUser) {
                return $apiResponse->conflict('Email already registered');
            }
            $user->setEmail($data['email']);
        }

        try {
            // Mettre à jour le mot de passe si fourni
            if (isset($data['password'])) {
                $hashedPassword = $passwordHasher->hashPassword($user, $data['password']);
                $user->setPassword($hashedPassword);
            }

            // Mettre à jour les rôles si fournis
            if (isset($data['roles'])) {
                $user->setRoles($data['roles']);
            }

            // Valider l'entité User
            $validationErrors = $validator->validate($user);
            if (count($validationErrors) > 0) {
                $errorMessages = [];
                foreach ($validationErrors as $error) {
                    $errorMessages[$error->getPropertyPath()][] = $error->getMessage();
                }
                return $apiResponse->validationError($errorMessages);
            }

            $entityManager->flush();

            // Formatage manuel des données
            $formattedUser = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
            ];

            return $apiResponse->success($formattedUser, 'User updated successfully');
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
            return $apiResponse->conflict('Email already registered');
        } catch (\Exception $e) {
            return $apiResponse->internalServerError('Unable to update user');
        }
    }

    /**
     * Delete a user.
     */
    #[Route('/{id}', name: 'api_users_delete', methods: ['DELETE'])]
    #[OA\Response(
        response: 204,
        description: 'User deleted successfully',
    )]
    #[OA\Response(
        response: 404,
        description: 'User not found',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: false),
                new OA\Property(property: 'message', type: 'string', example: 'User not found'),
            ]
        )
    )]
    public function delete(User $user, EntityManagerInterface $entityManager, ApiResponseService $apiResponse): JsonResponse
    {
        if (!$user) {
            return $apiResponse->notFound('User not found');
        }

        try {
            $entityManager->remove($user);
            $entityManager->flush();

            return $apiResponse->noContent();
        } catch (\Exception $e) {
            return $apiResponse->internalServerError('Unable to delete user');
        }
    }
}
