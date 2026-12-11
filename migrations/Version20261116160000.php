<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261116160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Kunde: Listmonk-Sync (Zeitpunkt + Abonnenten-ID)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE kunde ADD listmonk_synced_at DATETIME DEFAULT NULL, ADD listmonk_subscriber_id INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE kunde DROP listmonk_synced_at, DROP listmonk_subscriber_id');
    }
}
