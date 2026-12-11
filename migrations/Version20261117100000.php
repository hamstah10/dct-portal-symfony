<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261117100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Listmonk-Formulare (Einbettung per Widget) und firmenspezifische Formular-Layouts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE listmonk_form (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, embed_key VARCHAR(120) NOT NULL, list_ids JSON NOT NULL, preconfirm TINYINT NOT NULL, active TINYINT NOT NULL, html LONGTEXT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, firma_id INT NOT NULL, UNIQUE INDEX uniq_listmonk_form_embed_key (embed_key), INDEX idx_listmonk_form_firma (firma_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE listmonk_form ADD CONSTRAINT fk_listmonk_form_firma FOREIGN KEY (firma_id) REFERENCES firma (id) ON DELETE CASCADE');
        $this->addSql('CREATE TABLE listmonk_form_layout (id INT AUTO_INCREMENT NOT NULL, html LONGTEXT NOT NULL, updated_at DATETIME NOT NULL, firma_id INT NOT NULL, UNIQUE INDEX uniq_listmonk_form_layout_firma (firma_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE listmonk_form_layout ADD CONSTRAINT fk_listmonk_form_layout_firma FOREIGN KEY (firma_id) REFERENCES firma (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE listmonk_form_layout DROP FOREIGN KEY fk_listmonk_form_layout_firma');
        $this->addSql('DROP TABLE listmonk_form_layout');
        $this->addSql('ALTER TABLE listmonk_form DROP FOREIGN KEY fk_listmonk_form_firma');
        $this->addSql('DROP TABLE listmonk_form');
    }
}
