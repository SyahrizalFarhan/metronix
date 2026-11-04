<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Aturan: tabel ini TIDAK punya kolom yang menunjuk ke modul lain.
        // Modul (bensin, servis, dst.) menyimpan transaction_id di tabelnya sendiri.
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();         // dibuat sistem: TRX-202610-0001
            $table->date('transaction_date');
            $table->string('description');
            $table->string('type', 10);                   // income | expense
            $table->foreignId('category_id')->nullable()->constrained('transaction_categories')->nullOnDelete(); // null = belum dikategorikan
            $table->string('method', 10);                 // online | cash
            $table->unsignedBigInteger('amount');         // rupiah bulat, selalu positif
            $table->auditColumns();

            $table->index(['created_by', 'transaction_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
