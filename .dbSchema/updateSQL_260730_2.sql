-- 2026-07-30 #2
-- 기존 schedule_tasks 테이블에 누락 컬럼 보완
-- 이미 있는 컬럼이면 해당 줄만 건너뛰세요 (Duplicate column 오류).
-- 앱의 migrate_schedule_tasks_table() 이 동일 작업을 자동 수행합니다.

ALTER TABLE `schedule_tasks` ADD COLUMN `phase` VARCHAR(100) NOT NULL DEFAULT '';
ALTER TABLE `schedule_tasks` ADD COLUMN `detail` VARCHAR(300) DEFAULT NULL;
ALTER TABLE `schedule_tasks` ADD COLUMN `color` VARCHAR(7) DEFAULT NULL;
ALTER TABLE `schedule_tasks` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0;
ALTER TABLE `schedule_tasks` ADD COLUMN `created_by` INT UNSIGNED DEFAULT NULL;
ALTER TABLE `schedule_tasks` ADD COLUMN `updated_by` INT UNSIGNED DEFAULT NULL;
ALTER TABLE `schedule_tasks` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE `schedule_tasks` ADD COLUMN `updated_at` DATETIME NULL;
