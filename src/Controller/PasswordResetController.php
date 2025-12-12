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
use Symfony\Component\Validator\Validator\ValidatorInterface;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Authentication')]
class PasswordResetController extends AbstractController
{
    /**
     * Request a password reset.
     */
    #[Route('/api/forgot-password', name: 'api_forgot_password', methods: ['POST'])]
    #[OA\RequestBody(
        description: 'User email to request a password reset',
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'user@example.com'),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'If an account with that email exists, a password reset link has been sent.',
    )]
    public function forgotPassword(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        ApiResponseService $apiResponse
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? null;

        if (!$email) {
            return $apiResponse->error('Email is required');
        }

        $user = $userRepository->findOneBy(['email' => $email]);

        // Always return a generic success message to prevent email enumeration
        if (!$user) {
            return $apiResponse->success(null, 'If an account with that email exists, a password reset link has been sent.');
        }

        // Generate a reset token
        $resetToken = bin2hex(random_bytes(32));
        $user->setResetToken($resetToken);
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour')); // Token valid for 1 hour

        $entityManager->persist($user);
        $entityManager->flush();

        // TODO: Send email to user with reset link (e.g., /api/reset-password/{token})
        // For now, we'll just log the token
        $this->addFlash('success', 'Reset token: ' . $resetToken); // This flash message is for demonstration/debugging

        return $apiResponse->success(null, 'If an account with that email exists, a password reset link has been sent.');
    }

    /**
     * Reset password using a token.
     */
    #[Route('/api/reset-password/{token}', name: 'api_reset_password', methods: ['POST'])]
    #[OA\Parameter(
        name: 'token',
        in: 'path',
        description: 'The password reset token sent to the user',
        required: true,
    )]
    #[OA\RequestBody(
        description: 'The new password',
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'newPassword', type: 'string', example: 'new_password123'),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Password has been reset successfully',
    )]
    #[OA\Response(
        response: 400,
        description: 'Invalid or expired reset token or invalid new password',
    )]
    public function resetPassword(
        string $token,
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        ApiResponseService $apiResponse
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $newPassword = $data['newPassword'] ?? null;

        if (!$newPassword) {
            return $apiResponse->error('New password is required');
        }

        // Find user by reset token
        $user = $userRepository->findOneBy(['resetToken' => $token]);

        if (!$user || $user->getResetTokenExpiresAt() < new \DateTimeImmutable()) {
            return $apiResponse->error('Invalid or expired reset token');
        }

        // Validate the new password (re-use User entity validation)
        $user->setPassword($newPassword); // Temporarily set to validate
        $errors = $validator->validateProperty($user, 'password'); // Validate only password property
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages['password'][] = $error->getMessage();
            }
            return $apiResponse->validationError($errorMessages, (string) $errors);
        }

        // Hash and set the new password
        $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
        $user->setPassword($hashedPassword);

        // Invalidate the reset token
        $user->setResetToken(null);
        $user->setResetTokenExpiresAt(null);

        $entityManager->persist($user);
        $entityManager->flush();

        return $apiResponse->success(null, 'Password has been reset successfully');
    }
}
