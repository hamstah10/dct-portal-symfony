<?php

namespace Tfd\PartnerWizardBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardFeature;

final class PartnerWizardFeatureCrudController extends AbstractCrudController
{
    use HandlesMediaIconFieldsTrait;

    public static function getEntityFqcn(): string
    {
        return PartnerWizardFeature::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Paket-Feature')
            ->setEntityLabelInPlural('Paket-Features')
            ->setDefaultSort(['client' => 'ASC', 'priority' => 'ASC', 'title' => 'ASC'])
            ->setSearchFields(['title']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('client')->add('active');
    }

    public function configureFields(string $pageName): iterable
    {
        $iconFields = iterator_to_array($this->mediaIconFields(), false);

        yield $iconFields[0]; // Icon in der Liste
        yield AssociationField::new('client', 'Client')
            ->setRequired(false)
            ->setHelp('Leer lassen, wenn das Feature für alle Clients verfügbar sein soll.');
        yield TextField::new('title', 'Feature');
        yield from array_slice($iconFields, 1);
        yield IntegerField::new('priority', 'Reihenfolge')
            ->setHelp('Bestimmt die Reihenfolge der Features innerhalb eines Pakets (klein = oben).');
        yield BooleanField::new('active', 'Aktiv');
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof PartnerWizardFeature) {
            $this->handleMediaIconUpload($entityInstance, $entityManager, 'uploads/media/partner-wizard-features', 'Feature-Icon');
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof PartnerWizardFeature) {
            $this->handleMediaIconUpload($entityInstance, $entityManager, 'uploads/media/partner-wizard-features', 'Feature-Icon');
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
}
