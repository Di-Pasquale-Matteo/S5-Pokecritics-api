<?php

namespace App\State;

use ApiPlatform\State\ProviderInterface;
use App\Entity\Review;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use ApiPlatform\Metadata\Operation;

class ReviewByMeAndPokemonProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private readonly EntityManagerInterface $em,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?Review
    {
        $user = $this->security->getUser();
        $pokemon = $uriVariables['idPokemon'];

        return $this->em->getRepository(Review::class)->findOneBy([
            'reviewer' => $user,
            'subject' => $pokemon,
        ]);
    }
}