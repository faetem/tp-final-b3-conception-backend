<?php

namespace App\Entity;

use App\Repository\PilotRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PilotRepository::class)]
class Pilot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'prenom obligatoire')]
    #[Assert\Length(
        min: 3,
        max: 50,
        minMessage: 'Le prenom doit faire au moins {{ limit }} caracteres',
        maxMessage: 'Le prenom ne peut pas dépasser {{ limit }} caracteres',
    )]
    private ?string $firstName = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'nom obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 150,
        minMessage: 'Le nom doit faire au moins {{ limit }} caracteres.',
        maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caracteres.',
    )]
    private ?string $lastName = null;

    #[ORM\Column]
    #[Assert\Range(
        min: 0,
        max: 12,
        notInRangeMessage: 'Les points de licence doivent etre entre {{ min }} et {{ max }}.',
    )]
    private ?int $licensePoints = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: 'date de début obligatoire')]
    private ?\DateTime $startDate = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(
        choices: ['titulaire', 'reserviste'],
        message: 'Le type doit être "titulaire" ou "reserviste".',
    )]
    private ?string $status = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'A pilot must have a team')]
    private ?Team $team = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getLicensePoints(): ?int
    {
        return $this->licensePoints;
    }

    public function setLicensePoints(int $licensePoints): static
    {
        $this->licensePoints = $licensePoints;

        return $this;
    }

    public function getStartDate(): ?\DateTime
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTime $startDate): static
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }
}
