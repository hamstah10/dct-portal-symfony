<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261110120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Superadmin-Kalender: externe Herkunft (cal.com Webhook) mit Buchungs-UID';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE superadmin_calendar_event ADD external_source VARCHAR(30) DEFAULT NULL, ADD external_uid VARCHAR(190) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_SUPERADMIN_CALENDAR_EVENT_EXTERNAL ON superadmin_calendar_event (external_source, external_uid)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_SUPERADMIN_CALENDAR_EVENT_EXTERNAL ON superadmin_calendar_event');
        $this->addSql('ALTER TABLE superadmin_calendar_event DROP external_source, DROP external_uid');
    }
}
