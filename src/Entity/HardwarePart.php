<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\HardwarePartRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Katalogteil (z. B. „Downpipe 200 Zeller“ von Wagner); wird Stages über VehicleStageHardware zugeordnet. */
#[ORM\Entity(repositoryClass: HardwarePartRepository::class)]
#[ORM\Table(name: 'tfd_hardware_part')]
#[ORM\Index(name: 'IDX_TFD_HARDWARE_PART_NUMBER', columns: ['part_number'])]
class HardwarePart
{
    public const LEGAL_UNKNOWN = 'unknown';
    public const LEGAL_ABE = 'abe';
    public const LEGAL_EG_BE = 'eg_be';
    public const LEGAL_TUEV = 'tuev';
    public const LEGAL_NONE = 'none';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: HardwareCategory::class, inversedBy: 'parts')]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private ?HardwareCategory $category = null;

    #[ORM\ManyToOne(targetEntity: HardwareManufacturer::class, inversedBy: 'parts')]
    #[ORM\JoinColumn(name: 'manufacturer_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?HardwareManufacturer $manufacturer = null;

    #[ORM\ManyToOne(targetEntity: ShopProduct::class)]
    #[ORM\JoinColumn(name: 'shop_product_id', referencedColumnName: 'uid', nullable: true, onDelete: 'SET NULL')]
    private ?ShopProduct $shopProduct = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(name: 'part_number', length: 100, nullable: true)]
    private ?string $partNumber = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $ean = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $beschreibung = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(name: 'purchase_price', type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $purchasePrice = null;

    #[ORM\Column(name: 'sale_price', type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $salePrice = null;

    #[ORM\Column(name: 'tax_rate', type: Types::DECIMAL, precision: 5, scale: 2, options: ['default' => '19.00'])]
    private string $taxRate = '19.00';

    #[ORM\Column(length: 3, options: ['default' => 'EUR'])]
    private string $currency = 'EUR';

    #[ORM\Column(name: 'price_updated_at', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $priceUpdatedAt = null;

    #[ORM\Column(name: 'source_url', length: 2048, nullable: true)]
    private ?string $sourceUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $supplier = null;

    #[ORM\Column(name: 'legal_status', length: 20, options: ['default' => self::LEGAL_UNKNOWN])]
    private string $legalStatus = self::LEGAL_UNKNOWN;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    private mixed $uploadedImage = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        $label = '' !== $this->name ? $this->name : ('Hardware #'.($this->id ?? 0));

        return null !== $this->manufacturer ? $this->manufacturer->getName().' '.$label : $label;
    }

    /**
     * @return array<string, string>
     */
    public static function getLegalStatusChoices(): array
    {
        return [
            'Unbekannt' => self::LEGAL_UNKNOWN,
            'ABE' => self::LEGAL_ABE,
            'EG-Betriebserlaubnis' => self::LEGAL_EG_BE,
            'TÜV-Gutachten / Teilegutachten' => self::LEGAL_TUEV,
            'Keine Eintragung' => self::LEGAL_NONE,
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategory(): ?HardwareCategory
    {
        return $this->category;
    }

    public function setCategory(?HardwareCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getManufacturer(): ?HardwareManufacturer
    {
        return $this->manufacturer;
    }

    public function setManufacturer(?HardwareManufacturer $manufacturer): static
    {
        $this->manufacturer = $manufacturer;

        return $this;
    }

    public function getShopProduct(): ?ShopProduct
    {
        return $this->shopProduct;
    }

    public function setShopProduct(?ShopProduct $shopProduct): static
    {
        $this->shopProduct = $shopProduct;

        return $this;
    }

    /** Aktueller Shop-Nettopreis des verknüpften Produkts (Sonderpreis vor Normalpreis); null ohne Verknüpfung oder ohne Preis. */
    public function getShopProductNetPrice(): ?string
    {
        if (null === $this->shopProduct) {
            return null;
        }

        $price = (float) $this->shopProduct->getSpecialPrice() > 0 ? $this->shopProduct->getSpecialPrice() : $this->shopProduct->getPrice();

        return (float) $price > 0 ? number_format((float) $price, 2, '.', '') : null;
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

    public function getPartNumber(): ?string
    {
        return $this->partNumber;
    }

    public function setPartNumber(?string $partNumber): static
    {
        $this->partNumber = $partNumber;

        return $this;
    }

    public function getEan(): ?string
    {
        return $this->ean;
    }

    public function setEan(?string $ean): static
    {
        $this->ean = $ean;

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

    public function getPurchasePrice(): ?string
    {
        return $this->purchasePrice;
    }

    public function setPurchasePrice(?string $purchasePrice): static
    {
        $this->purchasePrice = $purchasePrice;

        return $this;
    }

    public function getSalePrice(): ?string
    {
        return $this->salePrice;
    }

    public function setSalePrice(?string $salePrice): static
    {
        $this->salePrice = $salePrice;

        return $this;
    }

    public function getTaxRate(): string
    {
        return $this->taxRate;
    }

    public function setTaxRate(string $taxRate): static
    {
        $this->taxRate = $taxRate;

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = strtoupper($currency);

        return $this;
    }

    public function getPriceUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->priceUpdatedAt;
    }

    public function setPriceUpdatedAt(?\DateTimeImmutable $priceUpdatedAt): static
    {
        $this->priceUpdatedAt = $priceUpdatedAt;

        return $this;
    }

    public function getSourceUrl(): ?string
    {
        return $this->sourceUrl;
    }

    public function setSourceUrl(?string $sourceUrl): static
    {
        $this->sourceUrl = $sourceUrl;

        return $this;
    }

    public function getSupplier(): ?string
    {
        return $this->supplier;
    }

    public function setSupplier(?string $supplier): static
    {
        $this->supplier = $supplier;

        return $this;
    }

    public function getLegalStatus(): string
    {
        return $this->legalStatus;
    }

    public function setLegalStatus(string $legalStatus): static
    {
        $this->legalStatus = $legalStatus;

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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** Verkaufspreis brutto (netto × (1 + MwSt)); null ohne Verkaufspreis. */
    public function getSalePriceGross(): ?string
    {
        if (null === $this->salePrice) {
            return null;
        }

        return number_format((float) $this->salePrice * (1 + (float) $this->taxRate / 100), 2, '.', '');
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
