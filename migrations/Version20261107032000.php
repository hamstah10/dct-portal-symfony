<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261107032000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create personal bookmarks for saved superadmin engine analyses.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE superadmin_engine_bookmark (id INT AUTO_INCREMENT NOT NULL, vehicle_engine_id INT NOT NULL, user_id INT NOT NULL, category VARCHAR(100) NOT NULL, content LONGTEXT NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_SUPERADMIN_ENGINE_BOOKMARK_ENGINE_USER (vehicle_engine_id, user_id), INDEX IDX_SUPERADMIN_ENGINE_BOOKMARK_USER (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE superadmin_engine_bookmark ADD CONSTRAINT FK_SUPERADMIN_ENGINE_BOOKMARK_ENGINE FOREIGN KEY (vehicle_engine_id) REFERENCES tx_chiptuningdatabase_vehicleengine (uid) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE superadmin_engine_bookmark ADD CONSTRAINT FK_SUPERADMIN_ENGINE_BOOKMARK_USER FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE superadmin_engine_bookmark DROP FOREIGN KEY FK_SUPERADMIN_ENGINE_BOOKMARK_ENGINE');
        $this->addSql('ALTER TABLE superadmin_engine_bookmark DROP FOREIGN KEY FK_SUPERADMIN_ENGINE_BOOKMARK_USER');
        $this->addSql('DROP TABLE superadmin_engine_bookmark');
    }
}
