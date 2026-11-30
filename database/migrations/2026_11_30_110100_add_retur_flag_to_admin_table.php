<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->string('retur', 1)->default('N')->after('distribusi');
        });

        DB::table('admin')->whereIn('akses_level', ['pemilik', 'apoteker'])->update(['retur' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('retur');
        });
    }
};
