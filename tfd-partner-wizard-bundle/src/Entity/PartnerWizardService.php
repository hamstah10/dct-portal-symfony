<?php

namespace Tfd\PartnerWizardBundle\Entity;

use App\Entity\MediaAsset;
use Doctrine\ORM\Mapping as ORM;
use Tfd\PartnerWizardBundle\Util\PartnerWizardRichText;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Leistung (Stage 1, DSG, AdBlue OFF, ...), einmal gepflegt für alle Clients.
 * Clients wählen ihre aktiven Leistungen aus, Tools und Kombinationen verknüpfen sie.
 * Nach außen (API, Leads, Empfehlung) wird der serviceKey verwendet.
 */
#[ORM\Entity]
#[ORM\Table(name: 'tfd_partner_wizard_service')]
#[ORM\UniqueConstraint(name: 'uniq_tfd_pw_service_key', columns: ['service_key'])]
#[UniqueEntity(fields: ['serviceKey'], message: 'Dieser Schlüssel ist bereits vergeben.')]
class PartnerWizardService
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^[A-Za-z][A-Za-z0-9_-]*$/', message: 'Nur Buchstaben, Ziffern, "-" und "_", beginnend mit einem Buchstaben.')]
    private string $serviceKey = '';

    #[ORM\Column(length: 140)]
    #[Assert\NotBlank]
    private string $title = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $text = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $icon = null;

    #[ORM\ManyToOne(targetEntity: MediaAsset::class)]
    #[ORM\JoinColumn(name: 'media_asset_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?MediaAsset $mediaAsset = null;

    /** Nur für den Datei-Upload im Admin, nicht gemappt. */
    private mixed $uploadedIcon = null;

    /**
     * Weitere Leistungs-Schlüssel, die diese Leistung mit abdeckt (z. B. "Leistungsoptimierung"
     * umfasst stage2 + eco). Bei der Empfehlung wird die Auswahl um diese Schlüssel erweitert.
     *
     * @var string[]
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $includedServiceKeys = null;

    #[ORM\Column]
    private int $priority = 100;

    #[ORM\Column(type: 'boolean')]
    private bool $active = true;

    public function __toString(): string
    {
        return $this->title !== '' ? $this->title : $this->serviceKey;
    }

    public function getId(): ?int { return $this->id; }
    public function getServiceKey(): string { return $this->serviceKey; }
    public function setServiceKey(string $serviceKey): static { $this->serviceKey = trim($serviceKey); return $this; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }
    public function getText(): ?string { return $this->text; }
    public function setText(?string $text): static { $this->text = PartnerWizardRichText::sanitize($text); return $this; }
    public function getIcon(): ?string { return $this->icon; }
    public function setIcon(?string $icon): static { $this->icon = $icon; return $this; }
    public function getMediaAsset(): ?MediaAsset { return $this->mediaAsset; }
    public function setMediaAsset(?MediaAsset $mediaAsset): static { $this->mediaAsset = $mediaAsset; return $this; }
    public function getUploadedIcon(): mixed { return $this->uploadedIcon; }
    public function setUploadedIcon(mixed $uploadedIcon): static { $this->uploadedIcon = $uploadedIcon; return $this; }
    /** @return string[] */
    public function getIncludedServiceKeys(): array { return array_values(array_filter(array_map('strval', $this->includedServiceKeys ?? []), static fn (string $key): bool => trim($key) !== '')); }
    /** @param string[]|null $keys */
    public function setIncludedServiceKeys(?array $keys): static
    {
        $keys = array_values(array_unique(array_filter(array_map(static fn ($key): string => trim((string) $key), $keys ?? []), static fn (string $key): bool => $key !== '' && $key !== $this->serviceKey)));
        $this->includedServiceKeys = $keys === [] ? null : $keys;
        return $this;
    }
    public function getPriority(): int { return $this->priority; }
    public function setPriority(int $priority): static { $this->priority = $priority; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }
}
