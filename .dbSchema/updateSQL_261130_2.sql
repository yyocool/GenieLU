-- 규격 칸 배경의 위치·크기. 값은 그 칸 너비·높이에 대한 퍼센트.
-- offset_x, offset_y: 칸 왼쪽·위 기준. 0이면 칸에 붙고, 음수면 칸 밖으로 나간다.
-- width_pct, height_pct: 100이면 칸과 같은 크기다.
ALTER TABLE `label_spec_backgrounds`
    ADD COLUMN `offset_x` DECIMAL(7,2) NOT NULL DEFAULT 0 AFTER `image_path`,
    ADD COLUMN `offset_y` DECIMAL(7,2) NOT NULL DEFAULT 0 AFTER `offset_x`,
    ADD COLUMN `width_pct` DECIMAL(7,2) NOT NULL DEFAULT 100 AFTER `offset_y`,
    ADD COLUMN `height_pct` DECIMAL(7,2) NOT NULL DEFAULT 100 AFTER `width_pct`;
