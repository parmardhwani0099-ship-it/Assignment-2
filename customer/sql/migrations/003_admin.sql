USE customer;
-- Phase 3 adds audit details and fulfillment timestamps without dropping tables.
SET @exists=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='reward_codes' AND column_name='void_reason');
SET @sql=IF(@exists=0,'ALTER TABLE reward_codes ADD COLUMN void_reason VARCHAR(255) NULL AFTER status','SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @exists=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='redemptions' AND column_name='fulfilled_at');
SET @sql=IF(@exists=0,'ALTER TABLE redemptions ADD COLUMN fulfilled_at TIMESTAMP NULL DEFAULT NULL AFTER created_at','SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @exists=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='redemptions' AND column_name='updated_at');
SET @sql=IF(@exists=0,'ALTER TABLE redemptions ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL AFTER fulfilled_at','SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
