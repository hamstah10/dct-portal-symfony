<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261112170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Partner-Wizard: Leistungen als eigene Entität (tfd_partner_wizard_service) für Client, Tools, Kombinationen und die Leistungs-Frage';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tfd_partner_wizard_service (id INT AUTO_INCREMENT NOT NULL, service_key VARCHAR(80) NOT NULL, title VARCHAR(140) NOT NULL, text LONGTEXT DEFAULT NULL, icon VARCHAR(500) DEFAULT NULL, priority INT NOT NULL, active TINYINT NOT NULL, media_asset_id INT DEFAULT NULL, INDEX IDX_E56B4A68ABB37F3 (media_asset_id), UNIQUE INDEX uniq_tfd_pw_service_key (service_key), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tfd_partner_wizard_service ADD CONSTRAINT FK_E56B4A68ABB37F3 FOREIGN KEY (media_asset_id) REFERENCES media_asset (id) ON DELETE SET NULL');

        $this->addSql('CREATE TABLE tfd_partner_wizard_client_service (client_id INT NOT NULL, service_id INT NOT NULL, INDEX IDX_6D8DE0C419EB6921 (client_id), INDEX IDX_6D8DE0C4ED5CA9E6 (service_id), PRIMARY KEY (client_id, service_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tfd_partner_wizard_client_service ADD CONSTRAINT FK_6D8DE0C419EB6921 FOREIGN KEY (client_id) REFERENCES tfd_partner_wizard_client (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tfd_partner_wizard_client_service ADD CONSTRAINT FK_6D8DE0C4ED5CA9E6 FOREIGN KEY (service_id) REFERENCES tfd_partner_wizard_service (id) ON DELETE CASCADE');

        $this->addSql('CREATE TABLE tfd_partner_wizard_tool_service (tool_id INT NOT NULL, service_id INT NOT NULL, INDEX IDX_5CFFF4DB8F7B22CC (tool_id), INDEX IDX_5CFFF4DBED5CA9E6 (service_id), PRIMARY KEY (tool_id, service_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tfd_partner_wizard_tool_service ADD CONSTRAINT FK_5CFFF4DB8F7B22CC FOREIGN KEY (tool_id) REFERENCES tfd_partner_wizard_tool (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tfd_partner_wizard_tool_service ADD CONSTRAINT FK_5CFFF4DBED5CA9E6 FOREIGN KEY (service_id) REFERENCES tfd_partner_wizard_service (id) ON DELETE CASCADE');

        $this->addSql('CREATE TABLE tfd_partner_wizard_combination_service (combination_id INT NOT NULL, service_id INT NOT NULL, INDEX IDX_E5E429137D949DCC (combination_id), INDEX IDX_E5E42913ED5CA9E6 (service_id), PRIMARY KEY (combination_id, service_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tfd_partner_wizard_combination_service ADD CONSTRAINT FK_E5E429137D949DCC FOREIGN KEY (combination_id) REFERENCES tfd_partner_wizard_combination (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tfd_partner_wizard_combination_service ADD CONSTRAINT FK_E5E42913ED5CA9E6 FOREIGN KEY (service_id) REFERENCES tfd_partner_wizard_service (id) ON DELETE CASCADE');

        // 1) Leistungen aus den bisherigen Antwortoptionen der Leistungs-Fragen übernehmen
        //    (je Wert eine Leistung; bevorzugt die Variante mit Icon).
        $this->addSql(<<<'SQL'
            INSERT INTO tfd_partner_wizard_service (service_key, title, text, icon, media_asset_id, priority, active)
            SELECT value, title, text, icon, media_asset_id, priority, 1
            FROM (
                SELECT TRIM(o.value) AS value, o.title, o.text, o.icon, o.media_asset_id, o.priority,
                       ROW_NUMBER() OVER (PARTITION BY TRIM(o.value) ORDER BY (o.media_asset_id IS NULL), (o.icon IS NULL OR o.icon = ''), o.id) AS rn
                FROM tfd_partner_wizard_question_option o
                JOIN tfd_partner_wizard_question q ON q.id = o.question_id
                WHERE q.answer_key = 'services' AND q.question_type = 'generic' AND TRIM(o.value) <> ''
            ) src
            WHERE rn = 1
            SQL);

        // 2) Schlüssel, die nur in Client/Tool/Kombination vorkommen, als Leistung ergänzen.
        foreach (['tfd_partner_wizard_client' => 'enabled_services', 'tfd_partner_wizard_tool' => 'recommended_for_services', 'tfd_partner_wizard_combination' => 'services'] as $table => $column) {
            $this->addSql(sprintf(<<<'SQL'
                INSERT IGNORE INTO tfd_partner_wizard_service (service_key, title, text, icon, media_asset_id, priority, active)
                SELECT DISTINCT TRIM(jt.k), TRIM(jt.k), NULL, NULL, NULL, 500, 1
                FROM %1$s t, JSON_TABLE(t.%2$s, '$[*]' COLUMNS (k VARCHAR(80) PATH '$')) jt
                WHERE TRIM(jt.k) <> ''
                SQL, $table, $column));
        }

        // 3) Verknüpfungen anlegen.
        foreach ([
            ['tfd_partner_wizard_client', 'enabled_services', 'tfd_partner_wizard_client_service', 'client_id'],
            ['tfd_partner_wizard_tool', 'recommended_for_services', 'tfd_partner_wizard_tool_service', 'tool_id'],
            ['tfd_partner_wizard_combination', 'services', 'tfd_partner_wizard_combination_service', 'combination_id'],
        ] as [$table, $column, $joinTable, $ownerColumn]) {
            $this->addSql(sprintf(<<<'SQL'
                INSERT IGNORE INTO %3$s (%4$s, service_id)
                SELECT t.id, s.id
                FROM %1$s t, JSON_TABLE(t.%2$s, '$[*]' COLUMNS (k VARCHAR(80) PATH '$')) jt
                JOIN tfd_partner_wizard_service s ON s.service_key = TRIM(jt.k)
                SQL, $table, $column, $joinTable, $ownerColumn));
        }

        // 4) Leistungs-Fragen beziehen ihre Antworten jetzt aus den aktiven Leistungen des Clients.
        $this->addSql("DELETE o FROM tfd_partner_wizard_question_option o JOIN tfd_partner_wizard_question q ON q.id = o.question_id WHERE q.answer_key = 'services' AND q.question_type = 'generic'");
        $this->addSql("UPDATE tfd_partner_wizard_question SET question_type = 'service' WHERE answer_key = 'services' AND question_type = 'generic'");

        $this->addSql('ALTER TABLE tfd_partner_wizard_client DROP enabled_services');
        $this->addSql('ALTER TABLE tfd_partner_wizard_tool DROP recommended_for_services');
        $this->addSql('ALTER TABLE tfd_partner_wizard_combination DROP services');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE tfd_partner_wizard_client ADD enabled_services JSON NOT NULL DEFAULT '[]'");
        $this->addSql("ALTER TABLE tfd_partner_wizard_tool ADD recommended_for_services JSON NOT NULL DEFAULT '[]'");
        $this->addSql("ALTER TABLE tfd_partner_wizard_combination ADD services JSON NOT NULL DEFAULT '[]'");

        foreach ([
            ['tfd_partner_wizard_client', 'enabled_services', 'tfd_partner_wizard_client_service', 'client_id'],
            ['tfd_partner_wizard_tool', 'recommended_for_services', 'tfd_partner_wizard_tool_service', 'tool_id'],
            ['tfd_partner_wizard_combination', 'services', 'tfd_partner_wizard_combination_service', 'combination_id'],
        ] as [$table, $column, $joinTable, $ownerColumn]) {
            $this->addSql(sprintf(<<<'SQL'
                UPDATE %1$s t SET t.%2$s = COALESCE((
                    SELECT JSON_ARRAYAGG(s.service_key) FROM %3$s j JOIN tfd_partner_wizard_service s ON s.id = j.service_id WHERE j.%4$s = t.id
                ), '[]')
                SQL, $table, $column, $joinTable, $ownerColumn));
        }

        // Antwortoptionen der Leistungs-Fragen aus den aktiven Leistungen des jeweiligen Clients wiederherstellen.
        $this->addSql(<<<'SQL'
            INSERT INTO tfd_partner_wizard_question_option (question_id, value, title, text, icon, media_asset_id, priority, active)
            SELECT q.id, s.service_key, s.title, s.text, s.icon, s.media_asset_id, s.priority, s.active
            FROM tfd_partner_wizard_question q
            JOIN tfd_partner_wizard_step st ON st.id = q.step_id
            JOIN tfd_partner_wizard_client_service cs ON cs.client_id = st.client_id
            JOIN tfd_partner_wizard_service s ON s.id = cs.service_id
            WHERE q.question_type = 'service'
            SQL);
        $this->addSql("UPDATE tfd_partner_wizard_question SET question_type = 'generic' WHERE question_type = 'service'");

        $this->addSql('DROP TABLE tfd_partner_wizard_combination_service');
        $this->addSql('DROP TABLE tfd_partner_wizard_tool_service');
        $this->addSql('DROP TABLE tfd_partner_wizard_client_service');
        $this->addSql('DROP TABLE tfd_partner_wizard_service');
    }
}
