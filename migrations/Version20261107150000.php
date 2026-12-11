<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261107150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add formula check, stored engine data and stage hardware visibility toggles to vehicle data contexts.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tx_chiptuningdatabase_vehicle_data_context ADD show_formula_check TINYINT(1) DEFAULT 1 NOT NULL, ADD show_engine_stored_data TINYINT(1) DEFAULT 1 NOT NULL, ADD show_stage_hardware TINYINT(1) DEFAULT 1 NOT NULL');
        // Bisher war die Stage-Hardware nur in Kontexten mit Bearbeitungsrecht sichtbar.
        $this->addSql('UPDATE tx_chiptuningdatabase_vehicle_data_context SET show_stage_hardware = allow_vehicle_editing');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tx_chiptuningdatabase_vehicle_data_context DROP show_formula_check, DROP show_engine_stored_data, DROP show_stage_hardware');
    }
}
