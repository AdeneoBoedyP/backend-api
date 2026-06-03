<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'phone_verified')) {
                $table->boolean('phone_verified')->default(false)->after('phone');
            }
            if (! Schema::hasColumn('users', 'default_address_id')) {
                $table->string('default_address_id', 36)->nullable()->after('longitude');
            }
            if (! Schema::hasColumn('users', 'ktp_photo')) {
                $table->longText('ktp_photo')->nullable()->after('photo_url');
            }
            if (! Schema::hasColumn('users', 'merchant_type')) {
                $table->string('merchant_type')->nullable()->after('role')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'merchant_type')) {
                $table->dropColumn('merchant_type');
            }
            if (Schema::hasColumn('users', 'ktp_photo')) {
                $table->dropColumn('ktp_photo');
            }
            if (Schema::hasColumn('users', 'default_address_id')) {
                $table->dropColumn('default_address_id');
            }
            if (Schema::hasColumn('users', 'phone_verified')) {
                $table->dropColumn('phone_verified');
            }
        });
    }
};
