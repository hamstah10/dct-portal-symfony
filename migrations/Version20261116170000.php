<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261116170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Listmonk-Verbindung pro Firma; Brevo entfernt (kunde.brevo_synced_at)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE listmonk_connection (id INT AUTO_INCREMENT NOT NULL, api_base VARCHAR(255) NOT NULL, api_user VARCHAR(120) NOT NULL, api_token VARCHAR(255) DEFAULT NULL, auth_type VARCHAR(10) NOT NULL, default_list_ids JSON DEFAULT NULL, preconfirm TINYINT NOT NULL, active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, firma_id INT NOT NULL, UNIQUE INDEX uniq_listmonk_connection_firma (firma_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE listmonk_connection ADD CONSTRAINT FK_9A6BD9CA505AEC11 FOREIGN KEY (firma_id) REFERENCES firma (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE kunde DROP brevo_synced_at');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE kunde ADD brevo_synced_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE listmonk_connection DROP FOREIGN KEY FK_9A6BD9CA505AEC11');
        $this->addSql('DROP TABLE listmonk_connection');
    }
}
