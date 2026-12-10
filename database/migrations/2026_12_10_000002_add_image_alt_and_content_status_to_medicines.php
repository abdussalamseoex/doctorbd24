<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_generics', function (Blueprint $table) {
            if (!Schema::hasColumn('medicine_generics', 'image')) {
                $table->string('image', 500)->nullable()->after('og_image');
            }
            if (!Schema::hasColumn('medicine_generics', 'image_alt_en')) {
                $table->string('image_alt_en', 255)->nullable()->after('image');
            }
            if (!Schema::hasColumn('medicine_generics', 'image_alt_bn')) {
                $table->string('image_alt_bn', 255)->nullable()->after('image_alt_en');
            }
            if (!Schema::hasColumn('medicine_generics', 'content_status')) {
                $table->string('content_status', 30)->nullable()->after('image_alt_bn')->index();
            }
        });

        Schema::table('medicines', function (Blueprint $table) {
            if (!Schema::hasColumn('medicines', 'image_alt_en')) {
                $table->string('image_alt_en', 255)->nullable()->after('images');
            }
            if (!Schema::hasColumn('medicines', 'image_alt_bn')) {
                $table->string('image_alt_bn', 255)->nullable()->after('image_alt_en');
            }
            if (!Schema::hasColumn('medicines', 'content_status')) {
                $table->string('content_status', 30)->nullable()->after('image_alt_bn')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('medicine_generics', function (Blueprint $table) {
            $cols = array_filter(['image', 'image_alt_en', 'image_alt_bn', 'content_status'], fn ($c) => Schema::hasColumn('medicine_generics', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('medicines', function (Blueprint $table) {
            $cols = array_filter(['image_alt_en', 'image_alt_bn', 'content_status'], fn ($c) => Schema::hasColumn('medicines', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
