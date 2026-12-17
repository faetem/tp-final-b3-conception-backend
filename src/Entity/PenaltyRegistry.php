<?php

namespace App\Entity;

use App\Repository\PenaltyRegistryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: PenaltyRegistryRepository::class)]
class PenaltyRegistry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'nom de la course obligatoire')]
    #[Assert\Length(max: 150, maxMessage: 'Le nom de la course ne peut pas dépasser {{ limit }} caracteres.')]
    private ?string $raceName = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'description obligatoire')]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: 'date obligatoire')]
    private ?\DateTime $date = null;

    // pénalité en points : impossible de dépasser 12 points
    #[ORM\Column(nullable: true)]
    #[Assert\Range(
        min: 1,
        max: 12,
        notInRangeMessage: 'La pénalité doit être entre {{ min }} et {{ max }} points.',
    )]
    private ?int $penaltyPoints = null;

    // amende en euros
    #[ORM\Column(nullable: true)]
    #[Assert\Positive(message: 'L\'amende doit être positive.')]
    private ?float $fineAmount = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Pilot $pilot = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Team $team = null;

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        // un pilote OU une écurie
        if (($this->pilot === null) === ($this->team === null)) {
            $context->buildViolation('Une infraction concerne un pilote OU une écurie.')
                ->addViolation();
        }

        // une amende et/ou une pénalité
        if ($this->penaltyPoints === null && $this->fineAmount === null) {
            $context->buildViolation('Il faut une pénalité (penaltyPoints) et/ou une amende (fineAmount).')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRaceName(): ?string
    {
        return $this->raceName;
    }

    public function setRaceName(?string $raceName): static
    {
        $this->raceName = $raceName;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDate(): ?\DateTime
    {
        return $this->date;
    }

    public function setDate(\DateTime $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function getPenaltyPoints(): ?int
    {
        return $this->penaltyPoints;
    }

    public function setPenaltyPoints(?int $penaltyPoints): static
    {
        $this->penaltyPoints = $penaltyPoints;

        return $this;
    }

    public function getFineAmount(): ?float
    {
        return $this->fineAmount;
    }

    public function setFineAmount(?float $fineAmount): static
    {
        $this->fineAmount = $fineAmount;

        return $this;
    }

    public function getPilot(): ?Pilot
    {
        return $this->pilot;
    }

    public function setPilot(?Pilot $pilot): static
    {
        $this->pilot = $pilot;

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
