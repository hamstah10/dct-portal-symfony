<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\HardwareManufacturer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use Symfony\UX\Dropzone\Form\DropzoneType;

/** Hersteller von Hardware-Teilen (z. B. Akrapovič, Wagner Tuning). */
#[AdminCrud(routePath: '/fahrzeugdatenbank/hardware-hersteller', routeName: 'admin_hardware_manufacturer')]
final class HardwareManufacturerCrudController extends AbstractCrudController
{
    use HandlesImageUploadsTrait;

    public static function getEntityFqcn(): string
    {
        return HardwareManufacturer::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Hardware-Hersteller')
            ->setEntityLabelInPlural('Hardware-Hersteller')
            ->setSearchFields(['name', 'land'])
            ->setDefaultSort(['sorting' => 'ASC', 'name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('logo', 'Logo')
                ->hideOnForm()
                ->renderAsHtml()
                ->formatValue(fn (?string $value): string => $this->renderLogoPreview($value)),
            TextField::new('name', 'Name'),
            TextField::new('slug', 'Slug')->hideOnIndex(),
            UrlField::new('website', 'Website')->hideOnIndex(),
            TextField::new('land', 'Land')->hideOnIndex(),
            AssociationField::new('parts', 'Teile')->onlyOnIndex(),
            BooleanField::new('active', 'Aktiv'),
            IntegerField::new('sorting', 'Sortierung')->hideOnIndex(),
            TextareaField::new('beschreibung', 'Beschreibung')->hideOnIndex(),
            Field::new('uploadedLogo', 'Logo hochladen')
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
        $this->applyUpload($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->applyUpload($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function applyUpload(object $entity): void
    {
        if (!$entity instanceof HardwareManufacturer) {
            return;
        }

        $path = $this->storeSingleUpload($entity->getUploadedLogo(), 'uploads/hardware-manufacturer');
        if (null !== $path) {
            $entity->setLogo($path);
        }
        $entity->setUploadedLogo(null);
    }

    private function renderLogoPreview(?string $value): string
    {
        $path = trim((string) ($value ?? ''));
        if ('' === $path) {
            return '<span class="text-muted">Kein Logo</span>';
        }

        $url = htmlspecialchars('/'.ltrim($path, '/'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return sprintf('<img src="%s" alt="" style="width:40px;height:40px;object-fit:contain;">', $url);
    }
}
