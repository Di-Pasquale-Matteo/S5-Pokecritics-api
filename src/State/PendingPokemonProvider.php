<?php


namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Pokemon;
use Doctrine\ORM\EntityManagerInterface;

class PendingPokemonProvider implements ProviderInterface
{
    public function __construct(private EntityManagerInterface $em) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return $this->em->getRepository(Pokemon::class)->findBy([
            'validated' => false,
        ]);
    }
}