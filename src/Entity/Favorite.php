<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Post;
use App\Repository\FavoriteRepository;
use App\State\FavoriteByMeAndPokemonProvider;
use App\State\FavoritePokemonProvider;
use App\State\FavoriteProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FavoriteRepository::class)]
#[ORM\Table(uniqueConstraints: [new ORM\UniqueConstraint(columns: ["user_id", "pokemon_id"])])]
#[UniqueEntity(fields: ['user', 'pokemon'], message: "User cannot put a pokemon in favorite multiple time")]
#[ApiResource(
    operations: [
        new Get(),
        new Delete(
            security: "is_granted('FAVORITE_DELETE', object)"
        ),
    ],
    normalizationContext: ['groups' => ['favorite:read']],
    denormalizationContext: ['groups' => ['favorite:write']],
)]
#[ApiResource(
    uriTemplate: '/favorites',
    operations: [
        new Post(
            security: "is_granted('FAVORITE_POST', object)",
            processor: FavoriteProcessor::class
        )
    ],
    denormalizationContext: ['groups' => ['favorite:write']],
)]
#[ApiResource(
    uriTemplate: '/users/{idUser}/favorites',
    operations: [
        new GetCollection(),
    ],
    uriVariables: [
        'idUser' => new Link(
            toProperty: 'user',
            fromClass: User::class,
        )
    ],
    normalizationContext: ["groups" => ["favorite:read"]],
)]
#[ApiResource(
    uriTemplate: '/users/{idUser}/favorites-pokemon',
    operations: [
        new GetCollection(
            provider: FavoritePokemonProvider::class,
        ),
    ],
    uriVariables: [
        'idUser' => new Link(
            toProperty: 'user',
            fromClass: User::class,
        )
    ],
    normalizationContext: ["groups" => ["pokemon:read"]],
)]
#[ApiResource(
    uriTemplate: '/me/pokemons/{idPokemon}/favorites',
    operations: [
        new Get(security: "is_granted('REVIEW_ME', object)", provider: FavoriteByMeAndPokemonProvider::class),
    ],
    uriVariables: [
        'idPokemon' => new Link(
            toProperty: 'pokemon',
            fromClass: Pokemon::class,
        )
    ],
    normalizationContext: ["groups" => ['favorite:read']],
)]
class Favorite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['favorite:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'favorites')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Assert\NotBlank(groups: ['favorite:write'])]
    #[Assert\NotNull(groups: ['favorite:write'])]
    #[Groups(['favorite:read', 'favorite:write'])]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Assert\NotBlank(groups: ['favorite:write'])]
    #[Assert\NotNull(groups: ['favorite:write'])]
    #[Groups(['favorite:read', 'favorite:write', 'pokemon:read'])]
    private ?Pokemon $pokemon = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getPokemon(): ?Pokemon
    {
        return $this->pokemon;
    }

    public function setPokemon(?Pokemon $pokemon): static
    {
        $this->pokemon = $pokemon;

        return $this;
    }
}
