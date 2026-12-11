<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261107080000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create hardware catalog (manufacturer, category, part) and stage hardware assignments.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tfd_hardware_manufacturer (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(255) DEFAULT NULL, website VARCHAR(2048) DEFAULT NULL, land VARCHAR(100) DEFAULT NULL, beschreibung LONGTEXT DEFAULT NULL, logo VARCHAR(255) DEFAULT NULL, active TINYINT DEFAULT 1 NOT NULL, sorting INT DEFAULT 0 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tfd_hardware_category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(255) DEFAULT NULL, icon VARCHAR(255) DEFAULT NULL, active TINYINT DEFAULT 1 NOT NULL, sorting INT DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_22A090C8989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql("CREATE TABLE tfd_hardware_part (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, part_number VARCHAR(100) DEFAULT NULL, ean VARCHAR(20) DEFAULT NULL, beschreibung LONGTEXT DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, purchase_price NUMERIC(10, 2) DEFAULT NULL, sale_price NUMERIC(10, 2) DEFAULT NULL, tax_rate NUMERIC(5, 2) DEFAULT '19.00' NOT NULL, currency VARCHAR(3) DEFAULT 'EUR' NOT NULL, price_updated_at DATE DEFAULT NULL, source_url VARCHAR(2048) DEFAULT NULL, supplier VARCHAR(255) DEFAULT NULL, legal_status VARCHAR(20) DEFAULT 'unknown' NOT NULL, active TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, category_id INT NOT NULL, manufacturer_id INT DEFAULT NULL, INDEX IDX_ED5E63F712469DE2 (category_id), INDEX IDX_ED5E63F7A23B42D (manufacturer_id), INDEX IDX_TFD_HARDWARE_PART_NUMBER (part_number), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4");
        $this->addSql("CREATE TABLE tfd_vehicle_stage_hardware (id INT AUTO_INCREMENT NOT NULL, custom_name VARCHAR(255) DEFAULT NULL, custom_manufacturer VARCHAR(255) DEFAULT NULL, custom_part_number VARCHAR(100) DEFAULT NULL, quantity INT DEFAULT 1 NOT NULL, price_override NUMERIC(10, 2) DEFAULT NULL, hp_gain INT DEFAULT NULL, necessity VARCHAR(20) DEFAULT 'recommended' NOT NULL, note LONGTEXT DEFAULT NULL, sorting INT DEFAULT 0 NOT NULL, source VARCHAR(20) DEFAULT 'manual' NOT NULL, source_ref VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, stage_id INT NOT NULL, part_id INT DEFAULT NULL, custom_category_id INT DEFAULT NULL, INDEX IDX_E2F8A57F2298D193 (stage_id), INDEX IDX_E2F8A57F4CE34BEC (part_id), INDEX IDX_E2F8A57F247A2828 (custom_category_id), UNIQUE INDEX UNIQ_TFD_STAGE_HARDWARE_PART (stage_id, part_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4");
        $this->addSql('ALTER TABLE tfd_hardware_part ADD CONSTRAINT FK_ED5E63F712469DE2 FOREIGN KEY (category_id) REFERENCES tfd_hardware_category (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE tfd_hardware_part ADD CONSTRAINT FK_ED5E63F7A23B42D FOREIGN KEY (manufacturer_id) REFERENCES tfd_hardware_manufacturer (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tfd_vehicle_stage_hardware ADD CONSTRAINT FK_E2F8A57F2298D193 FOREIGN KEY (stage_id) REFERENCES tx_chiptuningdatabase_vehiclestage (uid) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tfd_vehicle_stage_hardware ADD CONSTRAINT FK_E2F8A57F4CE34BEC FOREIGN KEY (part_id) REFERENCES tfd_hardware_part (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE tfd_vehicle_stage_hardware ADD CONSTRAINT FK_E2F8A57F247A2828 FOREIGN KEY (custom_category_id) REFERENCES tfd_hardware_category (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tfd_vehicle_stage_hardware');
        $this->addSql('DROP TABLE tfd_hardware_part');
        $this->addSql('DROP TABLE tfd_hardware_category');
        $this->addSql('DROP TABLE tfd_hardware_manufacturer');
    }
}
