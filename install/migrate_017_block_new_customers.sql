INSERT INTO `ab_settings` (`setting_key`, `setting_value`) VALUES
('block_new_customers_enabled', '0'),
('block_new_customers_message', 'Les nouvelles prises de rendez-vous en ligne ne sont pas disponibles pour le moment. Merci de nous contacter directement.')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;
