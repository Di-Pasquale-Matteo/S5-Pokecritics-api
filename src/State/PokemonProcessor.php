<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Pokemon;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class PokemonProcessor implements ProcessorInterface
{

    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,Security $security
    )
    {$this->security = $security;}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        /**
         * @var ?Pokemon $data
         */


        if ($operation instanceof Post) {
            if ($this->security->isGranted('ROLE_ADMIN')) {
                $data->setValidated(true);
            } else {
                $data->setValidated(false);
            }
        }


        if($data->getOfficialPokemonId() != null) {
            $imageUrl = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/" . $data->getOfficialPokemonId() . ".png";
            $data->setImageUrl($imageUrl);
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
