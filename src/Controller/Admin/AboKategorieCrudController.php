<?php

namespace App\Controller\Admin;

use App\Entity\AboKategorie;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

#[AdminCrud(routePath: '/abo-kategorien', routeName: 'admin_abo_kategorie')]
final class AboKategorieCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AboKategorie::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Abo-Kategorie')
            ->setEntityLabelInPlural('Abo-Kategorien')
            ->setDefaultSort(['sortierung' => 'ASC', 'name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('name', 'Name'),
            IntegerField::new('sortierung', 'Sortierung')->setHelp('Kleinere Zahl = weiter vorne im Buchungsportal.'),
        ];
    }
}
