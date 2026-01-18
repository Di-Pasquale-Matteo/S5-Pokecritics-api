<?php

namespace App\State;

use ApiPlatform\State\ProviderInterface;
use App\Entity\Favorite;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use ApiPlatform\Metadata\Operation;

class FavoriteByMeAndPokemonProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private readonly EntityManagerInterface $em,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?Favorite
    {
        $user = $this->security->getUser();
        $pokemon = $uriVariables['idPokemon'];

        return $this->em->getRepository(Favorite::class)->findOneBy([
            'user' => $user,
            'pokemon' => $pokemon,
        ]);
    }
}