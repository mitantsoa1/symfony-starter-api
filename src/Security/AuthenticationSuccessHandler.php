<?php

namespace App\Security;

use App\Service\ApiResponseService;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class AuthenticationSuccessHandler
{
    private NormalizerInterface $serializer;
    private ApiResponseService $apiResponse;

    public function __construct(NormalizerInterface $serializer, ApiResponseService $apiResponse)
    {
        $this->serializer = $serializer;
        $this->apiResponse = $apiResponse;
    }

    public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
    {
        $data = $event->getData();
        $user = $event->getUser();

        if (!$user instanceof UserInterface) {
            return;
        }

        $data['user'] = $this->serializer->normalize($user, null, ['groups' => 'user:read']);

        $response = $this->apiResponse->success($data, 'Login successful');
        $event->setResponse($response);
    }
}
