<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_payments', function (Blueprint $table): void {
            $table->longText('receipt_file_data')->nullable();
            $table->string('receipt_file_mime', 100)->nullable();
            $table->string('receipt_file_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('loan_payments', function (Blueprint $table): void {
            $table->dropColumn(['receipt_file_data', 'receipt_file_mime', 'receipt_file_name']);
        });
    }
};
