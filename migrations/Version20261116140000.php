<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261116140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Partner-Wizard: Leistungen können andere Leistungen umfassen; Stage 1/2/Eco -> "Leistungsoptimierung", VMax/DSG -> "Tuning-Optionen"';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tfd_partner_wizard_service ADD included_service_keys JSON DEFAULT NULL');

        $this->addSql(<<<'SQL'
            UPDATE tfd_partner_wizard_service
            SET title = 'Leistungsoptimierung',
                text = 'Stage 1, Stage 2 und Eco-Tuning: mehr Leistung und Drehmoment oder weniger Verbrauch für Kundenfahrzeuge.',
                included_service_keys = '["stage2","eco"]'
            WHERE service_key = 'stage1'
            SQL);
        $this->addSql(<<<'SQL'
            UPDATE tfd_partner_wizard_service
            SET title = 'Tuning-Optionen',
                text = 'VMax OFF, DSG-/Getriebe-Anpassungen und weitere Zusatzoptionen.',
                included_service_keys = '["dsg"]'
            WHERE service_key = 'vmax'
            SQL);
        $this->addSql("UPDATE tfd_partner_wizard_service SET active = 0 WHERE service_key IN ('stage2', 'eco', 'dsg')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE tfd_partner_wizard_service SET title = 'Stage 1', text = 'Leistungsoptimierung für Kundenfahrzeuge. z.B. Stage 1 / Stage 2' WHERE service_key = 'stage1'");
        $this->addSql("UPDATE tfd_partner_wizard_service SET title = 'VMax OFF', text = 'VMax-bezogene Anfragen.' WHERE service_key = 'vmax'");
        $this->addSql("UPDATE tfd_partner_wizard_service SET active = 1 WHERE service_key IN ('stage2', 'eco', 'dsg')");
        $this->addSql('ALTER TABLE tfd_partner_wizard_service DROP included_service_keys');
    }
}
