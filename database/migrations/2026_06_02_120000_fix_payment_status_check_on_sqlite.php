<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        match (DB::getDriverName()) {
            'sqlite' => $this->fixSqlitePaymentStatus(),
            'mysql'  => DB::statement("ALTER TABLE orders MODIFY COLUMN payment_status ENUM('unpaid', 'awaiting_verification', 'paid') DEFAULT 'unpaid'"),
            'pgsql'  => $this->alterPgsqlCheck(['unpaid', 'awaiting_verification', 'paid']),
            default  => null,
        };
    }

    public function down(): void
    {
        match (DB::getDriverName()) {
            'sqlite' => $this->revertSqlitePaymentStatus(),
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

    private function fixSqlitePaymentStatus(): void
    {
        DB::statement('PRAGMA foreign_keys=OFF');

        DB::statement(<<<'SQL'
            CREATE TABLE "orders_new" (
                "id" integer primary key autoincrement not null,
                "table_id" integer not null,
                "order_number" varchar not null,
                "status" varchar check ("status" in ('pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled')) not null default 'pending',
                "payment_method" varchar check ("payment_method" in ('qris', 'cash', 'va')),
                "payment_status" varchar check ("payment_status" in ('unpaid', 'awaiting_verification', 'paid')) not null default 'unpaid',
                "total" numeric not null,
                "notes" text,
                "created_at" datetime,
                "updated_at" datetime,
                "unique_code" numeric,
                "payment_expires_at" datetime,
                "platform_fee" numeric not null default '0',
                "deleted_at" datetime,
                foreign key("table_id") references "tables"("id") on delete cascade
            )
        SQL);

        DB::statement('INSERT INTO "orders_new" SELECT * FROM "orders"');
        DB::statement('DROP TABLE "orders"');
        DB::statement('ALTER TABLE "orders_new" RENAME TO "orders"');

        DB::statement('CREATE UNIQUE INDEX "orders_order_number_unique" on "orders" ("order_number")');
        DB::statement('CREATE INDEX "orders_status_index" on "orders" ("status")');
        DB::statement('CREATE INDEX "orders_payment_status_index" on "orders" ("payment_status")');
        DB::statement('CREATE INDEX "orders_created_at_index" on "orders" ("created_at")');
        DB::statement('CREATE INDEX "orders_table_id_status_index" on "orders" ("table_id", "status")');
        DB::statement('CREATE INDEX "orders_payment_method_payment_status_index" on "orders" ("payment_method", "payment_status")');

        DB::statement('PRAGMA foreign_keys=ON');
    }

    private function revertSqlitePaymentStatus(): void
    {
        DB::statement('PRAGMA foreign_keys=OFF');

        DB::statement(<<<'SQL'
            CREATE TABLE "orders_new" (
                "id" integer primary key autoincrement not null,
                "table_id" integer not null,
                "order_number" varchar not null,
                "status" varchar check ("status" in ('pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled')) not null default 'pending',
                "payment_method" varchar check ("payment_method" in ('qris', 'cash', 'va')),
                "payment_status" varchar check ("payment_status" in ('unpaid', 'paid')) not null default 'unpaid',
                "total" numeric not null,
                "notes" text,
                "created_at" datetime,
                "updated_at" datetime,
                "unique_code" numeric,
                "payment_expires_at" datetime,
                "platform_fee" numeric not null default '0',
                "deleted_at" datetime,
                foreign key("table_id") references "tables"("id") on delete cascade
            )
        SQL);

        DB::statement(<<<'SQL'
            INSERT INTO "orders_new"
            SELECT * FROM "orders"
            WHERE "payment_status" IN ('unpaid', 'paid')
        SQL);

        DB::statement('DROP TABLE "orders"');
        DB::statement('ALTER TABLE "orders_new" RENAME TO "orders"');

        DB::statement('CREATE UNIQUE INDEX "orders_order_number_unique" on "orders" ("order_number")');
        DB::statement('CREATE INDEX "orders_status_index" on "orders" ("status")');
        DB::statement('CREATE INDEX "orders_payment_status_index" on "orders" ("payment_status")');
        DB::statement('CREATE INDEX "orders_created_at_index" on "orders" ("created_at")');
        DB::statement('CREATE INDEX "orders_table_id_status_index" on "orders" ("table_id", "status")');
        DB::statement('CREATE INDEX "orders_payment_method_payment_status_index" on "orders" ("payment_method", "payment_status")');

        DB::statement('PRAGMA foreign_keys=ON');
    }
};
