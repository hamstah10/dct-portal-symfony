<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\VehicleStageHardwareRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Hardware-Zeile einer Stage: entweder ein Katalogteil (HardwarePart) oder eine freie Eingabe.
 * Der Preis überschreibt bei Bedarf den Katalogpreis (netto).
 */
#[ORM\Entity(repositoryClass: VehicleStageHardwareRepository::class)]
#[ORM\Table(name: 'tfd_vehicle_stage_hardware')]
#[ORM\UniqueConstraint(name: 'UNIQ_TFD_STAGE_HARDWARE_PART', columns: ['stage_id', 'part_id'])]
class VehicleStageHardware
{
    public const NECESSITY_REQUIRED = 'required';
    public const NECESSITY_RECOMMENDED = 'recommended';
    public const NECESSITY_OPTIONAL = 'optional';

    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_MOTOR_ANALYSIS = 'motor_analysis';
    public const SOURCE_BOOKMARK = 'bookmark';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: VehicleStage::class, inversedBy: 'hardwareItems')]
    #[ORM\JoinColumn(name: 'stage_id', referencedColumnName: 'uid', nullable: false, onDelete: 'CASCADE')]
    private ?VehicleStage $stage = null;

    #[ORM\ManyToOne(targetEntity: HardwarePart::class)]
    #[ORM\JoinColumn(name: 'part_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    private ?HardwarePart $part = null;

    #[ORM\ManyToOne(targetEntity: HardwareCategory::class)]
    #[ORM\JoinColumn(name: 'custom_category_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?HardwareCategory $customCategory = null;

    #[ORM\Column(name: 'custom_name', length: 255, nullable: true)]
    private ?string $customName = null;

    #[ORM\Column(name: 'custom_manufacturer', length: 255, nullable: true)]
    private ?string $customManufacturer = null;

    #[ORM\Column(name: 'custom_part_number', length: 100, nullable: true)]
    private ?string $customPartNumber = null;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 1])]
    private int $quantity = 1;

    #[ORM\Column(name: 'price_override', type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $priceOverride = null;

    #[ORM\Column(name: 'hp_gain', type: Types::INTEGER, nullable: true)]
    private ?int $hpGain = null;

    #[ORM\Column(length: 20, options: ['default' => self::NECESSITY_RECOMMENDED])]
    private string $necessity = self::NECESSITY_RECOMMENDED;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $note = null;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $sorting = 0;

    #[ORM\Column(length: 20, options: ['default' => self::SOURCE_MANUAL])]
    private string $source = self::SOURCE_MANUAL;

    #[ORM\Column(name: 'source_ref', length: 255, nullable: true)]
    private ?string $sourceRef = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->getEffectiveName() ?: ('Stage-Hardware #'.($this->id ?? 0));
    }

    /**
     * @return array<string, string>
     */
    public static function getNecessityChoices(): array
    {
        return [
            'Pflicht' => self::NECESSITY_REQUIRED,
            'Empfohlen' => self::NECESSITY_RECOMMENDED,
            'Optional' => self::NECESSITY_OPTIONAL,
        ];
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if (null === $this->part && '' === trim((string) $this->customName)) {
            $context->buildViolation('Bitte ein Katalogteil wählen oder einen eigenen Namen eintragen.')
                ->atPath('customName')
                ->addViolation();
        }
        if ($this->quantity < 1) {
            $context->buildViolation('Die Menge muss mindestens 1 sein.')
                ->atPath('quantity')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStage(): ?VehicleStage
    {
        return $this->stage;
    }

    public function setStage(?VehicleStage $stage): static
    {
        $this->stage = $stage;

        return $this;
    }

    public function getPart(): ?HardwarePart
    {
        return $this->part;
    }

    public function setPart(?HardwarePart $part): static
    {
        $this->part = $part;

        return $this;
    }

    public function getCustomCategory(): ?HardwareCategory
    {
        return $this->customCategory;
    }

    public function setCustomCategory(?HardwareCategory $customCategory): static
    {
        $this->customCategory = $customCategory;

        return $this;
    }

    public function getCustomName(): ?string
    {
        return $this->customName;
    }

    public function setCustomName(?string $customName): static
    {
        $this->customName = $customName;

        return $this;
    }

    public function getCustomManufacturer(): ?string
    {
        return $this->customManufacturer;
    }

    public function setCustomManufacturer(?string $customManufacturer): static
    {
        $this->customManufacturer = $customManufacturer;

        return $this;
    }

    public function getCustomPartNumber(): ?string
    {
        return $this->customPartNumber;
    }

    public function setCustomPartNumber(?string $customPartNumber): static
    {
        $this->customPartNumber = $customPartNumber;

        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getPriceOverride(): ?string
    {
        return $this->priceOverride;
    }

    public function setPriceOverride(?string $priceOverride): static
    {
        $this->priceOverride = $priceOverride;

        return $this;
    }

    public function getHpGain(): ?int
    {
        return $this->hpGain;
    }

    public function setHpGain(?int $hpGain): static
    {
        $this->hpGain = $hpGain;

        return $this;
    }

    public function getNecessity(): string
    {
        return $this->necessity;
    }

    public function setNecessity(string $necessity): static
    {
        $this->necessity = $necessity;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;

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

    public function getSource(): string
    {
        return $this->source;
    }

    public function setSource(string $source): static
    {
        $this->source = $source;

        return $this;
    }

    public function getSourceRef(): ?string
    {
        return $this->sourceRef;
    }

    public function setSourceRef(?string $sourceRef): static
    {
        $this->sourceRef = $sourceRef;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getEffectiveName(): string
    {
        return null !== $this->part ? $this->part->getName() : trim((string) $this->customName);
    }

    public function getEffectiveManufacturerName(): ?string
    {
        $name = null !== $this->part ? $this->part->getManufacturer()?->getName() : $this->customManufacturer;
        $name = trim((string) $name);

        return '' !== $name ? $name : null;
    }

    public function getEffectivePartNumber(): ?string
    {
        $number = trim((string) (null !== $this->part ? $this->part->getPartNumber() : $this->customPartNumber));

        return '' !== $number ? $number : null;
    }

    public function getEffectiveCategory(): ?HardwareCategory
    {
        return $this->part?->getCategory() ?? $this->customCategory;
    }

    /** Verkaufspreis netto pro Stück: Überschreibung vor Katalogpreis. */
    public function getEffectiveUnitPrice(): ?string
    {
        return $this->priceOverride ?? $this->part?->getSalePrice();
    }

    /** Verkaufspreis netto × Menge; null ohne Preis. */
    public function getLineTotalNet(): ?string
    {
        $unit = $this->getEffectiveUnitPrice();

        return null === $unit ? null : number_format((float) $unit * max(1, $this->quantity), 2, '.', '');
    }

    /** Verkaufspreis brutto × Menge; MwSt stammt vom Katalogteil, bei freier Eingabe 19 %. */
    public function getLineTotalGross(): ?string
    {
        $net = $this->getLineTotalNet();
        if (null === $net) {
            return null;
        }
        $rate = null !== $this->part ? (float) $this->part->getTaxRate() : 19.0;

        return number_format((float) $net * (1 + $rate / 100), 2, '.', '');
    }
}
