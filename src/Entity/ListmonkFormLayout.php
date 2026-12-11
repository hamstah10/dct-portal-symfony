<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Firmenspezifische HTML-Vorlage für die eigenständige Formularseite. Der Platzhalter {{form}} wird durch das Formular ersetzt.
 */
#[ORM\Entity]
#[ORM\Table(name: 'listmonk_form_layout')]
class ListmonkFormLayout
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Firma::class)]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private ?Firma $firma = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $html = '';

    #[ORM\Column(name: 'updated_at')]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getFirma(): ?Firma { return $this->firma; }
    public function setFirma(?Firma $firma): static { $this->firma = $firma; return $this; }

    public function getHtml(): string { return $this->html; }
    public function setHtml(string $html): static
    {
        $this->html = $html;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
}
