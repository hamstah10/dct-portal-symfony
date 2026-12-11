<?php

namespace Tfd\PartnerWizardBundle\Controller\Admin;

use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardClient;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardFeature;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardPackage;

final class PartnerWizardPackageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PartnerWizardPackage::class;
    }

    public function configureFields(string $pageName): iterable
    {
        $package = $this->getContext()?->getEntity()?->getInstance();
        $client = $package instanceof PartnerWizardPackage ? $package->getClient() : null;

        yield AssociationField::new('client', 'Client');
        yield TextField::new('packageKey', 'Paket Key');
        yield TextField::new('title', 'Titel');
        yield TextareaField::new('description', 'Beschreibung');
        yield ChoiceField::new('requiredStatus', 'Benötigter Status')->setChoices([
            'Egal' => 'any',
            'Tool erforderlich' => 'tool_required',
            'Startklar' => 'ready',
        ]);
        yield IntegerField::new('minVehiclesPerMonth', 'Min. Fahrzeuge / Monat');
        yield IntegerField::new('maxVehiclesPerMonth', 'Max. Fahrzeuge / Monat');
        yield ArrayField::new('requiredExperience', 'Erfahrung')->hideOnIndex();
        yield ArrayField::new('requiredGoals', 'Ziele')->hideOnIndex();
        yield AssociationField::new('recommendedVehicleCategories', 'Fahrzeugarten')->autocomplete()->setFormTypeOption('by_reference', false)->hideOnIndex();
        yield AssociationField::new('features', 'Features')
            ->setFormTypeOption('by_reference', false)
            ->setFormTypeOption('choice_label', static fn (PartnerWizardFeature $feature): string => match (true) {
                $feature->getClient() === null => $feature->getTitle() . ' (alle Clients)',
                $client instanceof PartnerWizardClient => $feature->getTitle(),
                default => sprintf('%s – %s', (string) $feature->getClient()->getName(), $feature->getTitle()),
            })
            ->setQueryBuilder(static function (QueryBuilder $qb) use ($client): QueryBuilder {
                $alias = $qb->getRootAliases()[0];
                $qb->andWhere(sprintf('%s.active = true', $alias))
                    ->orderBy(sprintf('%s.priority', $alias), 'ASC')
                    ->addOrderBy(sprintf('%s.title', $alias), 'ASC');
                if ($client instanceof PartnerWizardClient) {
                    $qb->andWhere(sprintf('(%1$s.client = :packageClient OR %1$s.client IS NULL)', $alias))
                        ->setParameter('packageClient', $client);
                }

                return $qb;
            })
            ->setHelp('Features werden unter "Paket-Features" gepflegt. Reihenfolge im Paket = Reihenfolge des Features.')
            ->hideOnIndex();
        yield TextField::new('ctaLabel', 'CTA Label');
        yield IntegerField::new('priority', 'Priorität');
        yield BooleanField::new('active', 'Aktiv');
    }
}
