<?php

namespace App\State;

use ApiPlatform\State\ProviderInterface;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\Metadata\Operation;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FavoritePokemonProvider implements ProviderInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    )
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|null|object
    {
        $user = $this->em->getRepository(User::class)->find($uriVariables['idUser']);

        if (!$user) {
            throw new NotFoundHttpException();
        }

        return array_map(
            fn($favorite) => $favorite->getPokemon(),
            $user->getFavorites()->toArray()
        );
    }
}