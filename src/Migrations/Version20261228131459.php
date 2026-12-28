<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228131459 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tabela chunks dla store z Symfony AI';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE chunks (
                id UUID NOT NULL,
                metadata JSONB NOT NULL,
                embedding vector(768) NOT NULL,
                PRIMARY KEY (id)
            )
            SQL);
        $this->addSql('CREATE INDEX chunks_embedding_idx ON chunks USING hnsw (embedding vector_cosine_ops)');
        $this->addSql("CREATE INDEX chunks_text_idx ON chunks USING gin (to_tsvector('polish_simple', metadata->>'_text'))");
        $this->addSql("CREATE INDEX chunks_document_id_idx ON chunks ((metadata->>'document_id'))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE chunks');
    }
}
