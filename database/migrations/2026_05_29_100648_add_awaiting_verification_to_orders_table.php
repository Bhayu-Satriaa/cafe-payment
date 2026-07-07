<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        match (DB::getDriverName()) {
            'mysql'  => DB::statement("ALTER TABLE orders MODIFY COLUMN payment_status ENUM('unpaid', 'awaiting_verification', 'paid') DEFAULT 'unpaid'"),
            'pgsql'  => $this->alterPgsqlCheck(['unpaid', 'awaiting_verification', 'paid']),
            default  => null, // SQLite: CHECK constraints aren't enforced at alter time
        };
    }

    public function down(): void
    {
        match (DB::getDriverName()) {
            'mysql'  => DB::statement("ALTER TABLE orders MODIFY COLUMN payment_status ENUM('unpaid', 'paid') DEFAULT 'unpaid'"),
            'pgsql'  => $this->alterPgsqlCheck(['unpaid', 'paid']),
            default  => null,
        };
    }

    private function alterPgsqlCheck(array $values): void
    {
        $list = implode("', '", $values);
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_payment_status_check');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_payment_status_check CHECK (payment_status IN ('{$list}'))");
    }
};
