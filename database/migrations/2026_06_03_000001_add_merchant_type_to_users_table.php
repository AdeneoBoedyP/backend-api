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
            if (! Schema::hasColumn('users', 'owner_verification_status')) {
                $table->string('owner_verification_status', 20)->default('draft')->after('merchant_type')->index();
            }
            if (! Schema::hasColumn('users', 'owner_verification_submitted_at')) {
                $table->timestamp('owner_verification_submitted_at')->nullable()->after('owner_verification_status');
            }
            if (! Schema::hasColumn('users', 'owner_verification_verified_at')) {
                $table->timestamp('owner_verification_verified_at')->nullable()->after('owner_verification_submitted_at');
            }
            if (! Schema::hasColumn('users', 'owner_verification_verified_by')) {
                $table->string('owner_verification_verified_by', 36)->nullable()->after('owner_verification_verified_at')->index();
            }
            if (! Schema::hasColumn('users', 'owner_verification_rejection_reason')) {
                $table->text('owner_verification_rejection_reason')->nullable()->after('owner_verification_verified_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'merchant_type')) {
                $table->dropColumn('merchant_type');
            }
            if (Schema::hasColumn('users', 'owner_verification_rejection_reason')) {
                $table->dropColumn('owner_verification_rejection_reason');
            }
            if (Schema::hasColumn('users', 'owner_verification_verified_by')) {
                $table->dropColumn('owner_verification_verified_by');
            }
            if (Schema::hasColumn('users', 'owner_verification_verified_at')) {
                $table->dropColumn('owner_verification_verified_at');
            }
            if (Schema::hasColumn('users', 'owner_verification_submitted_at')) {
                $table->dropColumn('owner_verification_submitted_at');
            }
            if (Schema::hasColumn('users', 'owner_verification_status')) {
                $table->dropColumn('owner_verification_status');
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
