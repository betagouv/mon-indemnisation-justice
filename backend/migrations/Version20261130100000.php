<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'La référence bancaire est portée uniquement par la requête de signature : celle du dossier en est déduite';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dossiers DROP CONSTRAINT FK_A38E22E46538FF7E');
        $this->addSql('DROP INDEX IDX_A38E22E46538FF7E');
        $this->addSql('ALTER TABLE dossiers DROP reference_bancaire_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dossiers ADD reference_bancaire_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE dossiers ADD CONSTRAINT FK_A38E22E46538FF7E FOREIGN KEY (reference_bancaire_id) REFERENCES references_bancaires (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_A38E22E46538FF7E ON dossiers (reference_bancaire_id)');
        // Restaure la référence de la dernière requête de signature signée de chaque dossier
        $this->addSql(<<<'SQL'
            UPDATE dossiers d SET reference_bancaire_id = (
                SELECT s.reference_bancaire_id FROM signature_requetes_requerant s
                WHERE s.dossier_id = d.id AND s.date_signature IS NOT NULL
                ORDER BY s.date_creation DESC LIMIT 1
            )
            SQL);
    }
}
