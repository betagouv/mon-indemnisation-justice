<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return "Retirer de la table avocats les colonnes qui ne sont plus portées par l'entité Avocat";
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE avocats DROP nom');
        $this->addSql('ALTER TABLE avocats DROP prenom');
        $this->addSql('ALTER TABLE avocats DROP raison_sociale');
        $this->addSql('ALTER TABLE avocats DROP email');
        $this->addSql('ALTER TABLE avocats DROP civilite');
        $this->addSql('ALTER TABLE avocats DROP telephone');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE avocats ADD nom VARCHAR(255) NOT NULL DEFAULT ''");
        $this->addSql('ALTER TABLE avocats ALTER nom DROP DEFAULT');
        $this->addSql("ALTER TABLE avocats ADD prenom VARCHAR(255) NOT NULL DEFAULT ''");
        $this->addSql('ALTER TABLE avocats ALTER prenom DROP DEFAULT');
        $this->addSql('ALTER TABLE avocats ADD raison_sociale VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE avocats ADD email VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE avocats ADD civilite VARCHAR(3) DEFAULT NULL');
        $this->addSql('ALTER TABLE avocats ADD telephone VARCHAR(255) DEFAULT NULL');
    }
}
