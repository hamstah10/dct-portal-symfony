<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261113090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Partner-Wizard: Paket-Features bekommen ein Icon (Media Manager oder URL)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tfd_partner_wizard_feature ADD icon VARCHAR(500) DEFAULT NULL, ADD media_asset_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tfd_partner_wizard_feature ADD CONSTRAINT FK_1B21A5DCABB37F3 FOREIGN KEY (media_asset_id) REFERENCES media_asset (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_1B21A5DCABB37F3 ON tfd_partner_wizard_feature (media_asset_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tfd_partner_wizard_feature DROP FOREIGN KEY FK_1B21A5DCABB37F3');
        $this->addSql('DROP INDEX IDX_1B21A5DCABB37F3 ON tfd_partner_wizard_feature');
        $this->addSql('ALTER TABLE tfd_partner_wizard_feature DROP icon, DROP media_asset_id');
    }
}
