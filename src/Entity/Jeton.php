<?php

namespace App\Entity;

use App\Repository\JetonRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: JetonRepository::class)]
#[ORM\Index(name: 'utilisateur_id', columns: ['utilisateur_id'])]
class Jeton
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'jeton_id')]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $code = null;

    #[ORM\Column(length: 20)]
    private ?string $type = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateExpiration = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateUtilisation = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(referencedColumnName:'utilisateur_id', nullable: false)]
    private ?Utilisateur $utilisateur = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nouvelEmail = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getDateExpiration(): ?\DateTimeImmutable
    {
        return $this->dateExpiration;
    }

    public function setDateExpiration(\DateTimeImmutable $dateExpiration): static
    {
        $this->dateExpiration = $dateExpiration;

        return $this;
    }

    public function getDateUtilisation(): ?\DateTimeImmutable
    {
        return $this->dateUtilisation;
    }

    public function setDateUtilisation(?\DateTimeImmutable $dateUtilisation): static
    {
        $this->dateUtilisation = $dateUtilisation;

        return $this;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;

        return $this;
    }

    public function getNouvelEmail(): ?string
    {
        return $this->nouvelEmail;
    }

    public function setNouvelEmail(?string $nouvelEmail): static
    {
        $this->nouvelEmail = $nouvelEmail;

        return $this;
    }
}
