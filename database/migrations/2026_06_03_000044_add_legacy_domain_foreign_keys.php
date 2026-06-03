<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $constraintExists = DB::table('information_schema.table_constraints')
            ->whereRaw('table_schema = database()')
            ->where('constraint_name', 'app_notifications_user_id_foreign')
            ->exists();

        if ($constraintExists) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::unprepared(<<<'SQL'
ALTER TABLE `app_notifications`
  ADD CONSTRAINT `app_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `cafe_places`
  ADD CONSTRAINT `fk_cafe_places_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE SET NULL;

ALTER TABLE `catering_package_categories`
  ADD CONSTRAINT `fk_catering_package_categories_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_catering_package_categories_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE SET NULL;

ALTER TABLE `catering_places`
  ADD CONSTRAINT `fk_catering_places_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE SET NULL;

ALTER TABLE `catering_subscription_items`
  ADD CONSTRAINT `catering_subscription_items_ibfk_1` FOREIGN KEY (`subscription_id`) REFERENCES `catering_subscriptions` (`id`) ON DELETE CASCADE;

ALTER TABLE `facilities`
  ADD CONSTRAINT `fk_facilities_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `kos_facilities`
  ADD CONSTRAINT `kos_facilities_ibfk_1` FOREIGN KEY (`kos_id`) REFERENCES `kos_listings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kos_facilities_ibfk_2` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE;

ALTER TABLE `kos_images`
  ADD CONSTRAINT `kos_images_ibfk_1` FOREIGN KEY (`kos_id`) REFERENCES `kos_listings` (`id`) ON DELETE CASCADE;

ALTER TABLE `kos_listings`
  ADD CONSTRAINT `kos_listings_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `kos_rooms`
  ADD CONSTRAINT `kos_rooms_ibfk_1` FOREIGN KEY (`kos_id`) REFERENCES `kos_listings` (`id`) ON DELETE CASCADE;

ALTER TABLE `laundry_places`
  ADD CONSTRAINT `fk_laundry_places_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE SET NULL;

ALTER TABLE `merchants`
  ADD CONSTRAINT `fk_merchants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `merchant_reviews`
  ADD CONSTRAINT `fk_merchant_reviews_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_merchant_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_merchant_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `orders`
  ADD CONSTRAINT `orders_merchant_id_foreign` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `payment_history`
  ADD CONSTRAINT `payment_history_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `room_registrations` (`id`) ON DELETE CASCADE;

ALTER TABLE `products`
  ADD CONSTRAINT `products_merchant_id_foreign` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE;

ALTER TABLE `registration_documents`
  ADD CONSTRAINT `registration_documents_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `room_registrations` (`id`) ON DELETE CASCADE;

ALTER TABLE `room_facilities`
  ADD CONSTRAINT `fk_room_facilities_facility` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_room_facilities_room` FOREIGN KEY (`room_id`) REFERENCES `kos_rooms` (`id`) ON DELETE CASCADE;

ALTER TABLE `room_registrations`
  ADD CONSTRAINT `room_registrations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `room_registrations_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `kos_rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `room_registrations_ibfk_3` FOREIGN KEY (`kos_id`) REFERENCES `kos_listings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `room_registrations_ibfk_4` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `service_order_items`
  ADD CONSTRAINT `service_order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `service_orders` (`id`) ON DELETE CASCADE;
SQL);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        // Foreign keys are dropped together with their tables on rollback.
    }
};

