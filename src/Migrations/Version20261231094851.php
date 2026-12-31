<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231094851 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Table app_user';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE app_user (password VARCHAR(255) NOT NULL, id UUID NOT NULL, email VARCHAR(255) NOT NULL, role VARCHAR(255) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_88BDF3E9E7927C74 ON app_user (email)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE app_user');
    }
}
