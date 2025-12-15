<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Post;
use App\Repository\ReviewRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[UniqueEntity(fields: ['reviewer', 'subject'], message: "User cannot leave more than one review for a pokemon")]
#[ApiResource(
    operations: [
        new Post(),
        new Delete()
    ],
    normalizationContext: ["groups" => ['review:read']],
    denormalizationContext: ["groups" => ['review:write']],
    validationContext: ["groups" => ['Default', 'review:write']]
)]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['review:read', 'review:user:read', 'review:pokemon:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Assert\NotBlank(groups: ['review:write', 'user:write'])]
    #[Assert\NotNull(groups: ['review:write', 'user:write'])]
    #[Groups(['review:read', 'review:write', 'review:user:read'])]
    private ?User $reviewer = null;

    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Assert\NotBlank(groups: ['review:write'])]
    #[Assert\NotNull(groups: ['review:write'])]
    #[Groups(['review:read', 'review:write', 'review:pokemon:read'])]
    private ?Pokemon $subject = null;

    #[ORM\Column]
    private ?int $score = null;

    #[ORM\Column(length: 255)]
    private ?string $text_content = null;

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

    public function getTextContent(): ?string
    {
        return $this->text_content;
    }

    public function setTextContent(string $text_content): static
    {
        $this->text_content = $text_content;

        return $this;
    }
}
