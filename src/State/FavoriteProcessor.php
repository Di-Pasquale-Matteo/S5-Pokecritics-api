<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Favorite;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class FavoriteProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator, // injecter le validator
        private readonly Security $security,
    )
    {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $data->setUser($this->security->getUser());

        $toProcess=$data;
        if ($operation->getMethod() === 'POST') {
            $favorite = new Favorite();

            $favorite->setUser($data->getUser());
            $favorite->setPokemon($data->getPokemon());

            $existing = $this->em->getRepository(Favorite::class)->findOneBy([
                'user' => $favorite->getUser(),
                'pokemon' => $favorite->getPokemon(),
            ]);

            if ($existing !== null) {
                throw new UnprocessableEntityHttpException(
                    "User cannot put a pokemon in favorite multiple time."
                );
            }
            if (!$favorite->getPokemon()->isValidated()) {
                throw new UnprocessableEntityHttpException(
                    'This Pokemon have not been validated yet.'
                );
            }
            $toProcess=$favorite;
        }


        $errors = $this->validator->validate($toProcess, null, ['Default', 'favorite:write']);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getPropertyPath() . ': ' . $error->getMessage();
            }
            throw new BadRequestHttpException(implode("\n", $messages));
        }

        return $this->persistProcessor->process($toProcess, $operation, $uriVariables, $context);
    }
}
