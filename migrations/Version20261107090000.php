<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261107090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link hardware parts to shop products.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tfd_hardware_part ADD shop_product_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tfd_hardware_part ADD CONSTRAINT FK_ED5E63F73FF78B7C FOREIGN KEY (shop_product_id) REFERENCES tx_tuningtoolshop_domain_model_product (uid) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_ED5E63F73FF78B7C ON tfd_hardware_part (shop_product_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tfd_hardware_part DROP FOREIGN KEY FK_ED5E63F73FF78B7C');
        $this->addSql('DROP INDEX IDX_ED5E63F73FF78B7C ON tfd_hardware_part');
        $this->addSql('ALTER TABLE tfd_hardware_part DROP COLUMN shop_product_id');
    }
}
