<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261105020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'ECU-Werkzeug-Eintrag: optionales Tool (Hersteller → Tool → Methode)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tfd_ecu_tool_entry ADD tool_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tfd_ecu_tool_entry ADD CONSTRAINT FK_83FD2D268F7B22CC FOREIGN KEY (tool_id) REFERENCES tfd_tool (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_83FD2D268F7B22CC ON tfd_ecu_tool_entry (tool_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tfd_ecu_tool_entry DROP FOREIGN KEY FK_83FD2D268F7B22CC');
        $this->addSql('DROP INDEX IDX_83FD2D268F7B22CC ON tfd_ecu_tool_entry');
        $this->addSql('ALTER TABLE tfd_ecu_tool_entry DROP tool_id');
    }
}
