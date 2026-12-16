CREATE TABLE IF NOT EXISTS `ab_loyalty_discounts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT UNSIGNED NOT NULL,
  `provider_id` INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED NOT NULL,
  `appointments_count` SMALLINT UNSIGNED NOT NULL,
  `period_months` SMALLINT UNSIGNED NOT NULL,
  `discount_percent` DECIMAL(5,2) NOT NULL,
  `granted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `seen_at` DATETIME NULL,
  FOREIGN KEY (`customer_id`) REFERENCES `ab_customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`provider_id`) REFERENCES `ab_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`appointment_id`) REFERENCES `ab_appointments`(`id`) ON DELETE CASCADE,
  INDEX `idx_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ab_settings` (`setting_key`, `setting_value`) VALUES
('feature_loyalty_enabled', '0'),
('loyalty_appointments_threshold', '6'),
('loyalty_period_months', '12'),
('loyalty_discount_percent', '10')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;

INSERT INTO `ab_email_templates` (`slug`, `name`, `subject`, `body`, `variables`) VALUES
('loyalty_discount_provider', 'Remise fidélité (prestataire)', '🎉 Client fidèle à récompenser - {customer_name}',
'<h2 style="color:#333;">🎉 Un client vient de passer un cap fidélité</h2>
<p><strong>{customer_name}</strong> vient de prendre son <strong>{appointments_count}e rendez-vous</strong> en {period_months} mois (le {appointment_date}).</p>
<p>Il/elle bénéficie donc d''une remise de <strong>{discount_percent}%</strong> à appliquer vous-même lors de son prochain passage (le client n''est pas informé automatiquement).</p>
<table style="width:100%;border-collapse:collapse;margin:15px 0;font-size:15px;">
<tr style="background:#f9f9f9;"><td style="padding:8px 12px;color:#666;width:40%;">Client</td><td style="padding:8px 12px;">{customer_name}</td></tr>
<tr><td style="padding:8px 12px;color:#666;">Email</td><td style="padding:8px 12px;">{customer_email}</td></tr>
<tr style="background:#f9f9f9;"><td style="padding:8px 12px;color:#666;">Rendez-vous sur la période</td><td style="padding:8px 12px;">{appointments_count}</td></tr>
<tr><td style="padding:8px 12px;color:#666;">Remise</td><td style="padding:8px 12px;font-weight:bold;">{discount_percent}%</td></tr>
</table>
<p><a href="{admin_url}" style="background:#e91e63;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;font-weight:bold;">Voir l''historique fidélité</a></p>
<p>Cordialement,<br>{business_name}</p>',
'["customer_name","customer_email","appointments_count","period_months","discount_percent","appointment_date","admin_url","business_name"]')
ON DUPLICATE KEY UPDATE `slug` = `slug`;
