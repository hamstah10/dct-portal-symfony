<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261104150000 extends AbstractMigration
{
    private const METHODE_TABLE = 'tx_chiptuningdatabase_domain_model_toolmethode';

    /** Verbindungstabellen mit Fremdschlüssel auf die Methode: Tabelle => Spalte der Methode. */
    private const REFERENCES = [
        'tfd_ecu_tool_entry_methode_mm' => 'methode_id',
        'tfd_gearbox_tool_entry_methode_mm' => 'methode_id',
        'tx_chiptuningdatabase_domain_model_ecu_toolmethode_mm' => 'uid_foreign',
        'tx_chiptuningdatabase_toolmethode_toolmanufacturer_mm' => 'uid_local',
        'tfd_tool_methode_mm' => 'methode_id',
    ];

    public function getDescription(): string
    {
        return 'Merge duplicate tool methods (same name, e.g. OBD and Bench) into the record with the most ECU assignments';
    }

    public function up(Schema $schema): void
    {
        $groups = $this->connection->fetchAllAssociative(
            'SELECT LOWER(TRIM(name)) AS n FROM '.self::METHODE_TABLE.' GROUP BY LOWER(TRIM(name)) HAVING COUNT(*) > 1'
        );

        foreach ($groups as $group) {
            $rows = $this->connection->fetchAllAssociative(
                'SELECT m.uid, (SELECT COUNT(*) FROM tfd_ecu_tool_entry_methode_mm e WHERE e.methode_id = m.uid)'
                .' + (SELECT COUNT(*) FROM tfd_gearbox_tool_entry_methode_mm g WHERE g.methode_id = m.uid)'
                .' + (SELECT COUNT(*) FROM tx_chiptuningdatabase_domain_model_ecu_toolmethode_mm l WHERE l.uid_foreign = m.uid) AS uses'
                .' FROM '.self::METHODE_TABLE.' m WHERE LOWER(TRIM(m.name)) = ? ORDER BY uses DESC, m.uid ASC',
                [$group['n']]
            );
            $winner = (int) $rows[0]['uid'];

            foreach (array_slice($rows, 1) as $loser) {
                $loserId = (int) $loser['uid'];
                foreach (self::REFERENCES as $table => $column) {
                    // Zeilen, die der Gewinner schon hat, bleiben beim Umhängen stehen (IGNORE) und werden danach gelöscht.
                    $this->addSql(sprintf('UPDATE IGNORE %1$s SET %2$s = %3$d WHERE %2$s = %4$d', $table, $column, $winner, $loserId));
                    $this->addSql(sprintf('DELETE FROM %1$s WHERE %2$s = %3$d', $table, $column, $loserId));
                }
                $this->addSql(sprintf('DELETE FROM %s WHERE uid = %d', self::METHODE_TABLE, $loserId));
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Zusammengeführte Methoden und ihre Zuordnungen lassen sich nicht wiederherstellen; Sicherung: var/backup/toolmethode-before-merge-20261104.sql');
    }
}
