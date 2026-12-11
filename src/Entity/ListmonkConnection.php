<?php

namespace App\Entity;

use App\Repository\ListmonkConnectionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Listmonk-Zugang einer Firma. Kunden einer Firma werden in die Listmonk-Instanz/-Listen dieser Firma synchronisiert.
 * Mehrere Firmen können dieselbe Listmonk-Instanz mit unterschiedlichen Listen nutzen.
 */
#[ORM\Entity(repositoryClass: ListmonkConnectionRepository::class)]
#[ORM\Table(name: 'listmonk_connection')]
#[ORM\UniqueConstraint(name: 'uniq_listmonk_connection_firma', columns: ['firma_id'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['firma'], message: 'Für diese Firma gibt es bereits eine Listmonk-Verbindung.')]
class ListmonkConnection
{
    public const AUTH_TOKEN = 'token';
    public const AUTH_BASIC = 'basic';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Firma::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Firma $firma = null;

    /** Basis-URL der Listmonk-Installation ohne /api, z. B. https://newsletter.example.com */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Url(requireTld: true)]
    private string $apiBase = '';

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private string $apiUser = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $apiToken = null;

    /** Nur Formular: neues Token, leer = bisheriges behalten. Nicht gemappt. */
    private ?string $plainApiToken = null;

    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: [self::AUTH_TOKEN, self::AUTH_BASIC])]
    private string $authType = self::AUTH_TOKEN;

    /**
     * Vorausgewählte Listmonk-Listen-IDs beim Sync.
     *
     * @var int[]|null
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $defaultListIds = null;

    /** Abos ohne Double-Opt-In-Mail direkt bestätigen (Vorbelegung im Admin). */
    #[ORM\Column]
    private bool $preconfirm = true;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __toString(): string
    {
        return sprintf('%s – %s', $this->firma?->getName() ?? '?', $this->apiBase);
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt ??= new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getFirma(): ?Firma { return $this->firma; }
    public function setFirma(?Firma $firma): static { $this->firma = $firma; return $this; }

    public function getApiBase(): string { return $this->apiBase; }
    public function setApiBase(?string $apiBase): static
    {
        $value = rtrim(trim((string) $apiBase), '/');
        $this->apiBase = (string) preg_replace('#/api$#', '', $value);
        return $this;
    }

    public function getApiUser(): string { return $this->apiUser; }
    public function setApiUser(?string $apiUser): static { $this->apiUser = trim((string) $apiUser); return $this; }

    public function getApiToken(): ?string { return $this->apiToken; }
    public function setApiToken(?string $apiToken): static { $this->apiToken = null !== $apiToken && '' !== trim($apiToken) ? trim($apiToken) : null; return $this; }
    public function hasApiToken(): bool { return null !== $this->apiToken && '' !== $this->apiToken; }

    public function getPlainApiToken(): ?string { return $this->plainApiToken; }
    public function setPlainApiToken(?string $plainApiToken): static
    {
        $this->plainApiToken = $plainApiToken;
        if (null !== $plainApiToken && '' !== trim($plainApiToken)) {
            $this->setApiToken($plainApiToken);
            // Doctrine erkennt die Änderung über apiToken; updatedAt für die Anzeige setzen.
            $this->updatedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function getAuthType(): string { return $this->authType; }
    public function setAuthType(string $authType): static { $this->authType = self::AUTH_BASIC === $authType ? self::AUTH_BASIC : self::AUTH_TOKEN; return $this; }

    /** @return int[] */
    public function getDefaultListIds(): array
    {
        return array_values(array_filter(array_map('intval', $this->defaultListIds ?? []), static fn (int $id): bool => $id > 0));
    }

    /** @param array<int|string>|null $ids */
    public function setDefaultListIds(?array $ids): static
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids ?? []), static fn (int $id): bool => $id > 0)));
        $this->defaultListIds = [] === $ids ? null : $ids;
        return $this;
    }

    public function isPreconfirm(): bool { return $this->preconfirm; }
    public function setPreconfirm(bool $preconfirm): static { $this->preconfirm = $preconfirm; return $this; }

    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isConfigured(): bool
    {
        return '' !== $this->apiBase && '' !== $this->apiUser && $this->hasApiToken();
    }
}
