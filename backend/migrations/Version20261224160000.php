<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Personne : téléphone fixe et indicatif téléphonique (facultatifs)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE personnes ADD telephone_fixe VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE personnes ADD indicatif_telephone VARCHAR(8) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE personnes DROP telephone_fixe');
        $this->addSql('ALTER TABLE personnes DROP indicatif_telephone');
    }
}
