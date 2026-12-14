<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tickets');
    }

    public function down(): void
    {
        // Tabel legacy tidak digunakan lagi (digantikan oleh e_tickets)
    }
};
