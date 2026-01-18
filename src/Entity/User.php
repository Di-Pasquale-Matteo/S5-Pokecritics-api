<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\UserRepository;
use App\State\UserProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;


#[ORM\Entity(repositoryClass: UserRepository::class)]
#[UniqueEntity('login', message : "Cette valeur de login est déjà prise!")]
#[UniqueEntity('emailAddress', message : "Cette valeur d'email est déjà prise!")]
#[ORM\Table(
    name: 'user',
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_LOGIN', columns: ['login']),
        new ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', columns: ['emailAddress']),
    ],
)]
#[UniqueEntity('login', message: "Cette valeur de login est déjà prise!")]
#[UniqueEntity('emailAddress', message: "Cette valeur d'email est déjà prise!")]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(
            denormalizationContext: ["groups" => ['user:create']],
            validationContext: ["groups" => ["Default", "user:create"]],
            processor: UserProcessor::class
        ),
        new Patch(
            denormalizationContext: ["groups" => ['user:update']],
            security: "is_granted('USER_EDIT', object)",
            validationContext: ["groups" => ["Default", "user:update"]],
            processor: UserProcessor::class
        ),
        new Delete(security: "is_granted('USER_DELETE', object)")
    ],
    normalizationContext: ["groups" => ['user:read', 'review:read']],

)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read', 'review:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank (groups: ["user:create"])]
    #[Assert\NotNull (groups: ["user:create"])]
    #[Assert\Length(min: 4, max: 20, minMessage: 'The login needs to be at least 4 characters long!', maxMessage: 'The login can\'t be longer than 20 characters!')]
    #[Groups(['user:read', 'user:create', 'review:read'])]
    private ?string $login = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    #[ApiProperty(readable: true, writable: false)]
    #[Groups(['user:read',])]
    private array $roles = [];

    /**
     * @var ?string The hashed password
     */
    #[ORM\Column]
    #[ApiProperty(readable: false, writable: false)]
    private ?string $password = null;

    #[Assert\NotBlank (groups: ["user:create"])]
    #[Assert\NotNull (groups: ["user:create"])]
    #[Assert\Length(min: 8, max: 30, minMessage: "Le mot de passe doit avoir au moins 8 caractères", maxMessage: "Le mot de passe ne peut pas dépasser 30 caractères")]
    #[Assert\Regex("#^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d\w\W]{8,30}$#", message: "Le mot de passe doit comporter au moins une minuscule, une majuscule et un chiffre")]
    #[ApiProperty(readable: false)]
    #[Groups(['user:create', 'user:update'])]
    private ?string $plainPassword = null;


    #[ApiProperty(readable: false)]
    #[UserPassword (groups: ["user:update"])]
    #[Groups(['user:update'])]
    private ?string $currentPlainPassword = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank (groups: ["user:create"])]
    #[Assert\NotNull (groups: ["user:create"])]
    #[Assert\Email(message: 'This emailAddress is invalid')]
    #[Groups(['user:read','user:create', 'user:update', 'review:read'])]
    private ?string $emailAddress = null;

    /**
     * @var Collection<int, Review>
     */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'reviewer', cascade: ['persist'], orphanRemoval: true)]
    private Collection $reviews;

    /**
     * @var Collection<int, Favorite>
     */
    #[ORM\OneToMany(targetEntity: Favorite::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $favorites;

    public function __construct()
    {
        $this->reviews = new ArrayCollection();
        $this->favorites = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function setLogin(string $login): static
    {
        $this->login = $login;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->login;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    /**
     * @param string|null $plainPassword
     */
    public function setPlainPassword(?string $plainPassword): void
    {
        $this->plainPassword = $plainPassword;
    }

    public function getCurrentPlainPassword(): ?string
    {
        return $this->currentPlainPassword;
    }

    public function setCurrentPlainPassword(?string $currentPlainPassword): void
    {
        $this->currentPlainPassword = $currentPlainPassword;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
        $this->currentPlainPassword = null;
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    public function getEmailAddress(): ?string
    {
        return $this->emailAddress;
    }

    public function setEmailAddress(string $emailAddress): static
    {
        $this->emailAddress = $emailAddress;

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
            $review->setReviewer($this);
        }

        return $this;
    }

    public function removeReview(Review $review): static
    {
        // set the owning side to null (unless already changed)
        if ($this->reviews->removeElement($review) && $review->getReviewer() === $this) {
            $review->setReviewer(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, Pokemon>
     */
    public function getFavorites(): Collection
    {
        return $this->favorites;
    }

    public function addFavorite(Pokemon $favorite): static
    {
        if (!$this->favorites->contains($favorite)) {
            $this->favorites->add($favorite);
        }

        return $this;
    }

    public function removeFavorite(Pokemon $favorite): static
    {
        $this->favorites->removeElement($favorite);

        return $this;
    }

}
