<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\ReviewRepository;
use App\State\FavoriteReviewProvider;
use App\State\ReviewByMeAndPokemonProvider;
use App\State\ReviewProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Table(uniqueConstraints: [new ORM\UniqueConstraint(columns: ["reviewer_id", "subject_id"])])]
#[UniqueEntity(fields: ['reviewer', 'subject'], message: "User cannot leave more than one review for a pokemon")]
#[ApiResource(
    operations: [
        new Get(),
        new Patch(
            security: "is_granted('REVIEW_EDIT', object)",
            processor: ReviewProcessor::class
        ),
        new Delete(
            security: "is_granted('REVIEW_DELETE', object)"
        ),
    ],
    normalizationContext: ['groups' => ['review:read']],
    denormalizationContext: ['groups' => ['review:write']],
    validationContext: ['groups' => ['Default', 'review:write']]
)]
#[ApiResource(
    uriTemplate: '/reviews',
    operations: [
        new Post(
            security: "is_granted('REVIEW_POST', object)",
            processor: ReviewProcessor::class
        )
    ],
    denormalizationContext: ['groups' => ['review:write']],
)]
#[ApiResource(
    uriTemplate: '/users/{idUser}/reviews',
    operations: [
        new GetCollection(),
    ],
    uriVariables: [
        'idUser' => new Link(
            toProperty: 'reviewer',
            fromClass: User::class,
        )
    ],
    normalizationContext: ["groups" => ["review:read"]],
    order: ['publicationDate' => 'DESC'],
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
    normalizationContext: ["groups" => ['review:read']],
    order: ['publicationDate' => 'DESC'],
)]
#[ApiResource(
    uriTemplate: '/me/pokemons/{idPokemon}/reviews',
    operations: [
        new Get(security: "is_granted('REVIEW_ME', object)", provider: ReviewByMeAndPokemonProvider::class),
    ],
    uriVariables: [
        'idPokemon' => new Link(
            toProperty: 'subject',
            fromClass: Pokemon::class,
        )
    ],
    normalizationContext: ["groups" => ['review:read']],
)]
#[ApiResource(
    uriTemplate: '/me/favorites/reviews',
    operations: [
        new GetCollection(
            security: "is_granted('REVIEW_ME', object)",
            provider: FavoriteReviewProvider::class,
        )
    ],
    normalizationContext: ['groups' => ['review:read']]
)]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['review:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Assert\NotBlank(groups: ['review:write'])]
    #[Assert\NotNull(groups: ['review:write'])]
    #[Groups(['review:write','review:read'])]
    private ?User $reviewer = null;

    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Assert\NotBlank(groups: ['review:write'])]
    #[Assert\NotNull(groups: ['review:write'])]
    #[Groups(['review:write', 'review:read'])]
    private ?Pokemon $subject = null;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotBlank(groups: ['review:write'])]
    #[Assert\NotNull(groups: ['review:write'])]
    #[Assert\Range(notInRangeMessage: 'The score should be a number between 1 and 5', min: 1, max: 5, groups:['review:write'])]
    #[Groups(['review:read', 'review:write'])]
    private ?int $score = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(groups: ['review:write'])]
    #[Assert\NotNull(groups: ['review:write'])]
    #[Assert\Length(min: 4, max: 255, minMessage: 'The review can\'t be shorter than 4 characters', maxMessage: 'The review can\'t be longer than 255 characters', groups: ['review:write'])]
    #[Groups(['review:read', 'review:write'])]
    private ?string $message = null;

    #[ORM\Column]
    #[ApiProperty(writable: false)]
    #[Groups(['review:read'])]
    private ?\DateTime $publicationDate = null;

    #[ORM\PrePersist]
    public function prePersistDatePublication() : void {
        $this->publicationDate = new \DateTime();
    }

    public function getPublicationDate(): ?\DateTime
    {
        return $this->publicationDate;
    }

    public function setPublicationDate(?\DateTime $publicationDate): void
    {
        $this->publicationDate = $publicationDate;
    }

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
