CREATE TABLE IF NOT EXISTS service_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  sender_id BIGINT UNSIGNED NULL,
  body TEXT NOT NULL,
  is_system BOOLEAN NOT NULL DEFAULT FALSE,
  read_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_service_message_order(order_id,id),
  INDEX idx_service_message_unread(order_id,read_at),
  CONSTRAINT fk_service_message_order FOREIGN KEY(order_id) REFERENCES service_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_service_message_sender FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
