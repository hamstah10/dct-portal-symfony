<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261104170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'API-Token: Zeitpunkt und IP der letzten Nutzung';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE api_token ADD last_used_at DATETIME DEFAULT NULL, ADD last_used_ip VARCHAR(45) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE api_token DROP last_used_at, DROP last_used_ip');
    }
}
