<?php

namespace App\Entity;

use App\Repository\PilotRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PilotRepository::class)]
class Pilot
{
    public const STATUS_TITULAIRE = 'titulaire';
    public const STATUS_RESERVISTE = 'reserviste';
    public const STATUS_SUSPENDU = 'suspendu';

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

    #[ORM\Column(options: ['default' => 12])]
    #[Assert\Range(
        min: 0,
        max: 12,
        notInRangeMessage: 'Les points de licence doivent etre entre {{ min }} et {{ max }}.',
    )]
    private ?int $licensePoints = 12;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: 'date de début obligatoire')]
    private ?\DateTime $startDate = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'statut obligatoire')]
    #[Assert\Choice(
        choices: [self::STATUS_TITULAIRE, self::STATUS_RESERVISTE, self::STATUS_SUSPENDU],
        message: 'Le statut doit être "titulaire", "reserviste" ou "suspendu".',
    )]
    private ?string $status = null;

    #[ORM\ManyToOne(inversedBy: 'pilots')]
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
