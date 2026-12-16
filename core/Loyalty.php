<?php
/**
 * ABAppointments - Loyalty Discounts
 *
 * Rule: when a customer reaches N non-cancelled appointments within a rolling
 * window of M months, the provider (and admin) are notified by email that this
 * customer now qualifies for a discount - the customer is never told automatically,
 * and the discount itself is applied manually by the provider on-site.
 */
class Loyalty {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Check whether the given appointment just made its customer cross the
     * loyalty threshold, and if so, record it and notify the provider/admin.
     * Safe to call on every appointment creation - it is a no-op otherwise.
     */
    public function checkAndGrant(int $appointmentId): void {
        if (!ab_feature_enabled('loyalty')) return;

        $threshold = (int) Settings::get('loyalty_appointments_threshold', '6');
        $periodMonths = (int) Settings::get('loyalty_period_months', '12');
        $discountPercent = (float) Settings::get('loyalty_discount_percent', '10');
        if ($threshold <= 0 || $periodMonths <= 0 || $discountPercent <= 0) return;

        $appointment = $this->db->fetchOne(
            "SELECT a.*, c.first_name as customer_first_name, c.last_name as customer_last_name,
                    c.email as customer_email,
                    u.first_name as provider_first_name, u.last_name as provider_last_name,
                    u.email as provider_email
             FROM ab_appointments a
             JOIN ab_customers c ON a.customer_id = c.id
             JOIN ab_users u ON a.provider_id = u.id
             WHERE a.id = ?",
            [$appointmentId]
        );
        if (!$appointment) return;

        $windowStart = date('Y-m-d H:i:s', strtotime($appointment['start_datetime'] . " -{$periodMonths} months"));

        $countBefore = (int) $this->db->fetchOne(
            "SELECT COUNT(*) as n FROM ab_appointments
             WHERE customer_id = ? AND id != ? AND status != 'cancelled'
               AND start_datetime BETWEEN ? AND ?",
            [$appointment['customer_id'], $appointmentId, $windowStart, $appointment['start_datetime']]
        )['n'];

        // This appointment itself only counts toward the total if it isn't cancelled
        $countAfter = $appointment['status'] !== 'cancelled' ? $countBefore + 1 : $countBefore;

        // Only fire the instant this crossing happens, not on every appointment
        // while the customer stays above the threshold.
        if ($countBefore >= $threshold || $countAfter < $threshold) return;

        $this->db->insert('ab_loyalty_discounts', [
            'customer_id' => $appointment['customer_id'],
            'provider_id' => $appointment['provider_id'],
            'appointment_id' => $appointmentId,
            'appointments_count' => $countAfter,
            'period_months' => $periodMonths,
            'discount_percent' => $discountPercent,
        ]);

        $this->notifyProvider($appointment, $countAfter, $periodMonths, $discountPercent);
    }

    private function notifyProvider(array $appointment, int $appointmentsCount, int $periodMonths, float $discountPercent): void {
        $mailer = new Mailer();
        $customerName = $appointment['customer_first_name'] . ' ' . $appointment['customer_last_name'];
        $vars = [
            'customer_name' => $customerName,
            'customer_email' => $appointment['customer_email'],
            'appointments_count' => $appointmentsCount,
            'period_months' => $periodMonths,
            'discount_percent' => rtrim(rtrim(number_format($discountPercent, 2, ',', ' '), '0'), ','),
            'appointment_date' => ab_format_date($appointment['start_datetime']),
            'admin_url' => ab_url('admin/index.php?page=loyalty'),
            'business_name' => ab_setting('business_name'),
        ];

        $adminEmail = ab_setting('business_email');
        if ($adminEmail) {
            $mailer->sendTemplate('loyalty_discount_provider', $adminEmail, $vars);
        }

        $providerEmail = $appointment['provider_email'] ?? '';
        if ($providerEmail && $providerEmail !== $adminEmail) {
            $mailer->sendTemplate('loyalty_discount_provider', $providerEmail, $vars);
        }
    }

    /**
     * Full discount history, optionally restricted to one provider (for a non-admin account).
     */
    public function getHistory(?int $providerId = null): array {
        $sql = "SELECT d.*, c.first_name as customer_first_name, c.last_name as customer_last_name, c.email as customer_email,
                       u.first_name as provider_first_name, u.last_name as provider_last_name,
                       a.start_datetime as appointment_start_datetime
                FROM ab_loyalty_discounts d
                JOIN ab_customers c ON d.customer_id = c.id
                JOIN ab_users u ON d.provider_id = u.id
                JOIN ab_appointments a ON d.appointment_id = a.id";
        $params = [];
        if ($providerId) {
            $sql .= " WHERE d.provider_id = ?";
            $params[] = $providerId;
        }
        $sql .= " ORDER BY d.granted_at DESC";
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Count discounts the given account hasn't looked at yet (sidebar badge).
     */
    public function countUnseen(bool $isAdmin, int $providerId): int {
        $sql = "SELECT COUNT(*) as n FROM ab_loyalty_discounts WHERE seen_at IS NULL";
        $params = [];
        if (!$isAdmin) {
            $sql .= " AND provider_id = ?";
            $params[] = $providerId;
        }
        return (int) $this->db->fetchOne($sql, $params)['n'];
    }

    /**
     * Mark every discount visible to this account as seen (called when the
     * loyalty history page is opened).
     */
    public function markSeen(bool $isAdmin, int $providerId): void {
        if ($isAdmin) {
            $this->db->query("UPDATE ab_loyalty_discounts SET seen_at = NOW() WHERE seen_at IS NULL");
        } else {
            $this->db->update('ab_loyalty_discounts', ['seen_at' => date('Y-m-d H:i:s')], 'provider_id = ? AND seen_at IS NULL', [$providerId]);
        }
    }
}
