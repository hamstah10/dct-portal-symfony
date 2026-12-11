<?php

namespace Tfd\PartnerWizardBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Tfd\PartnerWizardBundle\Util\PartnerWizardRichText;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardService;

final class PartnerWizardServiceCrudController extends AbstractCrudController
{
    use HandlesMediaIconFieldsTrait;

    public static function getEntityFqcn(): string
    {
        return PartnerWizardService::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Leistung')
            ->setEntityLabelInPlural('Leistungen')
            ->setDefaultSort(['priority' => 'ASC', 'title' => 'ASC'])
            ->setSearchFields(['serviceKey', 'title', 'text'])
            ->setHelp('index', 'Leistungen werden hier einmal gepflegt. Welche ein Client anbietet, wird unter „Einstellungen → Aktive Leistungen“ gewählt; Tools und Kombinationen verknüpfen sie.');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('active');
    }

    public function configureFields(string $pageName): iterable
    {
        $iconFields = iterator_to_array($this->mediaIconFields(), false);

        yield $iconFields[0]; // Icon in der Liste
        yield TextField::new('title', 'Titel');
        yield TextField::new('serviceKey', 'Schlüssel')
            ->setHelp('Interner Wert, z. B. "stage1". Wird in API, Leads und Empfehlung verwendet – nach dem Anlegen möglichst nicht mehr ändern.');
        yield TextareaField::new('text', 'Beschreibung')
            ->hideOnIndex()
            ->setFormTypeOption('attr', PartnerWizardRichText::editorAttributes())
            ->setHelp('Formatierung (fett, kursiv, Listen) wird im Wizard übernommen.');
        yield ArrayField::new('includedServiceKeys', 'Umfasst Leistungen')
            ->hideOnIndex()
            ->setHelp('Schlüssel weiterer Leistungen, die diese Auswahl mit abdeckt (z. B. "stage2", "eco"). Für Empfehlung und Kombinationen zählt die Auswahl dann so, als wären diese Leistungen ebenfalls gewählt. Die zusammengefassten Leistungen selbst auf „inaktiv“ setzen.');
        yield from array_slice($iconFields, 1);
        yield IntegerField::new('priority', 'Reihenfolge');
        yield BooleanField::new('active', 'Aktiv');
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof PartnerWizardService) {
            $this->handleMediaIconUpload($entityInstance, $entityManager, 'uploads/media/partner-wizard-services', 'Leistungs-Icon');
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof PartnerWizardService) {
            $this->handleMediaIconUpload($entityInstance, $entityManager, 'uploads/media/partner-wizard-services', 'Leistungs-Icon');
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
}
