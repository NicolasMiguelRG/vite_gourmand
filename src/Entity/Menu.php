<?php

namespace App\Entity;

use App\Repository\MenuRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MenuRepository::class)]
#[ORM\Index(name: 'theme_id', columns: ['theme_id'])]
class Menu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'menu_id')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT, length: 65535)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, length: 65535)]
    private ?string $conditions = null;

    #[ORM\Column]
    private ?int $nombrePersonneMinimum = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixMinimum = null;

    #[ORM\Column]
    private ?int $stock = null;

    #[ORM\Column(length: 10, options: ['default' => 'brouillon'])]
    private ?string $statut = null;

    #[ORM\Column]
    private ?int $delaiMinimumJours = null;

    #[ORM\Column(type: Types::TEXT, length: 65535,nullable: true)]
    private ?string $descriptionMateriel = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(referencedColumnName: 'theme_id', nullable: false)]
    private ?Theme $theme = null;

    /**
     * @var Collection<int, Regime>
     */
    #[ORM\ManyToMany(targetEntity: Regime::class)]
    #[ORM\JoinTable(name: 'adapte')]
    #[ORM\JoinColumn(name:'menu_id', referencedColumnName: 'menu_id')]
    #[ORM\InverseJoinColumn(name: 'regime_id', referencedColumnName: 'regime_id')]
    private Collection $regimes;

    /**
     * @var Collection<int, Photo>
     */
    #[ORM\OneToMany(targetEntity: Photo::class, mappedBy: 'menu')]
    private Collection $photos;

    /**
     * @var Collection<int, Plat>
     */
    #[ORM\ManyToMany(targetEntity: Plat::class)]
    #[ORM\JoinTable(name: 'propose')]
    #[ORM\JoinColumn(name: 'menu_id', referencedColumnName: 'menu_id')]
    #[ORM\InverseJoinColumn(name: 'plat_id', referencedColumnName: 'plat_id')]
    private Collection $plats;

    public function __construct()
    {
        $this->regimes = new ArrayCollection();
        $this->photos = new ArrayCollection();
        $this->plats = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getConditions(): ?string
    {
        return $this->conditions;
    }

    public function setConditions(string $conditions): static
    {
        $this->conditions = $conditions;

        return $this;
    }

    public function getNombrePersonneMinimum(): ?int
    {
        return $this->nombrePersonneMinimum;
    }

    public function setNombrePersonneMinimum(int $nombrePersonneMinimum): static
    {
        $this->nombrePersonneMinimum = $nombrePersonneMinimum;

        return $this;
    }

    public function getPrixMinimum(): ?string
    {
        return $this->prixMinimum;
    }

    public function setPrixMinimum(string $prixMinimum): static
    {
        $this->prixMinimum = $prixMinimum;

        return $this;
    }

    public function getStock(): ?int
    {
        return $this->stock;
    }

    public function setStock(int $stock): static
    {
        $this->stock = $stock;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDelaiMinimumJours(): ?int
    {
        return $this->delaiMinimumJours;
    }

    public function setDelaiMinimumJours(int $delaiMinimumJours): static
    {
        $this->delaiMinimumJours = $delaiMinimumJours;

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

    public function getTheme(): ?Theme
    {
        return $this->theme;
    }

    public function setTheme(?Theme $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

    /**
     * @return Collection<int, Regime>
     */
    public function getRegimes(): Collection
    {
        return $this->regimes;
    }

    public function addRegime(Regime $regime): static
    {
        if (!$this->regimes->contains($regime)) {
            $this->regimes->add($regime);
        }

        return $this;
    }

    public function removeRegime(Regime $regime): static
    {
        $this->regimes->removeElement($regime);

        return $this;
    }

    /**
     * @return Collection<int, Photo>
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    public function addPhoto(Photo $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
            $photo->setMenu($this);
        }

        return $this;
    }

    public function removePhoto(Photo $photo): static
    {
        if ($this->photos->removeElement($photo)) {
            // set the owning side to null (unless already changed)
            if ($photo->getMenu() === $this) {
                $photo->setMenu(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Plat>
     */
    public function getPlats(): Collection
    {
        return $this->plats;
    }

    public function addPlat(Plat $plat): static
    {
        if (!$this->plats->contains($plat)) {
            $this->plats->add($plat);
        }

        return $this;
    }

    public function removePlat(Plat $plat): static
    {
        $this->plats->removeElement($plat);

        return $this;
    }

    /**
     * Indique si le menu ou l'un de ses plats comprend du matériel prêté (RG-31).
     * 
     * @return bool Vrai s'il y a au moins un matériel prêté
     */
    public function comprendMateriel(): bool
    {
        // Si le menu a du matériel prêté : pas besoin de regarder les plats
        if ($this->descriptionMateriel !== null) {
            return true;
        }

        //sinon, on regarde les plats un par un 
        foreach ($this->plats as $plat) {
            if ($plat->getDescriptionMateriel() !== null) {
                return true;
            }
        }

        // Rien trouvé, ni dans le menu, ni dans les plats 
        return false;
    }
}
