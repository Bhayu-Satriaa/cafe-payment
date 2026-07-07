<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use App\Models\Menu;
use App\Models\AddOn;
use App\Models\MenuCategory;
use App\Models\PlatformInvoice;
use App\Models\SuperadminBillingSetting;
use App\Models\User;

class TransactionSeeder extends Seeder
{
    private array $tables;
    private array $menus;       // name → id
    private array $menuPrices;  // name → base price
    private array $menuSizes;   // name → sizes array (decoded)
    private array $addons;      // name → id
    private int   $ownerId;
    private int   $cashierId;
    private int   $cashier2Id;
    private int   $orderTotal = 0;

    public function run(): void
    {
        $this->tables      = Table::pluck('id', 'code')->toArray();
        $this->menus       = Menu::pluck('id', 'name')->toArray();
        $this->menuPrices  = Menu::pluck('price', 'name')->toArray();
        $this->addons      = AddOn::pluck('id', 'name')->toArray();

        $this->menuSizes = [];
        Menu::whereNotNull('sizes')->get()->each(function ($m) {
            $this->menuSizes[$m->name] = $m->sizes ?? [];
        });

        $owner          = User::where('role', 'owner')->first();
        $kasir1         = User::where('email', 'kasir@cafe.com')->first();
        $kasir2         = User::where('email', 'kasir2@cafe.com')->first();
        $this->ownerId  = $owner->id;
        $this->cashierId  = $kasir1->id;
        $this->cashier2Id = $kasir2->id;

        $this->seedCategories();
        $this->seedBillingSetting();
        $this->seedHistory();
        $this->seedActiveOrders();
        $this->seedKitchenTestOrders();
        $this->seedBilling($owner);
    }

    // ─── Categories ──────────────────────────────────────────────────────────

    private function seedCategories(): void
    {
        $map = [
            'Coffee'        => ['type' => 'drinks', 'menus' => ['Es Kopi Susu','Americano','Cappuccino','V60 Manual Brew']],
            'Non Coffee'    => ['type' => 'drinks', 'menus' => ['Matcha Latte','Coklat Panas','Taro Latte']],
            'Tea & Minuman' => ['type' => 'drinks', 'menus' => ['Es Teh Manis','Lemon Tea','Jus Alpukat']],
            'Makanan Utama' => ['type' => 'food',   'menus' => ['Nasi Goreng','Mie Ayam','Nasi Goreng Seafood']],
            'Snack'         => ['type' => 'food',   'menus' => ['Roti Bakar','Kentang Goreng','Pisang Goreng']],
        ];

        foreach ($map as $catName => $data) {
            $cat = MenuCategory::firstOrCreate(
                ['owner_id' => $this->ownerId, 'name' => $catName],
                ['type' => $data['type'], 'sort_order' => array_search($catName, array_keys($map))]
            );
            if ($cat->type !== $data['type']) {
                $cat->update(['type' => $data['type']]);
            }
            foreach ($data['menus'] as $name) {
                $id = $this->menus[$name] ?? null;
                if ($id) Menu::where('id', $id)->update(['menu_category_id' => $cat->id]);
            }
        }
    }

    // ─── Superadmin Billing Setting ──────────────────────────────────────────

    private function seedBillingSetting(): void
    {
        SuperadminBillingSetting::firstOrCreate(
            ['id' => 1],
            [
                'merchant_name' => 'Platform Cafe Pay',
                'qris_payload'  => null, // upload manual via superadmin panel
                'instructions'  => 'Transfer sesuai nominal invoice. Sertakan nomor invoice pada keterangan.',
            ]
        );
    }

    // ─── Billing invoices ────────────────────────────────────────────────────

    private function seedBilling(User $owner): void
    {
        $admin = User::where('role', 'superadmin')->first();

        // 3 bulan lalu → verified (lunas, sudah dikonfirmasi superadmin)
        $m3      = now()->subMonths(3);
        $period3 = $m3->format('Y-m');
        $amount3 = (int) Order::where('status', 'completed')
            ->whereYear('created_at', $m3->year)
            ->whereMonth('created_at', $m3->month)
            ->sum('unique_code');

        PlatformInvoice::updateOrCreate(
            ['owner_id' => $owner->id, 'period_month' => $period3],
            [
                'amount'      => max(500, $amount3), // minimal ada nominal untuk tampil
                'status'      => 'verified',
                'paid_at'     => $m3->copy()->endOfMonth()->setTime(10, 30),
                'verified_at' => $m3->copy()->endOfMonth()->setTime(14, 0),
                'verified_by' => $admin?->id,
            ]
        );

        // 2 bulan lalu → paid (owner sudah bayar, superadmin belum verifikasi)
        $m2      = now()->subMonths(2);
        $period2 = $m2->format('Y-m');
        $amount2 = (int) Order::where('status', 'completed')
            ->whereYear('created_at', $m2->year)
            ->whereMonth('created_at', $m2->month)
            ->sum('unique_code');

        PlatformInvoice::updateOrCreate(
            ['owner_id' => $owner->id, 'period_month' => $period2],
            [
                'amount'      => max(500, $amount2),
                'status'      => 'paid',
                'paid_at'     => $m2->copy()->endOfMonth()->setTime(9, 15),
                'verified_at' => null,
                'verified_by' => null,
            ]
        );

        // 1 bulan lalu → unpaid (belum dibayar owner, bisa klik tombol Bayar untuk tes)
        $m1      = now()->subMonths(1);
        $period1 = $m1->format('Y-m');
        $amount1 = (int) Order::where('status', 'completed')
            ->whereYear('created_at', $m1->year)
            ->whereMonth('created_at', $m1->month)
            ->sum('unique_code');

        PlatformInvoice::updateOrCreate(
            ['owner_id' => $owner->id, 'period_month' => $period1],
            [
                'amount'      => max(500, $amount1),
                'status'      => 'unpaid',
                'paid_at'     => null,
                'verified_at' => null,
                'verified_by' => null,
            ]
        );

        // Bulan ini → tidak dibuat di sini; auto-generate saat owner buka halaman billing
    }

    // ─── Histori 21 hari ─────────────────────────────────────────────────────

    private function seedHistory(): void
    {
        // Buat data 3 minggu ke belakang — Senin s/d Sabtu tiap harinya
        for ($daysAgo = 21; $daysAgo >= 2; $daysAgo--) {
            $d = now()->subDays($daysAgo);
            // Skip Minggu (dayOfWeek = 0) supaya mirip pola cafe nyata
            if ($d->dayOfWeek === 0) continue;
            $this->seedDay($d, $daysAgo);
        }

        // Kemarin lebih banyak transaksi (ada addon, size, cancelled)
        $this->seedYesterday();
    }

    private function seedDay(Carbon $d, int $daysAgo): void
    {
        $k1 = $this->cashierId;
        $k2 = $this->cashier2Id;

        // Pagi
        $o = $this->begin($this->t('01'), false, 'cash', 'completed', 'paid', 'Andi Wijaya', '082111222333', 100, $d->copy()->setTime(8, rand(5,30)));
        $this->item($o, 'Americano', 1, null, 'hot'); $this->item($o, 'Nasi Goreng', 1); $this->commit($o, $k1);

        $o = $this->begin($this->t('02'), false, 'qris', 'completed', 'paid', 'Siti Rahayu', '085222333444', rand(120,190), $d->copy()->setTime(9, rand(0,30)));
        $i = $this->item($o, 'Es Kopi Susu', 1, 'less', 'cold', 'Regular'); $this->item($o, 'Roti Bakar', 1); $this->commit($o, $k1);

        // Siang
        $o = $this->begin($this->t('03'), false, 'cash', 'completed', 'paid', 'Rudi Hartono', '087333444555', 100, $d->copy()->setTime(11, rand(0,30)));
        $this->item($o, 'Nasi Goreng', 1); $this->item($o, 'Es Teh Manis', 1, 'no_sugar'); $this->commit($o, $k2);

        $o = $this->begin(null, true, 'cash', 'completed', 'paid', 'Wulan Sari', '081444555666', 100, $d->copy()->setTime(12, rand(0,45)));
        $this->item($o, 'Matcha Latte', 1, 'no_sugar', 'cold'); $this->item($o, 'Pisang Goreng', 1); $this->commit($o, $k1);

        if ($daysAgo % 3 === 0) {
            $o = $this->begin($this->t('04'), false, 'qris', 'completed', 'paid', 'Bagas Pratama', '082555666777', rand(140,200), $d->copy()->setTime(13, rand(0,30)));
            $this->item($o, 'Cappuccino', 1, 'less', 'hot', 'Large'); $this->item($o, 'Mie Ayam', 1); $this->commit($o, $k2);
        }

        // Sore
        $o = $this->begin($this->t('05'), false, 'cash', 'completed', 'paid', 'Dewi Anggraini', '085666777888', 100, $d->copy()->setTime(15, rand(0,30)));
        $this->item($o, 'Es Kopi Susu', 2, 'less', 'cold', 'Regular'); $this->item($o, 'Roti Bakar', 1); $this->commit($o, $k1);

        if ($daysAgo % 2 === 0) {
            $o = $this->begin($this->t('VIP'), false, 'qris', 'completed', 'paid', 'Fajar Nugroho', '081777888999', rand(150,210), $d->copy()->setTime(16, rand(0,45)));
            $i = $this->item($o, 'V60 Manual Brew', 1, null, 'hot'); $this->item($o, 'Nasi Goreng Seafood', 1); $this->commit($o, $k2);
        }

        // 1 cancelled per minggu
        if ($daysAgo % 7 === 0) {
            $o = $this->begin($this->t('06'), false, 'qris', 'cancelled', 'unpaid', 'Coba Test', '083000111222', 0, $d->copy()->setTime(14, 0));
            $this->item($o, 'Es Kopi Susu', 1, null, 'cold', null, false, false); $this->commit($o);
        }
    }

    private function seedYesterday(): void
    {
        $d  = now()->subDays(1);
        $k1 = $this->cashierId;
        $k2 = $this->cashier2Id;

        // Cash biasa
        $o = $this->begin($this->t('01'), false, 'cash', 'completed', 'paid', 'Reza Firmansyah', '081000111333', 100, $d->copy()->setTime(8, 3));
        $this->item($o, 'Es Kopi Susu', 2, 'normal', 'cold', 'Regular'); $this->item($o, 'Mie Ayam', 1); $this->commit($o, $k1);

        // QRIS + addon + size
        $o = $this->begin($this->t('02'), false, 'qris', 'completed', 'paid', 'Maya Sari', '085111222333', 163, $d->copy()->setTime(9, 15));
        $i = $this->item($o, 'Matcha Latte', 1, 'less', 'hot', 'Large');
        $this->addon($i, 'Whipped Cream', 3000);
        $this->addon($i, 'Oat Milk', 4000);
        $this->item($o, 'Roti Bakar', 1); $this->commit($o, $k1);

        $o = $this->begin($this->t('03'), false, 'cash', 'completed', 'paid', 'Anton Saputra', '082222333444', 100, $d->copy()->setTime(11, 0));
        $this->item($o, 'Es Teh Manis', 2, 'no_sugar', null, 'Large'); $this->item($o, 'Nasi Goreng', 1, null, null, 'Jumbo'); $this->commit($o, $k2);

        $o = $this->begin($this->t('04'), false, 'qris', 'completed', 'paid', 'Sinta Dewi', '089333444555', 148, $d->copy()->setTime(12, 32));
        $this->item($o, 'Americano', 1, null, 'hot'); $this->item($o, 'Cappuccino', 1, 'less', 'cold', 'Large'); $this->commit($o, $k1);

        // Takeaway + addon
        $o = $this->begin(null, true, 'cash', 'completed', 'paid', 'Rahmat Hidayat', '081444555666', 100, $d->copy()->setTime(14, 0));
        $i = $this->item($o, 'Es Kopi Susu', 1, 'less', 'cold', 'Large');
        $this->addon($i, 'Extra Shot Espresso', 5000);
        $this->item($o, 'Pisang Goreng', 1); $this->commit($o, $k2);

        $o = $this->begin($this->t('05'), false, 'cash', 'completed', 'paid', 'Dimas Arya', '082555000888', 100, $d->copy()->setTime(16, 45));
        $this->item($o, 'Nasi Goreng', 1, null, null, 'Jumbo'); $this->item($o, 'Lemon Tea', 1); $this->commit($o, $k1);

        // QRIS + oat milk
        $o = $this->begin(null, true, 'qris', 'completed', 'paid', 'Ayu Lestari', '081000222444', 176, $d->copy()->setTime(15, 30));
        $i = $this->item($o, 'Matcha Latte', 1, 'less', 'cold', 'Large');
        $this->addon($i, 'Almond Milk', 5000);
        $this->item($o, 'Es Teh Manis', 1, 'normal'); $this->commit($o, $k2);

        // Open bill (kasir bikin, tanpa HP) — untuk test VULN-01 fix
        $o = $this->beginOpenBill($this->t('07'), false, 'cash', 'completed', 'paid', 100, $d->copy()->setTime(10, 20));
        $this->item($o, 'V60 Manual Brew', 1, null, 'hot'); $this->item($o, 'Nasi Goreng Seafood', 1); $this->commit($o, $k1);

        // Cancelled kemarin
        $o = $this->begin($this->t('07'), false, 'qris', 'cancelled', 'unpaid', 'Budi Coba', '089000111222', 0, $d->copy()->setTime(13, 5));
        $this->item($o, 'Es Kopi Susu', 1, null, 'cold', null, false, false); $this->commit($o);
    }

    // ─── Order aktif hari ini ────────────────────────────────────────────────

    private function seedActiveOrders(): void
    {
        $now = now();
        $k1  = $this->cashierId;
        $k2  = $this->cashier2Id;

        // ── Completed hari ini ───────────────────────────────────────────────

        $o = $this->begin($this->t('01'), false, 'cash', 'completed', 'paid', 'Budi Santoso', '082134567890', 100, $now->copy()->subHours(4));
        $i = $this->item($o, 'Es Kopi Susu', 2, 'less', 'cold', 'Large');
        $this->addon($i, 'Extra Shot Espresso', 5000);
        $this->item($o, 'Nasi Goreng', 1); $this->commit($o, $k1);

        $o = $this->begin($this->t('02'), false, 'qris', 'completed', 'paid', 'Siti Rahmawati', '081298765432', 152, $now->copy()->subHours(3));
        $i = $this->item($o, 'Matcha Latte', 1, 'less', 'hot', 'Large');
        $this->addon($i, 'Whipped Cream', 3000);
        $i = $this->item($o, 'Roti Bakar', 1);
        $this->addon($i, 'Keju', 3000);
        $this->commit($o, $k1);

        $o = $this->begin(null, true, 'cash', 'completed', 'paid', 'Andi Pratama', '085612345678', 100, $now->copy()->subHours(2)->subMinutes(30));
        $this->item($o, 'Americano', 1, null, 'cold'); $this->item($o, 'Pisang Goreng', 2); $this->commit($o, $k2);

        $o = $this->begin($this->t('VIP'), false, 'qris', 'completed', 'paid', 'Kartika Dewi', '083345678901', 187, $now->copy()->subHours(2));
        $this->item($o, 'V60 Manual Brew', 1, null, 'hot'); $this->item($o, 'Nasi Goreng Seafood', 1); $this->commit($o, $k2);

        // Open bill kasir (tanpa phone) — sudah selesai
        $o = $this->beginOpenBill($this->t('06'), false, 'cash', 'completed', 'paid', 100, $now->copy()->subHours(1)->subMinutes(45));
        $this->item($o, 'Cappuccino', 2, 'normal', 'hot', 'Regular'); $this->item($o, 'Mie Ayam', 2); $this->commit($o, $k1);

        // ── Ready — Meja 03: dapur selesai, belum diambil ────────────────────
        $o = $this->begin($this->t('03'), false, 'cash', 'ready', 'paid', 'Dewi Kurnia', '087812345678', 100, $now->copy()->subMinutes(35));
        $this->item($o, 'Es Teh Manis', 2, 'less', null, 'Large', true, false);
        $i = $this->item($o, 'Mie Ayam', 1, null, null, null, true, false);
        $this->addon($i, 'Telur', 5000);
        $this->commit($o, $k1);

        // ── Preparing — Meja 04: QRIS paid, dapur sedang masak ───────────────
        $o = $this->begin($this->t('04'), false, 'qris', 'preparing', 'paid', 'Rizki Fauzan', '089523456789', 143, $now->copy()->subMinutes(20));
        $i = $this->item($o, 'Matcha Latte', 1, 'normal', 'cold', 'Large', true, false);
        $this->addon($i, 'Oat Milk', 4000);
        $i = $this->item($o, 'Nasi Goreng', 1, null, null, 'Jumbo', false, false, 'Pedas level 2');
        $this->addon($i, 'Sambal', 2000);
        $this->commit($o, $k2);

        // ── Pending paid — Meja 05: kasir verif, dapur belum mulai ───────────
        $o = $this->begin($this->t('05'), false, 'cash', 'pending', 'paid', 'Aditya Putra', '082987654321', 100, $now->copy()->subMinutes(12));
        $this->item($o, 'Cappuccino', 1, 'normal', 'hot', 'Large', false, false);
        $this->item($o, 'Roti Bakar', 1, null, null, null, false, false);
        $this->commit($o, $k1);

        // ── Awaiting verification — Takeaway QRIS (customer klik konfirmasi) ─
        $o = $this->begin(null, true, 'qris', 'pending', 'awaiting_verification', 'Hana Putri', '083456789012', 167, $now->copy()->subMinutes(10));
        $i = $this->item($o, 'Es Kopi Susu', 1, 'less', 'cold', 'Regular', false, false);
        $this->addon($i, 'Extra Shot Espresso', 5000);
        $this->commit($o);

        // ── Pending unpaid QRIS — Meja 07: baru scan, belum bayar ────────────
        $o = $this->begin($this->t('07'), false, 'qris', 'pending', 'unpaid', 'Fani Kurnia', '081567890123', rand(130,180), $now->copy()->subMinutes(6));
        $this->item($o, 'Taro Latte', 1, 'normal', 'cold', 'Large', false, false);
        $this->item($o, 'Pisang Goreng', 1, null, null, null, false, false);
        $this->commit($o);

        // ── Pending unpaid cash — Meja 06: kasir input, belum bayar ──────────
        $o = $this->begin($this->t('06'), false, 'cash', 'pending', 'unpaid', 'Ahmad Faisal', '088112345678', 100, $now->copy()->subMinutes(3));
        $this->item($o, 'Americano', 2, 'normal', 'hot', null, false, false);
        $this->item($o, 'Mie Ayam', 1, null, null, null, false, false);
        $this->commit($o);

        // ── Open bill aktif — Meja VIP (kasir, tanpa phone, belum bayar) ─────
        $o = $this->beginOpenBill($this->t('VIP'), false, 'cash', 'pending', 'unpaid', 100, $now->copy()->subMinutes(8));
        $this->item($o, 'V60 Manual Brew', 2, null, 'hot', null, false, false);
        $this->item($o, 'Nasi Goreng Seafood', 2, null, null, null, false, false);
        $this->commit($o);

        // ── Cancelled hari ini ───────────────────────────────────────────────
        $o = $this->begin($this->t('07'), false, 'qris', 'cancelled', 'unpaid', 'Test Cancel', '082000000001', 0, $now->copy()->subMinutes(50));
        $this->item($o, 'Cappuccino', 1, null, 'hot', null, false, false); $this->commit($o);
    }

    // ─── Kitchen Test Orders (Batch Cooking Queue) ──────────────────────────

    private function seedKitchenTestOrders(): void
    {
        $now = now();
        $k1  = $this->cashierId;

        // ── Meja 01: 1 Es Kopi Susu, 2 Nasi Goreng, 1 Roti Bakar ──────────
        // Barista: Es Kopi Susu x1
        // Cook: Nasi Goreng x2, Roti Bakar x1
        $o = $this->begin($this->t('01'), false, 'cash', 'preparing', 'paid', 'Andi Wijaya', '081234567890', 100, $now->copy()->subMinutes(5));
        $this->item($o, 'Es Kopi Susu', 1, 'less', 'cold', 'Regular', false, false);
        $this->item($o, 'Nasi Goreng', 2, null, null, 'Normal', false, false);
        $this->item($o, 'Roti Bakar', 1, null, null, null, false, false, 'Coklat Keju');
        $this->commit($o, $k1);

        // ── Meja 02: 1 Americano, 1 Nasi Goreng, 1 Mie Ayam ────────────────
        // Barista: Americano x1
        // Cook: Nasi Goreng x1, Mie Ayam x1
        $o = $this->begin($this->t('02'), false, 'cash', 'preparing', 'paid', 'Sari Dewi', '082345678901', 100, $now->copy()->subMinutes(3));
        $this->item($o, 'Americano', 1, 'normal', 'hot', null, false, false);
        $this->item($o, 'Nasi Goreng', 1, null, null, 'Jumbo', false, false);
        $this->item($o, 'Mie Ayam', 1, null, null, null, false, false, 'Extra pedas');
        $this->commit($o, $k1);

        // ── Meja 03: 2 Matcha Latte, 1 Nasi Goreng Seafood ─────────────────
        // Barista: Matcha Latte x2
        // Cook: Nasi Goreng Seafood x1
        $o = $this->begin($this->t('03'), false, 'cash', 'preparing', 'paid', 'Budi Santoso', '083456789012', 100, $now->copy()->subMinute());
        $i = $this->item($o, 'Matcha Latte', 2, 'less', 'cold', 'Large', false, false);
        $this->addon($i, 'Oat Milk', 4000);
        $this->item($o, 'Nasi Goreng Seafood', 1, null, null, null, false, false);
        $this->commit($o, $k1);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function t(string $code): ?int
    {
        return $this->tables[$code] ?? null;
    }

    /** Order pelanggan (dengan nama + phone). */
    private function begin(
        ?int $tableId,
        bool $isTakeaway,
        string $method,
        string $status,
        string $paymentStatus,
        string $name,
        string $phone,
        int $uniqueCode,
        Carbon $at
    ): Order {
        $this->orderTotal = 0;

        $order = Order::create([
            'table_id'           => $tableId,
            'is_takeaway'        => $isTakeaway,
            'order_number'       => (new Order)->generateOrderNumber(),
            'status'             => $status,
            'payment_method'     => $method,
            'payment_status'     => $paymentStatus,
            'total'              => 0,
            'unique_code'        => $uniqueCode,
            'customer_name'      => $name,
            'customer_phone'     => $phone,
            'payment_expires_at' => $at->copy()->addHour(),
        ]);

        DB::table('orders')->where('id', $order->id)->update(['created_at' => $at, 'updated_at' => $at]);
        return $order->fresh();
    }

    /** Order kasir / open bill: tanpa customer_phone (untuk test guard VULN-01). */
    private function beginOpenBill(
        ?int $tableId,
        bool $isTakeaway,
        string $method,
        string $status,
        string $paymentStatus,
        int $uniqueCode,
        Carbon $at
    ): Order {
        $this->orderTotal = 0;

        $order = Order::create([
            'table_id'           => $tableId,
            'is_takeaway'        => $isTakeaway,
            'order_number'       => (new Order)->generateOrderNumber(),
            'status'             => $status,
            'payment_method'     => $method,
            'payment_status'     => $paymentStatus,
            'total'              => 0,
            'unique_code'        => $uniqueCode,
            'customer_name'      => null,
            'customer_phone'     => null,  // kasir order, tidak perlu HP
            'payment_expires_at' => $at->copy()->addHours(8),
        ]);

        DB::table('orders')->where('id', $order->id)->update(['created_at' => $at, 'updated_at' => $at]);
        return $order->fresh();
    }

    private function item(
        Order $order,
        string $menuName,
        int $qty,
        ?string $sugar = null,
        ?string $temp = null,
        ?string $size = null,
        bool $isDone = true,
        bool $isServed = true,
        ?string $notes = null
    ): OrderItem {
        $menuId = $this->menus[$menuName] ?? null;
        $base   = (int) ($this->menuPrices[$menuName] ?? 0);

        // Hitung size price diff
        $sizeDiff = 0;
        if ($size && isset($this->menuSizes[$menuName])) {
            foreach ($this->menuSizes[$menuName] as $s) {
                if (($s['name'] ?? '') === $size) { $sizeDiff = (int) ($s['price_diff'] ?? 0); break; }
            }
        }
        $price = $base + $sizeDiff;
        $this->orderTotal += $price * $qty;

        return OrderItem::create([
            'order_id'    => $order->id,
            'menu_id'     => $menuId,
            'item_name'   => $menuName,
            'quantity'    => $qty,
            'price'       => $price,
            'sugar_level' => $sugar,
            'temperature' => $temp,
            'size'        => $size,
            'item_notes'  => $notes,
            'is_done'     => $isDone,
            'is_served'   => $isServed,
        ]);
    }

    private function addon(OrderItem $item, string $name, int $price): void
    {
        $addonId = $this->addons[$name] ?? null;
        $item->addons()->create(['add_on_id' => $addonId, 'name' => $name, 'price' => $price]);
        $this->orderTotal += $price;
    }

    private function commit(Order $order, ?int $userId = null): void
    {
        DB::table('orders')->where('id', $order->id)->update([
            'total'   => $this->orderTotal,
            'user_id' => $userId,
        ]);
        $this->orderTotal = 0;
    }
}
