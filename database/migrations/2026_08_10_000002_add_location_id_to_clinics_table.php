<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->foreignId('location_id')->nullable()->after('type')->constrained()->nullOnDelete();
        });

        DB::table('clinics')->select('id', 'location')->distinct()->get()
            ->pluck('location')
            ->unique()
            ->each(function (string $name) {
                $locationId = DB::table('locations')->insertGetId([
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('clinics')->where('location', $name)->update(['location_id' => $locationId]);
            });

        Schema::table('clinics', function (Blueprint $table) {
            $table->dropIndex(['location']);
            $table->dropColumn('location');
        });
    }

    public function down(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->string('location')->nullable()->after('type');
        });

        DB::table('clinics')->join('locations', 'clinics.location_id', '=', 'locations.id')
            ->update(['clinics.location' => DB::raw('locations.name')]);

        Schema::table('clinics', function (Blueprint $table) {
            $table->string('location')->nullable(false)->change();
            $table->index('location');
            $table->dropConstrainedForeignId('location_id');
        });
    }
};
