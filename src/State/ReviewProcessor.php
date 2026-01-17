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

class ReviewProcessor implements ProcessorInterface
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

        $toProcess=$data;
        if ($operation->getMethod() === 'POST') {
            $review = new Review();

            $review->setReviewer($data->getReviewer());
            $review->setSubject($data->getSubject());
            $review->setScore($data->getScore());
            $review->setMessage($data->getMessage());

            $existing = $this->em->getRepository(Review::class)->findOneBy([
                'reviewer' => $review->getReviewer(),
                'subject' => $review->getSubject(),
            ]);

            if ($existing !== null) {
                throw new UnprocessableEntityHttpException(
                    'User cannot leave more than one review for this Pokémon.'
                );
            }
            if (!$review->getSubject()->isValidated()) {
                throw new UnprocessableEntityHttpException(
                    'This Pokemon have not been validated yet.'
                );
            }
            $toProcess=$review;
        }


        $errors = $this->validator->validate($data, null, ['Default', 'review:pokemon:write']);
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
