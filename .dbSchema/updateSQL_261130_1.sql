-- 규격 SVG 칸 배경. 같은 규격의 같은 칸에는 그림이 하나만 있다.
CREATE TABLE IF NOT EXISTS `label_spec_backgrounds` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `spec_id` INT UNSIGNED NOT NULL,
    `slot_index` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_label_spec_bg` (`spec_id`, `slot_index`),
    KEY `idx_label_spec_bg_spec` (`spec_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
