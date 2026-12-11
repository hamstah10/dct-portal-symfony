<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\HardwareManufacturerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Hersteller von Hardware-Teilen (z. B. Akrapovič, Wagner Tuning, Bosch); unabhängig von Tool- und ECU-Herstellern. */
#[ORM\Entity(repositoryClass: HardwareManufacturerRepository::class)]
#[ORM\Table(name: 'tfd_hardware_manufacturer')]
class HardwareManufacturer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $slug = null;

    #[ORM\Column(length: 2048, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $land = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $beschreibung = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logo = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $sorting = 0;

    /**
     * @var Collection<int, HardwarePart>
     */
    #[ORM\OneToMany(mappedBy: 'manufacturer', targetEntity: HardwarePart::class)]
    private Collection $parts;

    private mixed $uploadedLogo = null;

    public function __construct()
    {
        $this->parts = new ArrayCollection();
    }

    public function __toString(): string
    {
        return '' !== $this->name ? $this->name : ('Hardware-Hersteller #'.($this->id ?? 0));
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): static
    {
        $this->website = $website;

        return $this;
    }

    public function getLand(): ?string
    {
        return $this->land;
    }

    public function setLand(?string $land): static
    {
        $this->land = $land;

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

    public function getLogo(): ?string
    {
        return $this->logo;
    }

    public function setLogo(?string $logo): static
    {
        $this->logo = $logo;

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
     * @return Collection<int, HardwarePart>
     */
    public function getParts(): Collection
    {
        return $this->parts;
    }

    public function getUploadedLogo(): mixed
    {
        return $this->uploadedLogo;
    }

    public function setUploadedLogo(mixed $uploadedLogo): static
    {
        $this->uploadedLogo = $uploadedLogo;

        return $this;
    }
}
