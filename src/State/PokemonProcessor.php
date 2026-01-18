<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Pokemon;
use App\Entity\Review;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class PokemonProcessor implements ProcessorInterface
{

    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,Security $security,
        private readonly EntityManagerInterface $em,

    )
    {$this->security = $security;
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        /**
         * @var ?Pokemon $data
         */

        if ($operation instanceof Post) {
            $data->setValidated($this->security->isGranted('ROLE_ADMIN'));
        }

        if ($data->getOfficialPokemonId()) {
            $data->setImageUrl(
                "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/"
                . $data->getOfficialPokemonId()
                . ".png"
            );
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
