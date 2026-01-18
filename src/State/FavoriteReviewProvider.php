<?php

namespace App\State;

use ApiPlatform\State\ProviderInterface;
use App\Repository\ReviewRepository;
use Symfony\Bundle\SecurityBundle\Security;
use ApiPlatform\Metadata\Operation;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class FavoriteReviewProvider implements ProviderInterface
{
    public function __construct(
        private readonly ReviewRepository $reviewRepository,
        private readonly Security $security
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|null|object
    {
        $user = $this->security->getUser();

        return $this->reviewRepository
            ->findLatestReviewsFromFavorites($user, 10);
    }
}