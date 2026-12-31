<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->boolean('limit_gps_radius')->default(false)->after('require_gps');
            $table->decimal('work_latitude', 10, 7)->nullable()->after('limit_gps_radius');
            $table->decimal('work_longitude', 10, 7)->nullable()->after('work_latitude');
            $table->unsignedSmallInteger('gps_radius_meters')->default(100)->after('work_longitude');
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn(['limit_gps_radius', 'work_latitude', 'work_longitude', 'gps_radius_meters']);
        });
    }
};
