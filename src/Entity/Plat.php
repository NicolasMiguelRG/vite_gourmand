<?php

namespace App\Entity;

use App\Repository\PlatRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlatRepository::class)]
class Plat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'plat_id')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column(length: 10)]
    private ?string $categorie = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cheminPhoto = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $texteAlternatifPhoto = null;

    #[ORM\Column(type: Types::TEXT, length: 65535,nullable: true)]
    private ?string $descriptionMateriel = null;

    /**
     * @var Collection<int, Allergene>
     */
    #[ORM\ManyToMany(targetEntity: Allergene::class)]
    #[ORM\JoinTable(name: 'contient')]
    #[ORM\JoinColumn(name: 'plat_id', referencedColumnName: 'plat_id')]
    #[ORM\InverseJoinColumn(name: 'allergene_id', referencedColumnName: 'allergene_id')]
    private Collection $allergenes;

    public function __construct()
    {
        $this->allergenes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(string $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getCheminPhoto(): ?string
    {
        return $this->cheminPhoto;
    }

    public function setCheminPhoto(?string $cheminPhoto): static
    {
        $this->cheminPhoto = $cheminPhoto;

        return $this;
    }

    public function getTexteAlternatifPhoto(): ?string
    {
        return $this->texteAlternatifPhoto;
    }

    public function setTexteAlternatifPhoto(?string $texteAlternatifPhoto): static
    {
        $this->texteAlternatifPhoto = $texteAlternatifPhoto;

        return $this;
    }

    public function getDescriptionMateriel(): ?string
    {
        return $this->descriptionMateriel;
    }

    public function setDescriptionMateriel(?string $descriptionMateriel): static
    {
        $this->descriptionMateriel = $descriptionMateriel;

        return $this;
    }

    /**
     * @return Collection<int, Allergene>
     */
    public function getAllergenes(): Collection
    {
        return $this->allergenes;
    }

    public function addAllergene(Allergene $allergene): static
    {
        if (!$this->allergenes->contains($allergene)) {
            $this->allergenes->add($allergene);
        }

        return $this;
    }

    public function removeAllergene(Allergene $allergene): static
    {
        $this->allergenes->removeElement($allergene);

        return $this;
    }
}
