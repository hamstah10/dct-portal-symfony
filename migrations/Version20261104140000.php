<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261104140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add tool entity (tfd_tool) between tool manufacturer and tool method, with join table tfd_tool_methode_mm';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tfd_tool (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(255) DEFAULT NULL, beschreibung LONGTEXT DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, active TINYINT DEFAULT 1 NOT NULL, sorting INT DEFAULT 0 NOT NULL, tool_manufacturer_id INT NOT NULL, INDEX IDX_8DCFCD47CAE36CED (tool_manufacturer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE tfd_tool_methode_mm (tool_id INT NOT NULL, methode_id INT NOT NULL, INDEX IDX_E24591938F7B22CC (tool_id), INDEX IDX_E245919341CCC9A4 (methode_id), PRIMARY KEY (tool_id, methode_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE tfd_tool ADD CONSTRAINT FK_8DCFCD47CAE36CED FOREIGN KEY (tool_manufacturer_id) REFERENCES tx_chiptuningdatabase_domain_model_toolmanufacturer (uid) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tfd_tool_methode_mm ADD CONSTRAINT FK_E24591938F7B22CC FOREIGN KEY (tool_id) REFERENCES tfd_tool (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tfd_tool_methode_mm ADD CONSTRAINT FK_E245919341CCC9A4 FOREIGN KEY (methode_id) REFERENCES tx_chiptuningdatabase_domain_model_toolmethode (uid) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tfd_tool_methode_mm DROP FOREIGN KEY FK_E24591938F7B22CC');
        $this->addSql('ALTER TABLE tfd_tool_methode_mm DROP FOREIGN KEY FK_E245919341CCC9A4');
        $this->addSql('ALTER TABLE tfd_tool DROP FOREIGN KEY FK_8DCFCD47CAE36CED');
        $this->addSql('DROP TABLE tfd_tool_methode_mm');
        $this->addSql('DROP TABLE tfd_tool');
    }
}
