-- medication_schedules テーブルに食事との関係を追加
ALTER TABLE medication_schedules
ADD COLUMN meal_relation VARCHAR(20) NULL DEFAULT NULL
AFTER scheduled_time;
