<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\ReviewRepository;
use App\State\ReviewProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[ORM\Table(uniqueConstraints: [new ORM\UniqueConstraint(columns: ["reviewer_id", "subject_id"])])]
#[UniqueEntity(fields: ['reviewer', 'subject'], message: "User cannot leave more than one review for a pokemon")]
#[ApiResource(
    uriTemplate: '/users/{idUser}/reviews',
    operations: [
        new Post(security: "is_granted('REVIEW_POST',object)",processor: ReviewProcessor::class),
        new GetCollection(),
    ],
    uriVariables: [
        'idUser' => new Link(
            toProperty: 'reviewer',
            fromClass: User::class,
        )
    ],
    normalizationContext: ["groups" => ["review:pokemon:read"]],
    denormalizationContext: ["groups" => ['review:pokemon:write']],
    validationContext: ["groups" => ["Default", "review:pokemon:write"]],
)]
#[ApiResource(
    uriTemplate: '/users/{idUser}/reviews/{idReview}',
    operations: [
        new Get(),
        new Patch(
            denormalizationContext: ["groups" => ['review:pokemon:update']],
            security: "is_granted('REVIEW_EDIT',object)",
            validationContext: ["groups" => ["Default", "review:pokemon:update"]],
            processor: ReviewProcessor::class
        ),
        new Delete(security: "is_granted('REVIEW_DELETE',object)"),
    ],
    uriVariables: [
        'idUser' => new Link(
            toProperty: 'reviewer',
            fromClass: User::class,
        ),
        'idReview' => new Link(
            fromClass: Review::class,
        )
    ],
    normalizationContext: ["groups" => ["review:pokemon:read"]],
)]
#[ApiResource(
    uriTemplate: '/pokemons/{idPokemon}/reviews',
    operations: [
        new GetCollection(),
    ],
    uriVariables: [
        'idPokemon' => new Link(
            toProperty: 'subject',
            fromClass: Pokemon::class,
        )
    ],
    normalizationContext: ["groups" => ['review:user:read']],
)]
#[ApiResource(
    uriTemplate: '/pokemons/{idPokemon}/reviews/{idReview}',
    operations: [
        new Get(),
        new Delete(security: "is_granted('REVIEW_DELETE',object)"),
    ],
    uriVariables: [
        'idPokemon' => new Link(
            toProperty: 'subject',
            fromClass: Pokemon::class,
        ),
        'idReview' => new Link(
            fromClass: Review::class,
        )
    ],
    normalizationContext: ["groups" => ['review:user:read']]
)]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['review:user:read', 'review:pokemon:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Groups(['review:user:read'])]
    private ?User $reviewer = null;

    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Assert\NotBlank(groups: ['review:pokemon:write'])]
    #[Assert\NotNull(groups: ['review:pokemon:write'])]
    #[Groups(['review:pokemon:write', 'review:pokemon:read'])]
    private ?Pokemon $subject = null;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotBlank(groups: ['review:pokemon:write'])]
    #[Assert\NotNull(groups: ['review:pokemon:write'])]
    #[Assert\Range(notInRangeMessage: 'The score should be a number between 0 and 10', min: 0, max: 10, groups:['review:pokemon:write', 'review:pokemon:update'])]
    #[Groups(['review:user:read', 'review:pokemon:write', 'review:pokemon:read', 'review:pokemon:update'])]
    private ?int $score = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(groups: ['review:pokemon:write'])]
    #[Assert\NotNull(groups: ['review:pokemon:write'])]
    #[Assert\Length(min: 4, max: 255, minMessage: 'The review can\'t be shorter than 4 characters', maxMessage: 'The review can\'t be longer than 255 characters', groups: ['review:pokemon:write', 'review:pokemon:update'])]
    #[Groups(['review:user:read', 'review:pokemon:write', 'review:pokemon:read', 'review:pokemon:update'])]
    private ?string $message = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReviewer(): ?User
    {
        return $this->reviewer;
    }

    public function setReviewer(?User $reviewer): static
    {
        $this->reviewer = $reviewer;

        return $this;
    }

    public function getSubject(): ?Pokemon
    {
        return $this->subject;
    }

    public function setSubject(?Pokemon $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getScore(): ?int
    {
        return $this->score;
    }

    public function setScore(int $score): static
    {
        $this->score = $score;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }
}
