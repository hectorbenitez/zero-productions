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
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('tiktok_url')->nullable()->after('youtube_url');
            $table->string('spotify_url')->nullable()->after('tiktok_url');
            $table->text('about_text')->nullable()->after('hero_subtitle');
            $table->string('seo_description', 300)->nullable()->after('about_text');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['tiktok_url', 'spotify_url', 'about_text', 'seo_description']);
        });
    }
};
