<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207142203 extends AbstractMigration
{
    public function getDescription(): string
    {
        return "Nom de l'avocat lorsque la référence bancaire est le compte CARPA de l'avocat du requérant";
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE references_bancaires ADD nom_avocat VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE references_bancaires DROP nom_avocat');
    }
}
