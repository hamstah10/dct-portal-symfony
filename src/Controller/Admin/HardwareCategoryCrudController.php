<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\HardwareCategory;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** Kategorien für Hardware-Teile (Downpipe, Ladeluftkühler, Turbolader …). */
#[AdminCrud(routePath: '/fahrzeugdatenbank/hardware-kategorie', routeName: 'admin_hardware_category')]
final class HardwareCategoryCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return HardwareCategory::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Hardware-Kategorie')
            ->setEntityLabelInPlural('Hardware-Kategorien')
            ->setSearchFields(['name', 'slug'])
            ->setDefaultSort(['sorting' => 'ASC', 'name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('name', 'Name'),
            TextField::new('slug', 'Slug')->setHelp('Wird von der Vorschlags-Erkennung genutzt; Standard-Slugs nicht ändern.'),
            TextField::new('icon', 'Icon')->hideOnIndex()->setHelp('Optional, z. B. mdi:car-exhaust'),
            AssociationField::new('parts', 'Teile')->onlyOnIndex(),
            BooleanField::new('active', 'Aktiv'),
            IntegerField::new('sorting', 'Sortierung'),
        ];
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        try {
            parent::deleteEntity($entityManager, $entityInstance);
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('danger', 'Die Kategorie wird noch von Hardware-Teilen verwendet und kann nicht gelöscht werden. Bitte zuerst die Teile umziehen oder die Kategorie deaktivieren.');
        }
    }
}
