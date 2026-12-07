<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Akun karyawan YOS. Login memakai NIK + password.
     * NIK di sini harus sama persis dengan kolom `nik` di tiap modul agar SSO bisa mencocokkan akun.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 30)->unique()->comment('NIK karyawan = kunci SSO ke semua modul');
            $table->string('name', 120);
            $table->string('email', 150)->nullable()->unique();
            $table->string('department', 100)->nullable()->comment('Departemen / bagian, mis. Production');
            $table->string('role', 20)->default('user')->comment('admin | user');
            $table->string('status', 20)->default('active')->index()->comment('active | disabled');
            $table->string('password');
            $table->boolean('must_change_password')->default(false)
                ->comment('true setelah admin membuat akun / reset password → wajib ganti saat login');
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
