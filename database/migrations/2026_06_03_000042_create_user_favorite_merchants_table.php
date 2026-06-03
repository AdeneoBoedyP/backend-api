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

        if (Schema::hasTable('user_favorite_merchants')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS `user_favorite_merchants` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `merchant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `merchant_type` enum('laundry','catering') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `user_favorite_merchants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_favorite_merchant` (`user_id`,`merchant_id`,`merchant_type`),
  ADD KEY `idx_user_favorite_merchants_user` (`user_id`),
  ADD KEY `idx_user_favorite_merchants_merchant` (`merchant_id`),
  ADD KEY `idx_user_favorite_merchants_type` (`merchant_type`);

ALTER TABLE `user_favorite_merchants`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
SQL);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasTable('user_favorite_merchants')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Schema::dropIfExists('user_favorite_merchants');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};

