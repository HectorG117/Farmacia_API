<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Proyecto final:
 *  - google_id        -> identificador del usuario en Google (inicio de sesión OAuth 2.0)
 *  - avatar_url       -> URL segura (https) de la imagen guardada en Cloudinary o de Google
 *  - avatar_public_id -> public_id de Cloudinary, necesario para reemplazar o borrar la imagen
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'google_id')) {
                $table->string('google_id', 64)->nullable()->unique()->after('email');
            }
            if (! Schema::hasColumn('users', 'avatar_url')) {
                $table->string('avatar_url', 500)->nullable()->after('password');
            }
            if (! Schema::hasColumn('users', 'avatar_public_id')) {
                $table->string('avatar_public_id', 255)->nullable()->after('avatar_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'avatar_url', 'avatar_public_id']);
        });
    }
};
