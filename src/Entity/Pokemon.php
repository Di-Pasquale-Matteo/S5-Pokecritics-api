<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Repository\PokemonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PokemonRepository::class)]
#[ApiResource(
    normalizationContext: ["groups" => ['pokemon:read', 'review:user:read']],
    denormalizationContext: ["groups" => ['pokemon:write']]
)]
class Pokemon
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['pokemon:read', 'review:pokemon:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['pokemon:read', 'review:pokemon:read'])]
    private ?string $name = null;

    #[ORM\Column]
    #[Groups(['pokemon:read', 'review:pokemon:read'])]
    private ?int $hp = null;

    #[ORM\Column(type: Types::JSON)]
    #[Assert\Choice(
        choices: ['Feu', 'Eau', 'Plante', 'Electrik', 'Psy', 'Combat', 'Roche', 'Sol', 'Vol', 'Insecte', 'Spectre', 'Dragon', 'Ténèbres', 'Acier', 'Fée'],
        multiple: true
    )]
    #[Groups(['pokemon:read', 'review:pokemon:read'])]
    private array $types = [];

    /**
     * @var Collection<int, Review>
     */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'subject', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['serialization:pokemon:read'])]
    private Collection $reviews;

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
        if ($this->reviews->removeElement($review)) {
            // set the owning side to null (unless already changed)
            if ($review->getSubject() === $this) {
                $review->setSubject(null);
            }
        }

        return $this;
    }
}
