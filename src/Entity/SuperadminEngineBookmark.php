<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'superadmin_engine_bookmark')]
#[ORM\Index(name: 'IDX_SUPERADMIN_ENGINE_BOOKMARK_ENGINE_USER', columns: ['vehicle_engine_id', 'user_id'])]
#[ORM\Index(name: 'IDX_SUPERADMIN_ENGINE_BOOKMARK_USER', columns: ['user_id'])]
class SuperadminEngineBookmark
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: VehicleEngine::class)]
    #[ORM\JoinColumn(name: 'vehicle_engine_id', referencedColumnName: 'uid', nullable: false, onDelete: 'CASCADE')]
    private VehicleEngine $engine;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 100)]
    private string $category;

    #[ORM\Column(type: Types::TEXT)]
    private string $content;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(VehicleEngine $engine, User $user, string $category, string $content)
    {
        $this->engine = $engine;
        $this->user = $user;
        $this->category = $category;
        $this->content = $content;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEngine(): VehicleEngine
    {
        return $this->engine;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
