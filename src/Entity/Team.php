<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'team name can\'t be blank')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom de l\'ecurie doit faire au moins {{ limit }} caracteres.',
        maxMessage: 'Le nom de l\'ecurie ne peut pas dépasser {{ limit }} caracteres.',
    )]
    private ?string $name = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotNull(message: 'L\'ecurie doit avoir un moteur')]
    private ?string $engine = null;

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
}
