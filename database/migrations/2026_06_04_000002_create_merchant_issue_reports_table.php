<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('merchant_issue_reports')) {
            return;
        }

        Schema::create('merchant_issue_reports', function (Blueprint $table): void {
            $table->string('id', 36)->primary();
            $table->string('user_id', 36)->nullable()->index();
            $table->string('user_name')->nullable();
            $table->string('user_email')->nullable()->index();
            $table->string('order_id', 36)->nullable()->index();
            $table->string('order_code', 60)->nullable()->index();
            $table->string('merchant_id', 36)->nullable()->index();
            $table->string('merchant_name')->nullable();
            $table->string('service_type', 30)->index();
            $table->string('service_name')->nullable();
            $table->text('reason');
            $table->longText('photo_url')->nullable();
            $table->longText('photo_urls')->nullable();
            $table->string('status', 30)->default('open')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_issue_reports');
    }
};
