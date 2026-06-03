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

        if (Schema::hasTable('orders')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS `orders` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` varchar(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `merchant_id` varchar(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_harga` decimal(14,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','accepted','processing','delivered','done') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `service_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delivery_address` text COLLATE utf8mb4_unicode_ci,
  `estimated_time` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_method` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT 'waiting_payment',
  `customer_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_phone` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `delivery_latitude` decimal(10,8) DEFAULT NULL,
  `delivery_longitude` decimal(11,8) DEFAULT NULL,
  `midtrans_order_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `subscription_days` int DEFAULT NULL,
  `subscription_start_date` date DEFAULT NULL,
  `subscription_end_date` date DEFAULT NULL,
  `subscription_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subscription_activated_at` datetime DEFAULT NULL,
  `cancellation_requested_at` datetime DEFAULT NULL,
  `cancellation_window_until` datetime DEFAULT NULL,
  `promo_id` bigint UNSIGNED DEFAULT NULL,
  `promo_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `promo_discount_amount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `subtotal_amount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `laundry_weight_kg` decimal(10,2) DEFAULT NULL,
  `estimated_finish_at` datetime DEFAULT NULL,
  `extension_parent_order_id` bigint UNSIGNED DEFAULT NULL,
  `extension_days` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `orders_user_id_foreign` (`user_id`),
  ADD KEY `orders_merchant_id_foreign` (`merchant_id`),
  ADD KEY `idx_orders_merchant_status_payment` (`merchant_id`,`status`,`payment_status`,`created_at`),
  ADD KEY `idx_orders_merchant_service_subs` (`merchant_id`,`service_type`,`subscription_start_date`,`subscription_end_date`),
  ADD KEY `idx_orders_user_service_status_payment` (`user_id`,`service_type`,`status`,`payment_status`),
  ADD KEY `idx_orders_extension_status` (`extension_parent_order_id`,`status`),
  ADD KEY `idx_orders_midtrans` (`midtrans_order_id`),
  ADD KEY `idx_orders_merchant_updated` (`merchant_id`,`updated_at`,`id`),
  ADD KEY `idx_orders_user_updated` (`user_id`,`updated_at`,`id`);

ALTER TABLE `orders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;
SQL);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasTable('orders')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Schema::dropIfExists('orders');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};

