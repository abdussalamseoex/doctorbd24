<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->index(['generic_id', 'is_published', 'is_veterinary'], 'idx_med_gen_pub_vet');
            $table->index(['company_id', 'is_published', 'is_veterinary'], 'idx_med_comp_pub_vet');
            $table->index(['is_published', 'is_veterinary', 'brand_name'], 'idx_med_pub_vet_brand');
            $table->index(['category_id', 'is_published', 'is_veterinary'], 'idx_med_cat_pub_vet');
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropIndex('idx_med_gen_pub_vet');
            $table->dropIndex('idx_med_comp_pub_vet');
            $table->dropIndex('idx_med_pub_vet_brand');
            $table->dropIndex('idx_med_cat_pub_vet');
        });
    }
};
