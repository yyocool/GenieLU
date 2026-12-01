-- Label-UP latest schema snapshot (2026-11-30)
-- label_spec_backgrounds: 규격 SVG 편집 칸에 박아 두는 배경 이미지

CREATE TABLE IF NOT EXISTS `label_spec_backgrounds` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `spec_id` INT UNSIGNED NOT NULL,
    `slot_index` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `offset_x` DECIMAL(7,2) NOT NULL DEFAULT 0,
    `offset_y` DECIMAL(7,2) NOT NULL DEFAULT 0,
    `width_pct` DECIMAL(7,2) NOT NULL DEFAULT 100,
    `height_pct` DECIMAL(7,2) NOT NULL DEFAULT 100,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_label_spec_bg` (`spec_id`, `slot_index`),
    KEY `idx_label_spec_bg_spec` (`spec_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
