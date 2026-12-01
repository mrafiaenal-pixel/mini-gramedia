<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subscription_package_books', function (Blueprint $table) {
            $table->dropForeign(['subscription_package_user_id']);

            // 2. Baru hapus kolomnya
            $table->dropColumn('subscription_package_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscription_package_books', function (Blueprint $table) {
            // 1. Buat ulang kolomnya (sesuaikan posisinya, misal after 'id')
            $table->foreignId('subscription_package_id')
                ->nullable() // jika sebelumnya boleh kosong
                ->after('id');

            // 2. Buat ulang foreign key constraint-nya
            $table->foreign('subscription_package_id')
                ->references('id')
                ->on('subscription_packages')
                ->onDelete('cascade'); // sesuaikan dengan aturan aslinya
        });
    }
};
