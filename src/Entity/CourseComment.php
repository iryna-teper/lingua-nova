<?php

namespace App\Entity;

use App\Repository\CourseCommentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CourseCommentRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_COMMENT_USER_COURSE', columns: ['user_id', 'course_id'])]
#[UniqueEntity(fields: ['user', 'course'], message: 'Vous avez déjà publié un avis pour cette formation.')]
class CourseComment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Veuillez rédiger votre commentaire.')]
    #[Assert\Length(
        min: 10,
        max: 1500,
        minMessage: 'Votre avis doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Votre avis ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $content = null;

    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\NotBlank(message: 'Veuillez sélectionner une note.')]
    #[Assert\Range(
        min: 1,
        max: 5,
        notInRangeMessage: 'La note doit être comprise entre {{ min }} et {{ max }}.'
    )]
    private ?int $rating = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?bool $isDisabled = false;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $moderationMessage = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $adminReply = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $adminRepliedAt = null;

    #[ORM\ManyToOne(inversedBy: 'courseComments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Course $course = null;

    #[ORM\ManyToOne(inversedBy: 'courseComments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    public function __construct()
    {
        $this->isDisabled = false;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(int $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function isDisabled(): ?bool
    {
        return $this->isDisabled;
    }

    public function setIsDisabled(bool $isDisabled): static
    {
        $this->isDisabled = $isDisabled;

        return $this;
    }

    public function getModerationMessage(): ?string
    {
        return $this->moderationMessage;
    }

    public function setModerationMessage(?string $moderationMessage): static
    {
        $this->moderationMessage = $moderationMessage;

        return $this;
    }

    public function getCourse(): ?Course
    {
        return $this->course;
    }

    public function setCourse(?Course $course): static
    {
        $this->course = $course;

        return $this;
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

    public function getAdminReply(): ?string
    {
        return $this->adminReply;
    }

    public function setAdminReply(?string $adminReply): static
    {
        $this->adminReply = $adminReply;

        return $this;
    }

    public function getAdminRepliedAt(): ?\DateTimeImmutable
    {
        return $this->adminRepliedAt;
    }

    public function setAdminRepliedAt(?\DateTimeImmutable $adminRepliedAt): static
    {
        $this->adminRepliedAt = $adminRepliedAt;

        return $this;
    }
}