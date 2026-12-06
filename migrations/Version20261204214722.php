<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261204214722 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Lot v1.1.0 - ticket #10 : statut, note personnelle et date de visionnage sur favorite';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE favorite ADD status VARCHAR(20) NOT NULL, ADD note VARCHAR(255) DEFAULT NULL, ADD watched_at DATETIME DEFAULT NULL');
        // Les favoris déjà enregistrés passent au statut « à voir »
        $this->addSql("UPDATE favorite SET status = 'a_voir' WHERE status = ''");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE favorite DROP status, DROP note, DROP watched_at');
    }
}
