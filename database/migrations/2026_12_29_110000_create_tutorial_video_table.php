<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link video YouTube untuk setiap tahap di halaman tutorial.
 * Satu tahap = satu video. Diisi pemilik lewat /inventory/tutorial/video.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutorial_video', function (Blueprint $table) {
            $table->increments('id_video');
            $table->string('halaman', 30);          // inventory | rawat-jalan
            $table->string('tahap', 50);            // id bagian di halaman tutorial, mis. satuan, t1
            $table->string('url', 255);             // link asli yang diinput pemilik
            $table->string('youtube_id', 11);       // ID video hasil olahan dari link
            $table->unsignedInteger('id_admin')->nullable(); // pemilik yang terakhir mengisi
            $table->timestamps();

            $table->unique(['halaman', 'tahap'], 'uq_tutorial_video_tahap');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorial_video');
    }
};
