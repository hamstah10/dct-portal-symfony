<?php

namespace Tfd\PartnerWizardBundle\Controller\Admin;

use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardClient;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardCombination;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardTool;

final class PartnerWizardCombinationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PartnerWizardCombination::class;
    }

    public function configureFields(string $pageName): iterable
    {
        $combination = $this->getContext()?->getEntity()?->getInstance();
        $client = $combination instanceof PartnerWizardCombination ? $combination->getClient() : null;
        $current = $combination instanceof PartnerWizardCombination ? $combination->getServices()->toArray() : [];

        yield AssociationField::new('client', 'Client');
        yield TextField::new('name', 'Name');
        yield AssociationField::new('vehicleCategories', 'Fahrzeugarten (alle erforderlich)')->autocomplete()->setFormTypeOption('by_reference', false);
        yield AssociationField::new('services', 'Leistungen (optional, alle erforderlich)')
            ->setFormTypeOption('by_reference', false)
            ->setRequired(false)
            ->setQueryBuilder(static function (QueryBuilder $qb) use ($client, $current): QueryBuilder {
                $alias = $qb->getRootAliases()[0];
                if ($client instanceof PartnerWizardClient) {
                    // Nur die aktiven Leistungen des Clients – bereits verknüpfte bleiben sichtbar.
                    $condition = sprintf('%s.id IN (SELECT pwes.id FROM %s pwc JOIN pwc.enabledServices pwes WHERE pwc = :serviceClient)', $alias, PartnerWizardClient::class);
                    if ($current !== []) {
                        $condition = sprintf('(%s OR %s IN (:currentServices))', $condition, $alias);
                        $qb->setParameter('currentServices', $current);
                    }
                    $qb->andWhere($condition)->setParameter('serviceClient', $client);
                } else {
                    $qb->andWhere(sprintf('%s.active = true', $alias));
                }

                return $qb->orderBy(sprintf('%s.priority', $alias), 'ASC')->addOrderBy(sprintf('%s.title', $alias), 'ASC');
            })
            ->setHelp(($client instanceof PartnerWizardClient
                ? 'Nur die aktiven Leistungen des Clients (Einstellungen → Aktive Leistungen).'
                : 'Nach dem ersten Speichern werden nur noch die aktiven Leistungen des gewählten Clients angeboten.')
                . ' Leer lassen = Kombination greift allein über die Fahrzeugarten, unabhängig von den gewählten Leistungen.'
                . ' Mindestens Fahrzeugart oder Leistung muss gesetzt sein.')
            ->hideOnIndex();
        yield AssociationField::new('tools', 'Tools')
            ->setFormTypeOption('by_reference', false)
            ->setFormTypeOption('choice_label', static fn (PartnerWizardTool $tool): string => $client instanceof PartnerWizardClient
                ? $tool->getName()
                : sprintf('%s – %s', (string) $tool->getClient()?->getName(), $tool->getName()))
            ->setQueryBuilder(static function (QueryBuilder $qb) use ($client): QueryBuilder {
                $alias = $qb->getRootAliases()[0];
                $qb->andWhere(sprintf('%s.active = true', $alias))
                    ->orderBy(sprintf('%s.priority', $alias), 'ASC');
                if ($client instanceof PartnerWizardClient) {
                    $qb->andWhere(sprintf('%s.client = :combinationClient', $alias))
                        ->setParameter('combinationClient', $client);
                }

                return $qb;
            })
            ->setHelp('Nur aktive Tools des gewählten Clients.');
        yield IntegerField::new('priority', 'Priorität');
        yield BooleanField::new('active', 'Aktiv');
    }
}
