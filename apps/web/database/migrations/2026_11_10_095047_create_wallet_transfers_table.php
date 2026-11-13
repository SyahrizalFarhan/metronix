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
        // Pemindahan uang antar metode (online, cash, coins). Bukan pemasukan atau pengeluaran.
        Schema::create('wallet_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();      // dibuat sistem: TRF-202611-0001
            $table->date('transfer_date');
            $table->string('from_method', 10);         // nilai TransactionMethod: online | cash | coins
            $table->string('to_method', 10);
            $table->unsignedBigInteger('amount');      // rupiah bulat, selalu positif
            $table->string('note')->nullable();
            $table->auditColumns();

            $table->index(['created_by', 'transfer_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transfers');
    }
};
