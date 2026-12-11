<?php

namespace App\Controller\Admin;

use App\Entity\VehicleDataContext;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

#[AdminCrud(routePath: '/fahrzeugdatenbank/data-contexts', routeName: 'admin_vehicle_data_context')]
final class VehicleDataContextCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return VehicleDataContext::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Datenkontext')
            ->setEntityLabelInPlural('Datenkontexte');
    }

    private function renderLastUsed(?VehicleDataContext $context): string
    {
        $last = $context?->getLastUsedAt();
        if (null === $last) {
            return '<span class="text-muted">Noch nie benutzt</span>';
        }

        $seconds = max(0, time() - $last->getTimestamp());
        $ago = match (true) {
            $seconds < 90 => 'gerade eben',
            $seconds < 3600 => sprintf('vor %d Min.', intdiv($seconds, 60)),
            $seconds < 86400 => sprintf('vor %d Std.', intdiv($seconds, 3600)),
            default => sprintf('vor %d Tagen', intdiv($seconds, 86400)),
        };
        $class = $seconds > 30 * 86400 ? 'text-danger' : ($seconds > 7 * 86400 ? 'text-warning' : 'text-success');

        return sprintf('<span class="%s" title="%s">%s</span><br><small class="text-muted">%s</small>', $class, $last->format('d.m.Y H:i:s'), $ago, $last->format('d.m.Y H:i'));
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm()->hideOnIndex(),
            TextField::new('name'),
            TextField::new('contextKey', 'Key'),
            ChoiceField::new('usageType', 'Nutzung')
                ->setChoices(VehicleDataContext::getUsageTypeChoices()),
            TextareaField::new('description')->setRequired(false),
            AssociationField::new('defaultVehicleDataPool', 'Standard-Datenbestand')
                ->setRequired(false),
            AssociationField::new('allowedDataPools', 'Erlaubte Datenbestände'),
            BooleanField::new('active'),
            DateTimeField::new('lastUsedAt', 'Zuletzt benutzt')
                ->hideOnForm()
                ->setFormat('dd.MM.yyyy HH:mm:ss')
                ->formatValue(fn (mixed $value, ?VehicleDataContext $context): string => $this->renderLastUsed($context)),
            TextField::new('lastUsedIp', 'Letzte IP')->onlyOnDetail(),

            FormField::addFieldset('Sichtbare Inhalte')
                ->setHelp('Steuert, welche Inhalte in der API-Antwort dieses Datenkontexts enthalten sind.'),
            BooleanField::new('showPrices', 'Preise anzeigen'),
            BooleanField::new('showHints', 'Hinweise anzeigen'),
            BooleanField::new('showGearbox', 'Getriebe anzeigen'),
            BooleanField::new('showDyno', 'Dyno-Chart anzeigen'),
            BooleanField::new('showEcoStage', 'Eco-Stage anzeigen'),
            BooleanField::new('showOptionCategories', 'Tuning-Option Kategorie anzeigen'),
            BooleanField::new('showFormulaCheck', 'Formelprüfung anzeigen')->setHelp('Nur intern: wirkt nur bei Nutzung „intern“.'),
            BooleanField::new('showEngineStoredData', 'Gespeicherte Daten zum Motor anzeigen')->setHelp('Nur intern: wirkt nur bei Nutzung „intern“.'),
            BooleanField::new('showStageHardware', 'Hardware bei Stage anzeigen')->setHelp('Nur intern: wirkt nur bei Nutzung „intern“.'),
            BooleanField::new('allowVehicleEditing', 'Fahrzeugdaten bearbeiten')
                ->setHelp('Schaltet die Edit-Funktionen in der Fahrzeugdatenbank frei.'),
        ];
    }
}
