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

        if (Schema::hasTable('products')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS `products` (
  `id` bigint UNSIGNED NOT NULL,
  `merchant_id` varchar(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_produk` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga` decimal(14,2) NOT NULL,
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_url` longtext COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `service_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price_20_days` decimal(14,2) DEFAULT NULL,
  `laundry_estimate_id` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catering_package_category_id` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `package_delivery_type` enum('full_day','weekday') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pricing_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'per_kg',
  `duration_value` int DEFAULT NULL,
  `duration_unit` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 'day',
  `meal_delivery_count` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `delivery_time_1` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT '07:00',
  `delivery_time_2` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `products_merchant_id_foreign` (`merchant_id`),
  ADD KEY `idx_products_merchant_active_updated` (`merchant_id`,`is_active`,`updated_at`,`id`);

ALTER TABLE `products`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;
SQL);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasTable('products')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Schema::dropIfExists('products');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};

