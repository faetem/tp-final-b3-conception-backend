<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
class Team
{
    public const MAX_PILOTS = 3;
    public const MAX_TITULAIRES = 2;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'team name can\'t be blank')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom de l\'ecurie doit faire au moins {{ limit }} caracteres.',
        maxMessage: 'Le nom de l\'ecurie ne peut pas dépasser {{ limit }} caracteres.',
    )]
    private ?string $name = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'L\'ecurie doit avoir un moteur')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'La marque du moteur doit faire au moins {{ limit }} caracteres.',
        maxMessage: 'La marque du moteur ne peut pas dépasser {{ limit }} caracteres.',
    )]
    private ?string $engine = null;

    /** @var Collection<int, Pilot> */
    #[ORM\OneToMany(targetEntity: Pilot::class, mappedBy: 'team')]
    private Collection $pilots;

    public function __construct()
    {
        $this->pilots = new ArrayCollection();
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

    public function getEngine(): ?string
    {
        return $this->engine;
    }

    public function setEngine(string $engine): static
    {
        $this->engine = $engine;

        return $this;
    }

    /** @return Collection<int, Pilot> */
    public function getPilots(): Collection
    {
        return $this->pilots;
    }
}
