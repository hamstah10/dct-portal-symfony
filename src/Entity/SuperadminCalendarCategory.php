<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Selbst angelegte Kalender-Kategorie im Superadmin (z. B. Support, Operations, Marketing, Urlaub). */
#[ORM\Entity]
#[ORM\Table(name: 'superadmin_calendar_category')]
#[ORM\UniqueConstraint(name: 'UNIQ_SUPERADMIN_CALENDAR_CATEGORY_KEY', columns: ['category_key'])]
class SuperadminCalendarCategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Technischer Schlüssel, steht in superadmin_calendar_event.calendar_id. Nicht änderbar. */
    #[ORM\Column(name: 'category_key', length: 20)]
    private string $key = '';

    #[ORM\Column(length: 80)]
    private string $label = '';

    #[ORM\Column(length: 20)]
    private string $color = '#DB2424';

    #[ORM\Column(name: 'sort_order', type: Types::INTEGER)]
    private int $sortOrder = 0;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getKey(): string { return $this->key; }

    public function setKey(string $key): static { $this->key = $key; return $this; }

    public function getLabel(): string { return $this->label; }

    public function setLabel(string $label): static { $this->label = $label; return $this; }

    public function getColor(): string { return $this->color; }

    public function setColor(string $color): static { $this->color = $color; return $this; }

    public function getSortOrder(): int { return $this->sortOrder; }

    public function setSortOrder(int $sortOrder): static { $this->sortOrder = $sortOrder; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
