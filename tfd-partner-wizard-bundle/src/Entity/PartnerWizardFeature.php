<?php

namespace Tfd\PartnerWizardBundle\Entity;

use App\Entity\MediaAsset;
use Doctrine\ORM\Mapping as ORM;

/**
 * Feature-Zeile eines Pakets ("Kostenlose Tool-Beratung", "Support per Ticket", ...).
 * Wird einmal gepflegt und in beliebig vielen Paketen ausgewählt.
 * Ohne Client gilt das Feature für alle Clients.
 */
#[ORM\Entity]
#[ORM\Table(name: 'tfd_partner_wizard_feature')]
#[ORM\UniqueConstraint(name: 'uniq_tfd_pw_feature_client_title', columns: ['client_id', 'title'])]
class PartnerWizardFeature
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PartnerWizardClient::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?PartnerWizardClient $client = null;

    #[ORM\Column(length: 255)]
    private string $title = '';

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $icon = null;

    #[ORM\ManyToOne(targetEntity: MediaAsset::class)]
    #[ORM\JoinColumn(name: 'media_asset_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?MediaAsset $mediaAsset = null;

    /** Nur für den Datei-Upload im Admin, nicht gemappt. */
    private mixed $uploadedIcon = null;

    #[ORM\Column]
    private int $priority = 100;

    #[ORM\Column(type: 'boolean')]
    private bool $active = true;

    public function __toString(): string
    {
        return $this->title;
    }

    public function getId(): ?int { return $this->id; }
    public function getClient(): ?PartnerWizardClient { return $this->client; }
    public function setClient(?PartnerWizardClient $client): static { $this->client = $client; return $this; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }
    public function getIcon(): ?string { return $this->icon; }
    public function setIcon(?string $icon): static { $this->icon = $icon; return $this; }
    public function getMediaAsset(): ?MediaAsset { return $this->mediaAsset; }
    public function setMediaAsset(?MediaAsset $mediaAsset): static { $this->mediaAsset = $mediaAsset; return $this; }
    public function getUploadedIcon(): mixed { return $this->uploadedIcon; }
    public function setUploadedIcon(mixed $uploadedIcon): static { $this->uploadedIcon = $uploadedIcon; return $this; }
    public function getPriority(): int { return $this->priority; }
    public function setPriority(int $priority): static { $this->priority = $priority; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }
}
