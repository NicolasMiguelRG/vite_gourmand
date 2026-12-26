<?php

namespace App\Entity;

use App\Repository\HoraireRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HoraireRepository::class)]
#[ORM\UniqueConstraint(name: 'jour', columns: ['jour'])]
class Horaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'horaire_id')]
    private ?int $id = null;

    #[ORM\Column(length: 10)]
    private ?string $jour = null;

    #[ORM\Column(name: 'ouverture_1', type: Types::TIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $ouverture1 = null;

    #[ORM\Column(name: 'fermeture_1',type: Types::TIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $fermeture1 = null;

    #[ORM\Column(name: 'ouverture_2',type: Types::TIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $ouverture2 = null;

    #[ORM\Column(name: 'fermeture_2',type: Types::TIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $fermeture2 = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getJour(): ?string
    {
        return $this->jour;
    }

    public function setJour(string $jour): static
    {
        $this->jour = $jour;

        return $this;
    }

    public function getOuverture1(): ?\DateTimeImmutable
    {
        return $this->ouverture1;
    }

    public function setOuverture1(?\DateTimeImmutable $ouverture1): static
    {
        $this->ouverture1 = $ouverture1;

        return $this;
    }

    public function getFermeture1(): ?\DateTimeImmutable
    {
        return $this->fermeture1;
    }

    public function setFermeture1(?\DateTimeImmutable $fermeture1): static
    {
        $this->fermeture1 = $fermeture1;

        return $this;
    }

    public function getOuverture2(): ?\DateTimeImmutable
    {
        return $this->ouverture2;
    }

    public function setOuverture2(?\DateTimeImmutable $ouverture2): static
    {
        $this->ouverture2 = $ouverture2;

        return $this;
    }

    public function getFermeture2(): ?\DateTimeImmutable
    {
        return $this->fermeture2;
    }

    public function setFermeture2(?\DateTimeImmutable $fermeture2): static
    {
        $this->fermeture2 = $fermeture2;

        return $this;
    }
}
