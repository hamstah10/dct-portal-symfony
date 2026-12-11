<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ToolRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Konkretes Tool eines Tool-Herstellers (z. B. Alientech: KTag, Kess2, Kess3) mit den Methoden, die es unterstützt.
 * Ebene Tool-Hersteller → Tool → Methode; die bisherige Ausgabe (EcuToolEntry, Payload) nutzt diese Ebene noch nicht.
 */
#[ORM\Entity(repositoryClass: ToolRepository::class)]
#[ORM\Table(name: 'tfd_tool')]
class Tool
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ToolManufacturer::class, inversedBy: 'tools')]
    #[ORM\JoinColumn(name: 'tool_manufacturer_id', referencedColumnName: 'uid', nullable: false, onDelete: 'CASCADE')]
    private ?ToolManufacturer $toolManufacturer = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $beschreibung = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $sorting = 0;

    /**
     * @var Collection<int, ToolMethode>
     */
    #[ORM\ManyToMany(targetEntity: ToolMethode::class, inversedBy: 'tools')]
    #[ORM\JoinTable(name: 'tfd_tool_methode_mm')]
    #[ORM\JoinColumn(name: 'tool_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'methode_id', referencedColumnName: 'uid', onDelete: 'CASCADE')]
    private Collection $methodes;

    private mixed $uploadedImage = null;

    public function __construct()
    {
        $this->methodes = new ArrayCollection();
    }

    public function __toString(): string
    {
        $label = '' !== $this->name ? $this->name : ('Tool #'.($this->id ?? 0));

        return null !== $this->toolManufacturer ? $this->toolManufacturer->getName().' '.$label : $label;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getToolManufacturer(): ?ToolManufacturer
    {
        return $this->toolManufacturer;
    }

    public function setToolManufacturer(?ToolManufacturer $toolManufacturer): static
    {
        $this->toolManufacturer = $toolManufacturer;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getBeschreibung(): ?string
    {
        return $this->beschreibung;
    }

    public function setBeschreibung(?string $beschreibung): static
    {
        $this->beschreibung = $beschreibung;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    public function getSorting(): int
    {
        return $this->sorting;
    }

    public function setSorting(int $sorting): static
    {
        $this->sorting = $sorting;

        return $this;
    }

    /**
     * @return Collection<int, ToolMethode>
     */
    public function getMethodes(): Collection
    {
        return $this->methodes;
    }

    public function addMethode(ToolMethode $methode): static
    {
        if (!$this->methodes->contains($methode)) {
            $this->methodes->add($methode);
        }

        return $this;
    }

    public function removeMethode(ToolMethode $methode): static
    {
        $this->methodes->removeElement($methode);

        return $this;
    }

    public function getUploadedImage(): mixed
    {
        return $this->uploadedImage;
    }

    public function setUploadedImage(mixed $uploadedImage): static
    {
        $this->uploadedImage = $uploadedImage;

        return $this;
    }
}
