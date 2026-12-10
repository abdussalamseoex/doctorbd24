<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        // 1. medicine_generics: widen name, name_bn, slug for long multi-ingredient DGDA combinations
        DB::statement('ALTER TABLE `medicine_generics` MODIFY `name` VARCHAR(600) NOT NULL');
        DB::statement('ALTER TABLE `medicine_generics` MODIFY `name_bn` TEXT NULL');
        DB::statement('ALTER TABLE `medicine_generics` MODIFY `slug` VARCHAR(550) NOT NULL');

        // 2. medicine_bn_dictionaries: widen en_key, en_name, bn_name
        DB::statement('ALTER TABLE `medicine_bn_dictionaries` MODIFY `en_key` VARCHAR(600) NOT NULL');
        DB::statement('ALTER TABLE `medicine_bn_dictionaries` MODIFY `en_name` TEXT NOT NULL');
        DB::statement('ALTER TABLE `medicine_bn_dictionaries` MODIFY `bn_name` TEXT NOT NULL');

        // 3. medicines: widen generic_name_raw, generic_base_name, strength
        try {
            DB::statement('ALTER TABLE `medicines` DROP INDEX `medicines_generic_name_raw_index`');
        } catch (\Throwable $e) {
            // Index already dropped or named differently
        }
        DB::statement('ALTER TABLE `medicines` MODIFY `generic_name_raw` TEXT NULL');
        DB::statement('ALTER TABLE `medicines` MODIFY `generic_base_name` VARCHAR(600) NULL');
        DB::statement('ALTER TABLE `medicines` MODIFY `strength` VARCHAR(350) NULL');
    }

    public function down(): void
    {
        // Safe non-destructive down
    }
};
