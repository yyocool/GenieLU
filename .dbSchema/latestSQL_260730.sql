-- Label-UP latest schema snapshot (2026-07-30)
-- schedule_tasks: 대시보드 일정 간트 차트

CREATE TABLE IF NOT EXISTS `schedule_tasks` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` INT UNSIGNED NOT NULL,
    `phase` VARCHAR(100) NOT NULL DEFAULT '',
    `title` VARCHAR(200) NOT NULL,
    `detail` VARCHAR(300) DEFAULT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `progress` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `color` VARCHAR(7) DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `updated_by` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_schedule_tasks_project` (`project_id`, `sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
