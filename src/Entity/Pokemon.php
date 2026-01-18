<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\PokemonRepository;
use App\State\PendingPokemonProvider;
use App\State\PokemonProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(
    fields: ['officialPokemonId'],
    message: 'A Pokemon with this official id already exists.'
)]
#[ORM\Entity(repositoryClass: PokemonRepository::class)]
#[ORM\Table(uniqueConstraints: [new ORM\UniqueConstraint(columns: ["officialPokemonId"])])]
#[ApiResource(
    shortName: 'Pokemons',
    operations: [
        new GetCollection(),
        new GetCollection(
            uriTemplate: '/pokemons/pending',
            normalizationContext: ['groups' => ['pokemon:read']],
            security: "is_granted('ROLE_ADMIN')",
            provider: PendingPokemonProvider::class
        ),
        new Get(),
        new Post(
            denormalizationContext: ["groups" => ['pokemon:write']],
            security: "is_granted('ROLE_USER')",
            validationContext: ["groups" => ["Default", "pokemon:write"]],
            processor: PokemonProcessor::class,
        ),
        new Patch(
            denormalizationContext: ["groups" => ['pokemon:update']],
            security: "is_granted('POKEMON_EDIT',object)",
            validationContext: ["groups" => ["Default", "pokemon:update"]],
            processor: PokemonProcessor::class
        ),
        new Delete(security: "is_granted('POKEMON_DELETE',object)")
    ],
    normalizationContext: ["groups" => ['pokemon:read']],
)]
class Pokemon
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['pokemon:read', 'review:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(groups: ['pokemon:write'])]
    #[Assert\NotNull(groups: ['pokemon:write'])]
    #[Assert\Length(min: 3, max: 255, minMessage: 'The name can\'t be shorter than 3 characters', maxMessage: "The name can\'t be longer than 255 characters", groups: ['pokemon:write', 'pokemon:update'])]
    #[Groups(['pokemon:read', 'review:read', 'pokemon:write', 'pokemon:update'])]
    private ?string $name = null;

    #[ORM\Column(type: Types::INTEGER, unique: true)]
    #[Assert\NotBlank(groups: ['pokemon:write'])]
    #[Assert\NotNull(groups: ['pokemon:write'])]
    #[Assert\GreaterThan(value:0, groups: ['pokemon:write', 'pokemon:update'])]
    #[Groups(['pokemon:read', 'review:read', 'pokemon:write', 'pokemon:update'])]
    private ?int $officialPokemonId = null;

    /**
     * @var ?string The url to the image
     */
    #[ORM\Column]
    #[ApiProperty(writable: false)]
    #[Groups(['pokemon:read', 'review:read'])]
    private ?string $imageUrl = null;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotBlank(groups: ['pokemon:write'])]
    #[Assert\NotNull(groups: ['pokemon:write'])]
    #[Assert\GreaterThan(value:0, groups: ['pokemon:write', 'pokemon:update'])]
    #[Groups(['pokemon:read', 'review:read', 'pokemon:write', 'pokemon:update'])]
    private ?int $hp = null;

    #[ORM\Column(type: Types::JSON)]
    #[Assert\NotBlank(groups: ['pokemon:write'])]
    #[Assert\NotNull(groups: ['pokemon:write'])]
    #[Assert\Choice(
        choices: ['Normal','Feu', 'Eau', 'Plante', 'Electrik', 'Psy', 'Combat', 'Roche', 'Sol', 'Vol', 'Insecte', 'Spectre', 'Dragon', 'Ténèbres', 'Acier', 'Fée'],
        multiple: true,
        groups: ['pokemon:write', 'pokemon:update']
    )]
    #[Groups(['pokemon:read', 'review:read', 'pokemon:write', 'pokemon:update'])]
    private array $types = [];

    /**
     * @var Collection<int, Review>
     */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'subject', cascade: ['persist'], orphanRemoval: true)]
    private Collection $reviews;


    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['pokemon:read','pokemon:update'])]
    private bool $validated = false;




    public function __construct()
    {
        $this->reviews = new ArrayCollection();
    }



    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getOfficialPokemonId(): ?int
    {
        return $this->officialPokemonId;
    }

    public function setOfficialPokemonId(?int $officialPokemonId): void
    {
        $this->officialPokemonId = $officialPokemonId;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): void
    {
        $this->imageUrl = $imageUrl;
    }

    public function getHp(): ?int
    {
        return $this->hp;
    }

    public function setHp(int $hp): static
    {
        $this->hp = $hp;

        return $this;
    }

    public function getTypes(): array
    {
        return $this->types;
    }

    public function setTypes(array $types): static
    {
        $this->types = $types;

        return $this;
    }

    /**
     * @return Collection<int, Review>
     */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    public function addReview(Review $review): static
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews->add($review);
            $review->setSubject($this);
        }

        return $this;
    }

    public function removeReview(Review $review): static
    {
        // set the owning side to null (unless already changed)
        if ($this->reviews->removeElement($review) && $review->getSubject() === $this) {
            $review->setSubject(null);
        }

        return $this;
    }

    public function isValidated(): bool
    {
        return $this->validated;
    }

    public function setValidated(bool $validated): self
    {
        $this->validated = $validated;
        return $this;
    }

    #[Groups(['pokemon:read'])]
    public function getReviewCount(): int
    {
        return $this->reviews->count();
    }

    #[Groups(['pokemon:read'])]
    public function getAverageScore(): ?float
    {
        if ($this->reviews->isEmpty()) {
            return null;
        }

        $total = 0;
        foreach ($this->reviews as $review) {
            $total += $review->getScore();
        }

        return round($total / $this->reviews->count(), 1);
    }

}
