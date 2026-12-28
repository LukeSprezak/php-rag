<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228122616 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rozszerzenia vector i unaccent, konfiguracja polish_simple';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE EXTENSION vector');
        $this->addSql('CREATE EXTENSION unaccent');
        $this->addSql('CREATE TEXT SEARCH CONFIGURATION polish_simple (COPY = simple)');
        $this->addSql('ALTER TEXT SEARCH CONFIGURATION polish_simple ALTER MAPPING FOR hword, hword_part, word WITH unaccent, simple');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TEXT SEARCH CONFIGURATION polish_simple');
        $this->addSql('DROP EXTENSION unaccent');
        $this->addSql('DROP EXTENSION vector');
    }
}
