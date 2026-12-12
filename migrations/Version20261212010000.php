<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rabatt (Prozent oder Gratis-Monate) je Abo-Preisstaffel';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE abo_auswahl_preisstaffel ADD rabatt_art VARCHAR(20) DEFAULT NULL, ADD rabatt_wert NUMERIC(10, 2) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE abo_auswahl_preisstaffel DROP rabatt_art, DROP rabatt_wert');
    }
}
