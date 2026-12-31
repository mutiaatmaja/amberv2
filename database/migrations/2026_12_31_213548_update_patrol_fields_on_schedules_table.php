<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom jam patroli lama yang tidak lagi dipakai.
     *
     * @var list<string>
     */
    private const LEGACY_COLUMNS = [
        'patrol_a_time',
        'patrol_b_time',
        'patrol_c_time',
        'patrol_1_a_time',
        'patrol_1_b_time',
        'patrol_1_c_time',
        'patrol_2_a_time',
        'patrol_2_b_time',
        'patrol_2_c_time',
    ];

    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->time('standby_3_time')->nullable()->after('standby_2_time');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(self::LEGACY_COLUMNS);
        });
    }

    /**
     * Kolom lama dikembalikan sebagai nullable; isinya tidak dapat dipulihkan.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn('standby_3_time');

            foreach (self::LEGACY_COLUMNS as $column) {
                $table->time($column)->nullable();
            }
        });
    }
};
