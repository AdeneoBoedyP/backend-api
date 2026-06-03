<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasTable('catering_delivery_logs')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS `catering_delivery_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `merchant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `delivery_date` date NOT NULL,
  `slot_number` tinyint UNSIGNED NOT NULL,
  `scheduled_time` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','delivered') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `delivered_at` datetime DEFAULT NULL,
  `delivery_note` text COLLATE utf8mb4_unicode_ci,
  `delivery_photo_url` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `catering_delivery_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_catering_delivery_slot` (`order_id`,`delivery_date`,`slot_number`),
  ADD KEY `idx_catering_delivery_merchant_date` (`merchant_id`,`delivery_date`),
  ADD KEY `idx_catering_delivery_order_date` (`order_id`,`delivery_date`),
  ADD KEY `idx_catering_delivery_status` (`status`),
  ADD KEY `idx_delivery_merchant_date_status` (`merchant_id`,`delivery_date`,`status`),
  ADD KEY `idx_delivery_order_date_status` (`order_id`,`delivery_date`,`status`);

ALTER TABLE `catering_delivery_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=230;
SQL);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasTable('catering_delivery_logs')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Schema::dropIfExists('catering_delivery_logs');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};

