<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Yaml\Exception\RuntimeException;

class ReviewPostProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator, // injecter le validator
    )
    {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if (isset($uriVariables['idUser'])) {
            $user = $this->em->getRepository(User::class)->find($uriVariables['idUser']);
            if (!$user) {
                throw new \RuntimeException('User not found');
            }
            $data->setReviewer($user);
        }

        $existing = $this->em->getRepository(Review::class)->findOneBy([
            'reviewer' => $data->getReviewer(),
            'subject'  => $data->getSubject(),
        ]);

        if ($existing !== null) {
            throw new UnprocessableEntityHttpException(
                'User cannot leave more than one review for this Pokémon.'
            );
        }


        $errors = $this->validator->validate($data, null, ['Default', 'review:pokemon:write']);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getPropertyPath() . ': ' . $error->getMessage();
            }
            throw new BadRequestHttpException(implode("\n", $messages));
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
