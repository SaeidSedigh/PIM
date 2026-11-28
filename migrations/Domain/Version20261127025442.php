<?php

declare(strict_types=1);

namespace DoctrineMigrations\Domain;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261127025442 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_tokens (token_id BIGINT AUTO_INCREMENT NOT NULL, jti VARCHAR(36) NOT NULL, token_name VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, revoked_at DATETIME DEFAULT NULL, last_used_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, owning_workstation_id BIGINT NOT NULL, user_id INT NOT NULL, INDEX idx_api_tokens_ws (owning_workstation_id), INDEX idx_api_tokens_revoked (revoked_at), UNIQUE INDEX uniq_api_tokens_jti (jti), INDEX IDX_2CAD560EA76ED395 (user_id), PRIMARY KEY (token_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_tokens ADD CONSTRAINT FK_2CAD560E537DBC4F FOREIGN KEY (owning_workstation_id) REFERENCES workstations (workstation_id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE api_tokens ADD CONSTRAINT FK_2CAD560EA76ED395 FOREIGN KEY (user_id) REFERENCES workstation_user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_tokens DROP FOREIGN KEY FK_2CAD560E537DBC4F');
        $this->addSql('ALTER TABLE api_tokens DROP FOREIGN KEY FK_2CAD560EA76ED395');
        $this->addSql('DROP TABLE api_tokens');
    }
}
