<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Listmonk-Anmeldeformular einer Firma, das per Embed-Skript auf fremden Seiten eingebunden wird.
 */
#[ORM\Entity]
#[ORM\Table(name: 'listmonk_form')]
#[ORM\HasLifecycleCallbacks]
class ListmonkForm
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $name = '';

    #[ORM\Column(name: 'embed_key', length: 120, unique: true)]
    private string $embedKey = '';

    #[ORM\ManyToOne(targetEntity: Firma::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Firma $firma = null;

    /** @var list<int> */
    #[ORM\Column(name: 'list_ids', type: Types::JSON)]
    private array $listIds = [];

    #[ORM\Column]
    private bool $preconfirm = false;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(type: Types::TEXT)]
    private string $html = '';

    #[ORM\Column(name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getEmbedKey(): string { return $this->embedKey; }
    public function setEmbedKey(string $embedKey): static { $this->embedKey = $embedKey; return $this; }

    public function getFirma(): ?Firma { return $this->firma; }
    public function setFirma(?Firma $firma): static { $this->firma = $firma; return $this; }

    /** @return list<int> */
    public function getListIds(): array { return $this->listIds; }

    /** @param list<int> $listIds */
    public function setListIds(array $listIds): static { $this->listIds = array_values($listIds); return $this; }

    public function isPreconfirm(): bool { return $this->preconfirm; }
    public function setPreconfirm(bool $preconfirm): static { $this->preconfirm = $preconfirm; return $this; }

    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }

    public function getHtml(): string { return $this->html; }
    public function setHtml(string $html): static { $this->html = $html; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}
