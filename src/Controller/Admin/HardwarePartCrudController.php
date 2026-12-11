<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\HardwarePart;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\UX\Dropzone\Form\DropzoneType;

/** Hardware-Katalog: Teile mit Hersteller, Teilenummer, Einkaufs-/Verkaufspreis, MwSt und Bezugsquelle. */
#[AdminCrud(routePath: '/fahrzeugdatenbank/hardware-teil', routeName: 'admin_hardware_part')]
final class HardwarePartCrudController extends AbstractCrudController
{
    use HandlesImageUploadsTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return HardwarePart::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Hardware-Teil')
            ->setEntityLabelInPlural('Hardware-Teile')
            ->setSearchFields(['name', 'partNumber', 'ean', 'supplier', 'manufacturer.name', 'category.name', 'shopProduct.title', 'shopProduct.sku'])
            ->setDefaultSort(['category' => 'ASC', 'name' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $takeShopPrice = Action::new('takeShopPrice', 'Preis aus Shop übernehmen')
            ->setIcon('mdi:cart-arrow-down')
            ->linkToCrudAction('takeShopPrice')
            ->renderAsForm()
            ->displayIf(static fn (HardwarePart $part): bool => null !== $part->getShopProductNetPrice());

        return $actions
            ->add(Crud::PAGE_INDEX, $takeShopPrice)
            ->add(Crud::PAGE_DETAIL, $takeShopPrice)
            ->add(Crud::PAGE_EDIT, $takeShopPrice);
    }

    /** Übernimmt Nettopreis (Sonderpreis vor Normalpreis) und MwSt des verknüpften Shop-Produkts als Verkaufspreis. */
    #[AdminRoute(path: '/{entityId}/take-shop-price', name: 'take_shop_price', options: ['methods' => ['POST']])]
    public function takeShopPrice(AdminContext $context): RedirectResponse
    {
        $part = $context->getEntity()->getInstance();
        $url = $this->adminUrlGenerator->unsetAll()->setController(self::class)->setAction(Action::INDEX)->generateUrl();
        if (!$part instanceof HardwarePart) {
            $this->addFlash('danger', 'Das Teil konnte nicht geladen werden.');

            return $this->redirect($url);
        }

        $price = $part->getShopProductNetPrice();
        if (null === $price) {
            $this->addFlash('warning', 'Das Teil hat kein Shop-Produkt mit Preis.');

            return $this->redirect($url);
        }

        $old = $part->getSalePrice();
        $part->setSalePrice($price)->setPriceUpdatedAt(new \DateTimeImmutable('today'));
        $rate = $part->getShopProduct()?->getTax();
        if (null !== $rate && !$rate->isDeleted() && !$rate->isHidden() && (float) $rate->getRate() > 0) {
            $part->setTaxRate(number_format((float) $rate->getRate(), 2, '.', ''));
        }
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Verkaufspreis von „%s“: %s → %s € netto (aus Shop-Produkt „%s“).', $part->getName(), $old ?? '–', $price, $part->getShopProduct()?->getTitle()));

        return $this->redirect($this->adminUrlGenerator->unsetAll()->setController(self::class)->setAction(Action::EDIT)->setEntityId($part->getId())->generateUrl());
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('category', 'Kategorie'))
            ->add(EntityFilter::new('manufacturer', 'Hersteller'))
            ->add(EntityFilter::new('shopProduct', 'Shop-Produkt'))
            ->add(ChoiceFilter::new('legalStatus', 'Eintragung')->setChoices(HardwarePart::getLegalStatusChoices()))
            ->add(BooleanFilter::new('active', 'Aktiv'));
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('image', 'Bild')
                ->hideOnForm()
                ->renderAsHtml()
                ->formatValue(fn (?string $value): string => $this->renderImagePreview($value)),
            AssociationField::new('category', 'Kategorie')->setRequired(true),
            AssociationField::new('manufacturer', 'Hersteller')->setRequired(false)->autocomplete(),
            TextField::new('name', 'Bezeichnung')->setHelp('z. B. Downpipe 200 Zeller mit Rennkat'),
            TextField::new('partNumber', 'Teilenummer')->setRequired(false),
            TextField::new('ean', 'EAN')->setRequired(false)->hideOnIndex(),
            MoneyField::new('purchasePrice', 'Einkaufspreis (netto)')
                ->setCurrency('EUR')->setStoredAsCents(false)->setRequired(false)->hideOnIndex(),
            MoneyField::new('salePrice', 'Verkaufspreis (netto)')
                ->setCurrency('EUR')->setStoredAsCents(false)->setRequired(false),
            NumberField::new('taxRate', 'MwSt (%)')->setNumDecimals(2)->hideOnIndex(),
            TextField::new('salePriceGross', 'Verkaufspreis (brutto)')
                ->onlyOnDetail(),
            DateField::new('priceUpdatedAt', 'Preisstand')->setRequired(false),
            AssociationField::new('shopProduct', 'Shop-Produkt')
                ->setRequired(false)
                ->autocomplete()
                ->setHelp('Optional: verknüpft das Teil mit einem Produkt im Shop. „Preis aus Shop übernehmen“ kopiert dessen Nettopreis und MwSt.'),
            TextField::new('shopProductNetPrice', 'Shop-Preis (netto)')->onlyOnDetail(),
            UrlField::new('sourceUrl', 'Bezugs-URL')->setRequired(false)->hideOnIndex(),
            TextField::new('supplier', 'Lieferant / Händler')->setRequired(false)->hideOnIndex(),
            ChoiceField::new('legalStatus', 'Eintragung')
                ->setChoices(HardwarePart::getLegalStatusChoices())
                ->renderAsBadges()
                ->hideOnIndex(),
            BooleanField::new('active', 'Aktiv'),
            TextareaField::new('beschreibung', 'Beschreibung')->hideOnIndex(),
            Field::new('uploadedImage', 'Bild hochladen')
                ->onlyOnForms()
                ->setFormType(DropzoneType::class)
                ->setFormTypeOptions([
                    'required' => false,
                    'attr' => ['accept' => 'image/*'],
                ]),
        ];
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->prepare($entityInstance);
        if ($entityInstance instanceof HardwarePart && null === $entityInstance->getPriceUpdatedAt()
            && (null !== $entityInstance->getSalePrice() || null !== $entityInstance->getPurchasePrice())) {
            $entityInstance->setPriceUpdatedAt(new \DateTimeImmutable('today'));
        }
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->prepare($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        try {
            parent::deleteEntity($entityManager, $entityInstance);
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('danger', 'Das Teil ist einer Stage zugeordnet und kann nicht gelöscht werden. Bitte zuerst die Zuordnung entfernen oder das Teil deaktivieren.');
        }
    }

    private function prepare(object $entity): void
    {
        if (!$entity instanceof HardwarePart) {
            return;
        }

        $path = $this->storeSingleUpload($entity->getUploadedImage(), 'uploads/hardware-part');
        if (null !== $path) {
            $entity->setImage($path);
        }
        $entity->setUploadedImage(null);
    }

    private function renderImagePreview(?string $value): string
    {
        $path = trim((string) ($value ?? ''));
        if ('' === $path) {
            return '<span class="text-muted">Kein Bild</span>';
        }

        $url = htmlspecialchars('/'.ltrim($path, '/'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return sprintf('<img src="%s" alt="" style="width:40px;height:40px;object-fit:contain;">', $url);
    }
}
