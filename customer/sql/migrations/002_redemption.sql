USE customer;
-- Phase 2 migration: idempotent index creation.
SET @exists=(SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='points_ledger' AND index_name='uq_points_ledger_code_redeem');
SET @sql=IF(@exists=0,'ALTER TABLE points_ledger ADD UNIQUE INDEX uq_points_ledger_code_redeem(reason,ref_id)','SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
