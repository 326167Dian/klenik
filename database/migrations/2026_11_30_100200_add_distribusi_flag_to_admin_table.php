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
            $table->string('distribusi', 1)->default('N')->after('tbmpbf');
        });

        DB::table('admin')->whereIn('akses_level', ['pemilik', 'apoteker'])->update(['distribusi' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('distribusi');
        });
    }
};
