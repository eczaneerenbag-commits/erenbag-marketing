<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Teklif talebinin hangi reklam ya da gönderiden geldiği (utm_source, utm_medium, utm_campaign, utm_content) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teklif_talepleri', function (Blueprint $table) {
            $table->json('kaynak')->nullable()->after('mesaj');
        });
    }

    public function down(): void
    {
        Schema::table('teklif_talepleri', function (Blueprint $table) {
            $table->dropColumn('kaynak');
        });
    }
};
