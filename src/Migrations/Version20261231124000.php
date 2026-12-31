<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231124000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow answer_statistics without a search time, for a failed search';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE answer_statistics ALTER search_ms DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM answer_statistics WHERE search_ms IS NULL');
        $this->addSql('ALTER TABLE answer_statistics ALTER search_ms SET NOT NULL');
    }
}
