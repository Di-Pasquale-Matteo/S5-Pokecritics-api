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


#[ORM\Entity(repositoryClass: UserRepository::class)]
#[UniqueEntity('login', message : "Cette valeur de login est déjà prise!")]
#[UniqueEntity('adresseEmail', message : "Cette valeur d'email est déjà prise!")]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_LOGIN', fields: ['login'])]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['adresseEmail'])]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(
            denormalizationContext: ["groups" => ['serialization:user:create']],
            validationContext: ["groups" => ["Default", "validation:user:create"]],
            processor: UserProcessor::class
        ),
        new Patch(
            denormalizationContext: ["groups" => ['serialization:user:update']],
            security: "is_granted('USER_EDIT', object)",
            validationContext: ["groups" => ["Default", "validation:user:update"]],
            processor: UserProcessor::class
        ),
        new Delete(security: "is_granted('USER_EDIT', object)")
    ],
    normalizationContext: ["groups" => ['serialization:user:read']],

)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['serialization:user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank (groups: ["validation:user:create"])]
    #[Assert\NotNull (groups: ["validation:user:create"])]
    #[Assert\Length(min: 4, max: 20, minMessage: 'Il faut au moins 4 caractères!', maxMessage: 'Il ne faut pas dépasser 20 caractères')]
    #[Groups(['serialization:user:read', 'serialization:user:create'])]
    private ?string $login = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    #[ApiProperty(readable: false, writable: false)]
    private ?string $password = null;

    #[Assert\NotBlank (groups: ["validation:user:create"])]
    #[Assert\NotNull (groups: ["validation:user:create"])]
    #[Assert\Length(min: 8, max: 30, minMessage: "Le mot de passe doit avoir au moins 8 caractères", maxMessage: "Le mot de passe ne peut pas dépasser 30 caractères")]
    #[Assert\Regex("#^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d\w\W]{8,30}$#", message: "Le mot de passe doit comporter au moins une minuscule, une majuscule et un chiffre")]
    #[ApiProperty(readable: false)]
    #[Groups(['serialization:user:create', 'serialization:user:update'])]
    private ?string $plainPassword = null;


    #[ApiProperty(readable: false)]
    #[UserPassword (groups: ["validation:user:update"])]
    #[Groups(['serialization:user:update'])]
    private ?string $currentPlainPassword = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank (groups: ["validation:user:create"])]
    #[Assert\NotNull (groups: ["validation:user:create"])]
    #[Assert\Email(message: 'L\'adresse email n\'est pas valide')]
    #[Groups(['serialization:user:read','serialization:user:create', 'serialization:user:update'])]
    private ?string $adresseEmail = null;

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

    public function getAdresseEmail(): ?string
    {
        return $this->adresseEmail;
    }

    public function setAdresseEmail(string $adresseEmail): static
    {
        $this->adresseEmail = $adresseEmail;

        return $this;
    }

    public function isPremium(): ?bool
    {
        return $this->premium;
    }

    public function setPremium(bool $premium): static
    {
        $this->premium = $premium;

        return $this;
    }

}
