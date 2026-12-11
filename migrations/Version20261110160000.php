<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261110160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Superadmin-Kalender: eigene Kategorien (Support, Operations, Marketing als Start)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE superadmin_calendar_category (id INT AUTO_INCREMENT NOT NULL, category_key VARCHAR(20) NOT NULL, label VARCHAR(80) NOT NULL, color VARCHAR(20) NOT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_SUPERADMIN_CALENDAR_CATEGORY_KEY (category_key), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql("INSERT INTO superadmin_calendar_category (category_key, label, color, sort_order, created_at) VALUES
            ('support', 'Support', '#DB2424', 10, NOW()),
            ('operations', 'Operations', '#0f766e', 20, NOW()),
            ('marketing', 'Marketing', '#7c3aed', 30, NOW())");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE superadmin_calendar_category');
    }
}
