<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Kategorien fuer Abo-Auswahlen';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE abo_kategorie (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, sortierung INT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE abo_auswahl ADD kategorie_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE abo_auswahl ADD CONSTRAINT FK_ABO_AUSWAHL_KATEGORIE FOREIGN KEY (kategorie_id) REFERENCES abo_kategorie (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_ABO_AUSWAHL_KATEGORIE ON abo_auswahl (kategorie_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE abo_auswahl DROP FOREIGN KEY FK_ABO_AUSWAHL_KATEGORIE');
        $this->addSql('DROP INDEX IDX_ABO_AUSWAHL_KATEGORIE ON abo_auswahl');
        $this->addSql('ALTER TABLE abo_auswahl DROP kategorie_id');
        $this->addSql('DROP TABLE abo_kategorie');
    }
}
