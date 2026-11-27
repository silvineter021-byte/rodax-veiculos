CREATE TABLE admin_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  legacy_action_id BIGINT UNSIGNED NULL UNIQUE,
  actor_id BIGINT UNSIGNED NULL,
  target_user_id BIGINT UNSIGNED NULL,
  vehicle_id BIGINT UNSIGNED NULL,
  report_id BIGINT UNSIGNED NULL,
  action VARCHAR(40) NOT NULL,
  reason VARCHAR(1000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_log_actor_time(actor_id,created_at),
  INDEX idx_admin_log_action_time(action,created_at),
  INDEX idx_admin_log_vehicle_time(vehicle_id,created_at),
  INDEX idx_admin_log_report_time(report_id,created_at)
) ENGINE=InnoDB;

INSERT INTO admin_logs(legacy_action_id,actor_id,target_user_id,vehicle_id,report_id,action,reason,created_at)
SELECT id,actor_id,target_user_id,vehicle_id,report_id,action,reason,created_at
FROM moderation_actions
ON DUPLICATE KEY UPDATE legacy_action_id=VALUES(legacy_action_id);

DELIMITER //
CREATE TRIGGER admin_logs_no_update BEFORE UPDATE ON admin_logs FOR EACH ROW
BEGIN
  IF COALESCE(@rodax_test_allow_audit_cleanup,0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='O histórico administrativo é somente de inclusão.';
  END IF;
END//
CREATE TRIGGER admin_logs_no_delete BEFORE DELETE ON admin_logs FOR EACH ROW
BEGIN
  IF COALESCE(@rodax_test_allow_audit_cleanup,0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='O histórico administrativo é somente de inclusão.';
  END IF;
END//
DELIMITER ;
