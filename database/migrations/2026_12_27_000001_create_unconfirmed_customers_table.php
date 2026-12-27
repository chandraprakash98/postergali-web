<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unconfirmedCustomer', function (Blueprint $table) {
            $table->id();
            $table->string('deviceId')->unique();
            $table->string('intent')->nullable();
            $table->string('language', 10)->default('en');
            $table->string('fcm')->nullable();
            $table->string('status', 50)->default('unconfirmed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unconfirmedCustomer');
    }
};
