<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar sistem yang tergabung di YOS (Tooling, Machine Activity, Safety Patrol, ...).
     * Kunci rahasia tiap modul TIDAK di sini, melainkan di .env: SSO_SECRET_<CODE> & API_KEY_<CODE>.
     */
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique()->comment('Kode huruf besar, mis. TOOLING → SSO_SECRET_TOOLING');
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->string('app_url', 255)->comment('Alamat web modul tanpa garis miring di akhir');
            $table->string('sso_path', 255)->default('/sso#tiket={tiket}');
            $table->string('dashboard_path', 255)->nullable()->comment('Kosong = modul tidak punya API ringkasan');
            $table->string('icon', 40)->default('LayoutGrid');
            $table->string('color', 20)->default('blue');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Modul mana saja yang boleh dibuka user (admin selalu boleh semua).
        Schema::create('module_user', function (Blueprint $table) {
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['module_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_user');
        Schema::dropIfExists('modules');
    }
};
