<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261112140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Partner-Wizard: Paket-Features als eigene Entität (tfd_partner_wizard_feature) statt JSON-Feld, bestehende Features übernehmen';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tfd_partner_wizard_feature (id INT AUTO_INCREMENT NOT NULL, client_id INT DEFAULT NULL, title VARCHAR(255) NOT NULL, priority INT NOT NULL, active TINYINT NOT NULL, INDEX IDX_1B21A5DC19EB6921 (client_id), UNIQUE INDEX uniq_tfd_pw_feature_client_title (client_id, title), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tfd_partner_wizard_package_feature (package_id INT NOT NULL, feature_id INT NOT NULL, INDEX IDX_4A328504F44CABFF (package_id), INDEX IDX_4A32850460E4B879 (feature_id), PRIMARY KEY(package_id, feature_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tfd_partner_wizard_feature ADD CONSTRAINT FK_1B21A5DC19EB6921 FOREIGN KEY (client_id) REFERENCES tfd_partner_wizard_client (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tfd_partner_wizard_package_feature ADD CONSTRAINT FK_4A328504F44CABFF FOREIGN KEY (package_id) REFERENCES tfd_partner_wizard_package (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tfd_partner_wizard_package_feature ADD CONSTRAINT FK_4A32850460E4B879 FOREIGN KEY (feature_id) REFERENCES tfd_partner_wizard_feature (id) ON DELETE CASCADE');

        // Bestehende JSON-Features je Client einmalig anlegen. Reihenfolge = erstes Auftreten
        // (Paket-Priorität, Paket-ID, Position im Paket).
        $this->addSql(<<<'SQL'
            INSERT INTO tfd_partner_wizard_feature (client_id, title, priority, active)
            SELECT client_id, title, ROW_NUMBER() OVER (PARTITION BY client_id ORDER BY first_seen) * 10, 1
            FROM (
                SELECT p.client_id, TRIM(jt.title) AS title,
                       MIN(p.priority * 1000000 + p.id * 100 + jt.pos) AS first_seen
                FROM tfd_partner_wizard_package p,
                     JSON_TABLE(p.features, '$[*]' COLUMNS (pos FOR ORDINALITY, title VARCHAR(255) PATH '$')) jt
                WHERE TRIM(jt.title) <> ''
                GROUP BY p.client_id, TRIM(jt.title)
            ) src
            SQL);

        $this->addSql(<<<'SQL'
            INSERT IGNORE INTO tfd_partner_wizard_package_feature (package_id, feature_id)
            SELECT p.id, f.id
            FROM tfd_partner_wizard_package p,
                 JSON_TABLE(p.features, '$[*]' COLUMNS (title VARCHAR(255) PATH '$')) jt
            JOIN tfd_partner_wizard_feature f ON f.title = TRIM(jt.title)
            WHERE f.client_id = p.client_id
            SQL);

        $this->addSql('ALTER TABLE tfd_partner_wizard_package DROP features');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE tfd_partner_wizard_package ADD features JSON NOT NULL DEFAULT '[]'");
        $this->addSql(<<<'SQL'
            UPDATE tfd_partner_wizard_package p
            SET p.features = COALESCE((
                SELECT JSON_ARRAYAGG(f.title)
                FROM tfd_partner_wizard_package_feature pf
                JOIN tfd_partner_wizard_feature f ON f.id = pf.feature_id
                WHERE pf.package_id = p.id
                ORDER BY f.priority
            ), '[]')
            SQL);
        $this->addSql('ALTER TABLE tfd_partner_wizard_package_feature DROP FOREIGN KEY FK_4A328504F44CABFF');
        $this->addSql('ALTER TABLE tfd_partner_wizard_package_feature DROP FOREIGN KEY FK_4A32850460E4B879');
        $this->addSql('ALTER TABLE tfd_partner_wizard_feature DROP FOREIGN KEY FK_1B21A5DC19EB6921');
        $this->addSql('DROP TABLE tfd_partner_wizard_package_feature');
        $this->addSql('DROP TABLE tfd_partner_wizard_feature');
    }
}
