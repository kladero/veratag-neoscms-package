<?php

declare(strict_types=1);

namespace Neos\Flow\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261123000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create dedicated vera[tag] synchronization and settings tables.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE veratag_settings (id TINYINT UNSIGNED NOT NULL PRIMARY KEY, pull_key LONGTEXT NULL, push_secret LONGTEXT NULL, push_enabled TINYINT(1) NOT NULL, push_endpoint TEXT NULL, verification_token VARCHAR(191) NULL, connected_once TINYINT(1) NOT NULL, next_pull_at DATETIME NULL, next_render_at DATETIME NULL, heartbeat_at DATETIME NULL, authorization_at DATETIME NULL, pull_status LONGTEXT NULL, channel_details LONGTEXT NULL, CHECK (id = 1)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_batches (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, fetched_at DATETIME NOT NULL, received_content_count INT UNSIGNED NOT NULL, payload_hash CHAR(64) NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_configurations (ref VARCHAR(191) NOT NULL PRIMARY KEY, name VARCHAR(191) NOT NULL, placement_refs LONGTEXT NOT NULL, slots LONGTEXT NOT NULL, issues LONGTEXT NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_placements (ref VARCHAR(191) NOT NULL PRIMARY KEY, name VARCHAR(191) NOT NULL, schema_name VARCHAR(191) NOT NULL, schema_version VARCHAR(64) NOT NULL, render_script_file_name VARCHAR(191) NOT NULL, render_script_version VARCHAR(64) NOT NULL, raw_params LONGTEXT NOT NULL, slot_bindings LONGTEXT NOT NULL, issues LONGTEXT NOT NULL, updated_at DATETIME NOT NULL, INDEX (render_script_file_name)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_text_templates (ref VARCHAR(191) NOT NULL PRIMARY KEY, name VARCHAR(191) NOT NULL, texts LONGTEXT NOT NULL, issues LONGTEXT NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_pages (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, disclosure_fetch_id BIGINT UNSIGNED NOT NULL, page_url LONGTEXT NOT NULL, page_url_hash CHAR(64) NOT NULL, UNIQUE KEY page_url_unique (page_url_hash), FOREIGN KEY (disclosure_fetch_id) REFERENCES veratag_batches(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_content_items (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, page_id BIGINT UNSIGNED NOT NULL, content_id VARCHAR(191) NOT NULL, content_type VARCHAR(64) NOT NULL, content_html_tag VARCHAR(64) NOT NULL, content_display LONGTEXT NOT NULL, is_disclosed TINYINT(1) NULL, disclosure_type VARCHAR(191) NULL, configuration_ref VARCHAR(191) NULL, issues LONGTEXT NOT NULL, UNIQUE KEY page_content_unique (page_id,content_id), INDEX (configuration_ref), INDEX (content_type), INDEX (disclosure_type), FOREIGN KEY (page_id) REFERENCES veratag_pages(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_content_item_issues (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, content_item_id BIGINT UNSIGNED NOT NULL, backend_id BIGINT NULL, reason VARCHAR(191) NOT NULL, impact VARCHAR(32) NOT NULL, message LONGTEXT NOT NULL, detected_at DATETIME NULL, INDEX (impact), FOREIGN KEY (content_item_id) REFERENCES veratag_content_items(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_render_scripts (file_name VARCHAR(191) NOT NULL PRIMARY KEY, script_version VARCHAR(64) NOT NULL, content_hash CHAR(64) NOT NULL, downloaded_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_render_script_fetch_statuses (file_name VARCHAR(191) NOT NULL PRIMARY KEY, required_version VARCHAR(64) NOT NULL, ok TINYINT(1) NOT NULL, http_response_code INT NOT NULL, http_status_text VARCHAR(191) NOT NULL, status_source VARCHAR(64) NOT NULL, message LONGTEXT NOT NULL, last_fetch_at DATETIME NOT NULL, http_call_made TINYINT(1) NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("CREATE TABLE veratag_push_received_log (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, received_at DATETIME NOT NULL, instruction VARCHAR(64) NOT NULL, ref_value VARCHAR(191) NULL, applied_successfully TINYINT(1) NOT NULL, error_message LONGTEXT NULL, INDEX (received_at), INDEX (instruction)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->addSql("INSERT INTO veratag_settings (id, push_enabled, connected_once) VALUES (1,0,0)");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DROP TABLE veratag_push_received_log");
        $this->addSql("DROP TABLE veratag_render_script_fetch_statuses");
        $this->addSql("DROP TABLE veratag_render_scripts");
        $this->addSql("DROP TABLE veratag_content_item_issues");
        $this->addSql("DROP TABLE veratag_content_items");
        $this->addSql("DROP TABLE veratag_pages");
        $this->addSql("DROP TABLE veratag_text_templates");
        $this->addSql("DROP TABLE veratag_placements");
        $this->addSql("DROP TABLE veratag_configurations");
        $this->addSql("DROP TABLE veratag_batches");
        $this->addSql("DROP TABLE veratag_settings");
    }
}
