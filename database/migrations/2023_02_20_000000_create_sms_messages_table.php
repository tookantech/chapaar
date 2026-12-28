<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create((string) config('chapaar.logging.table_name'), function (Blueprint $table) {
            $table->id();
            $table->string('driver')->index();
            $table->string('template_name')->nullable();
            $table->json('tokens')->nullable();
            $table->text('receptor');
            $table->integer('status')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('chapaar.logging.table_name'));
    }
};
