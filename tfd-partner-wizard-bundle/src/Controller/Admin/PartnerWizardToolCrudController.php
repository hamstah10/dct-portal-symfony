<?php

namespace Tfd\PartnerWizardBundle\Controller\Admin;

use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardClient;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardTool;

final class PartnerWizardToolCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PartnerWizardTool::class;
    }

    public function configureFields(string $pageName): iterable
    {
        $tool = $this->getContext()?->getEntity()?->getInstance();
        $client = $tool instanceof PartnerWizardTool ? $tool->getClient() : null;
        $current = $tool instanceof PartnerWizardTool ? $tool->getRecommendedForServices()->toArray() : [];

        yield AssociationField::new('client', 'Client');
        yield AssociationField::new('shopProduct', 'Katalog-Produkt')->autocomplete()->hideOnIndex();
        yield TextField::new('imageUrl', 'Bild-URL')->hideOnIndex();
        yield TextField::new('toolKey', 'Tool Key');
        yield TextField::new('name', 'Name');
        yield TextareaField::new('description', 'Beschreibung');
        yield ChoiceField::new('level', 'Level')->setChoices([
            'Slave' => 'slave',
            'Master' => 'master',
            'Universal' => 'universal',
            'Spezial' => 'special',
        ]);
        yield AssociationField::new('recommendedForVehicleCategories', 'Empfohlen für Fahrzeugarten')->autocomplete()->setFormTypeOption('by_reference', false)->hideOnIndex();
        yield AssociationField::new('recommendedForServices', 'Empfohlen für Leistungen')
            ->setFormTypeOption('by_reference', false)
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
            ->setHelp('Nur die aktiven Leistungen des Clients (Einstellungen → Aktive Leistungen).')
            ->hideOnIndex();
        yield IntegerField::new('priority', 'Priorität');
        yield BooleanField::new('active', 'Aktiv');
    }
}
