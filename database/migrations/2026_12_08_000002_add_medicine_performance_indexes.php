<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->index('generic_id', 'idx_medicines_generic_id');
            $table->index('company_id', 'idx_medicines_company_id');
            $table->index(['is_published', 'generic_id', 'unit_price'], 'idx_medicines_pub_generic_price');
            $table->index(['is_published', 'brand_name'], 'idx_medicines_pub_brand');
            $table->index(['is_published', 'price_status'], 'idx_medicines_pub_price_status');
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropIndex('idx_medicines_generic_id');
            $table->dropIndex('idx_medicines_company_id');
            $table->dropIndex('idx_medicines_pub_generic_price');
            $table->dropIndex('idx_medicines_pub_brand');
            $table->dropIndex('idx_medicines_pub_price_status');
        });
    }
};
