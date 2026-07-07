<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Table;
use App\Models\Menu;
use App\Models\AddOn;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Users ────────────────────────────────────────────────────────────
        User::firstOrCreate(['email' => 'admin@cafe.com'], [
            'name'      => 'Super Admin',
            'password'  => 'Admin@123',
            'role'      => 'superadmin',
            'is_active' => true,
        ]);

        $owner = User::firstOrCreate(['email' => 'owner@cafe.com'], [
            'name'             => 'Budi Hartono',
            'password'         => 'owner123',
            'role'             => 'owner',
            'is_active'        => true,
            'restaurant_name'  => 'Cafe Santuy',
            'theme_color'      => '#b45309',
            'notification_tone'=> 'sound',
            'qr_theme'         => 'classic',
            'qr_size'          => 'standard',
            'timezone'         => 'Asia/Jakarta',
            'open_time'        => '07:00',
            'close_time'       => '22:00',
            'qris_timeout'     => 30,
            'cash_timeout'     => 0,
            'cafe_address'     => 'Jl. Kopi Nusantara No. 12, Bandung, Jawa Barat 40115',
            'cafe_wifi'        => 'CafeSantuy | santuy2026',
            'landing_tagline'  => 'Coffee · Food · Vibes',
            'landing_heading'  => 'Tempat nongkrong favoritmu.',
            'landing_description' => 'Pesan kopi dan makanan, bayar cashless, tinggal duduk santai.',
            'landing_subline'  => '— dari biji, sampai cangkir.',
            'landing_quote'    => 'Setiap tegukan dimulai dari sini.',
        ]);

        $kasir1 = User::firstOrCreate(['email' => 'kasir@cafe.com'], [
            'name'      => 'Rina Kasir',
            'password'  => 'kasir123',
            'role'      => 'cashier',
            'owner_id'  => $owner->id,
            'is_active' => true,
        ]);

        User::firstOrCreate(['email' => 'kasir2@cafe.com'], [
            'name'      => 'Doni Kasir',
            'password'  => 'kasir123',
            'role'      => 'cashier',
            'owner_id'  => $owner->id,
            'is_active' => true,
        ]);

        User::firstOrCreate(['email' => 'dapur@cafe.com'], [
            'name'      => 'Pak Dapur',
            'password'  => 'dapur123',
            'role'      => 'kitchen',
            'station'   => 'kitchen',
            'owner_id'  => $owner->id,
            'is_active' => true,
        ]);

        User::firstOrCreate(['email' => 'bar@cafe.com'], [
            'name'      => 'Mbak Bar',
            'password'  => 'bar123',
            'role'      => 'kitchen',
            'station'   => 'bar',
            'owner_id'  => $owner->id,
            'is_active' => true,
        ]);

        User::firstOrCreate(['email' => 'helper@cafe.com'], [
            'name'      => 'Helper Dapur',
            'password'  => 'helper123',
            'role'      => 'kitchen',
            'station'   => 'all',
            'owner_id'  => $owner->id,
            'is_active' => true,
        ]);

        // ── Tables ───────────────────────────────────────────────────────────
        foreach (['01','02','03','04','05','06','07'] as $code) {
            Table::firstOrCreate(['code' => $code], ['name' => 'Meja ' . $code, 'is_active' => true]);
        }
        Table::firstOrCreate(['code' => 'VIP'], ['name' => 'Meja VIP', 'is_active' => true]);
        Table::firstOrCreate(['code' => 'TAKEAWAY'], ['name' => 'Take Away', 'is_active' => true]);

        // ── Add-ons ──────────────────────────────────────────────────────────
        $addons = [
            'Extra Shot Espresso' => 5000,
            'Whipped Cream'       => 3000,
            'Oat Milk'            => 4000,
            'Almond Milk'         => 5000,
            'Telur'               => 5000,
            'Keju'                => 3000,
            'Sambal'              => 2000,
            'Saus Tomat'          => 1000,
        ];
        $addonModels = [];
        foreach ($addons as $name => $price) {
            $addonModels[$name] = AddOn::firstOrCreate(['name' => $name], ['price' => $price, 'is_available' => true]);
        }

        // ── Menus ────────────────────────────────────────────────────────────
        $sizesKopi  = [['name'=>'Regular','price_diff'=>0],['name'=>'Large','price_diff'=>5000]];
        $sizesTeh   = [['name'=>'Regular','price_diff'=>0],['name'=>'Large','price_diff'=>3000]];
        $sizesFood  = [['name'=>'Normal','price_diff'=>0],['name'=>'Jumbo','price_diff'=>8000]];

        $flKopi    = ['Original','Caramel','Hazelnut','Vanilla'];
        $flMatcha  = ['Original','Strawberry','Taro'];
        $flTeh     = ['Original','Lemon','Lychee','Peach'];
        $flRoti    = ['Coklat','Keju','Coklat Keju','Kacang'];

        $menuDefs = [
            // Kopi
            ['name'=>'Es Kopi Susu',  'price'=>25000,'category'=>'drinks','description'=>'Kopi susu gula aren',     'has_sugar_options'=>true, 'has_temperature_options'=>true, 'has_size_options'=>true,  'sizes'=>$sizesKopi,'flavors'=>$flKopi,  'is_available'=>true],
            ['name'=>'Americano',     'price'=>20000,'category'=>'drinks','description'=>'Espresso + air panas',    'has_sugar_options'=>true, 'has_temperature_options'=>true, 'has_size_options'=>false, 'sizes'=>null,      'flavors'=>null,     'is_available'=>true],
            ['name'=>'Cappuccino',    'price'=>27000,'category'=>'drinks','description'=>'Espresso + steamed milk', 'has_sugar_options'=>true, 'has_temperature_options'=>true, 'has_size_options'=>true,  'sizes'=>$sizesKopi,'flavors'=>$flKopi,  'is_available'=>true],
            ['name'=>'V60 Manual Brew','price'=>32000,'category'=>'drinks','description'=>'Single origin pour over','has_sugar_options'=>false,'has_temperature_options'=>true, 'has_size_options'=>false, 'sizes'=>null,      'flavors'=>null,     'is_available'=>true],
            // Non kopi
            ['name'=>'Matcha Latte',  'price'=>28000,'category'=>'drinks','description'=>'Matcha green tea latte',  'has_sugar_options'=>true, 'has_temperature_options'=>true, 'has_size_options'=>true,  'sizes'=>$sizesKopi,'flavors'=>$flMatcha,'is_available'=>true],
            ['name'=>'Coklat Panas',  'price'=>22000,'category'=>'drinks','description'=>'Hot chocolate premium',   'has_sugar_options'=>true, 'has_temperature_options'=>true, 'has_size_options'=>false, 'sizes'=>null,      'flavors'=>null,     'is_available'=>true],
            ['name'=>'Taro Latte',    'price'=>26000,'category'=>'drinks','description'=>'Taro purple latte',       'has_sugar_options'=>true, 'has_temperature_options'=>true, 'has_size_options'=>true,  'sizes'=>$sizesKopi,'flavors'=>null,     'is_available'=>true],
            // Teh & minuman
            ['name'=>'Es Teh Manis',  'price'=>15000,'category'=>'drinks','description'=>'Teh manis segar',         'has_sugar_options'=>true, 'has_temperature_options'=>false,'has_size_options'=>true,  'sizes'=>$sizesTeh, 'flavors'=>$flTeh,   'is_available'=>true],
            ['name'=>'Lemon Tea',     'price'=>18000,'category'=>'drinks','description'=>'Teh lemon segar',         'has_sugar_options'=>true, 'has_temperature_options'=>false,'has_size_options'=>false, 'sizes'=>null,      'flavors'=>null,     'is_available'=>true],
            ['name'=>'Jus Alpukat',   'price'=>22000,'category'=>'drinks','description'=>'Jus alpukat kental',      'has_sugar_options'=>false,'has_temperature_options'=>false,'has_size_options'=>false, 'sizes'=>null,      'flavors'=>null,     'is_available'=>true],
            // Makanan utama
            ['name'=>'Nasi Goreng',   'price'=>30000,'category'=>'food','description'=>'Nasi goreng ayam spesial',  'has_sugar_options'=>false,'has_temperature_options'=>false,'has_size_options'=>true,  'sizes'=>$sizesFood,'flavors'=>null,     'is_available'=>true],
            ['name'=>'Mie Ayam',      'price'=>25000,'category'=>'food','description'=>'Mie ayam + bakso',          'has_sugar_options'=>false,'has_temperature_options'=>false,'has_size_options'=>false, 'sizes'=>null,      'flavors'=>null,     'is_available'=>true],
            ['name'=>'Nasi Goreng Seafood','price'=>35000,'category'=>'food','description'=>'Nasi goreng udang cumi','has_sugar_options'=>false,'has_temperature_options'=>false,'has_size_options'=>false,'sizes'=>null,      'flavors'=>null,     'is_available'=>true],
            // Snack
            ['name'=>'Roti Bakar',    'price'=>22000,'category'=>'food','description'=>'Roti bakar coklat keju',    'has_sugar_options'=>false,'has_temperature_options'=>false,'has_size_options'=>false, 'sizes'=>null,'flavors'=>$flRoti, 'is_available'=>true],
            ['name'=>'Kentang Goreng','price'=>18000,'category'=>'food','description'=>'French fries crispy',       'has_sugar_options'=>false,'has_temperature_options'=>false,'has_size_options'=>false, 'sizes'=>null,'flavors'=>null,    'is_available'=>false], // sold out
            ['name'=>'Pisang Goreng', 'price'=>16000,'category'=>'food','description'=>'Pisang goreng crispy',      'has_sugar_options'=>false,'has_temperature_options'=>false,'has_size_options'=>false, 'sizes'=>null,'flavors'=>null,    'is_available'=>true],
        ];

        foreach ($menuDefs as $data) {
            Menu::firstOrCreate(['name' => $data['name']], $data);
        }

        // ── Per-menu add-ons ─────────────────────────────────────────────────
        $a = $addonModels;
        $addonMap = [
            'Es Kopi Susu'       => ['Extra Shot Espresso','Whipped Cream','Oat Milk','Almond Milk'],
            'Americano'          => ['Extra Shot Espresso','Oat Milk'],
            'Cappuccino'         => ['Extra Shot Espresso','Whipped Cream','Oat Milk','Almond Milk'],
            'V60 Manual Brew'    => [],
            'Matcha Latte'       => ['Whipped Cream','Oat Milk','Almond Milk'],
            'Coklat Panas'       => ['Whipped Cream'],
            'Taro Latte'         => ['Oat Milk','Almond Milk'],
            'Nasi Goreng'        => ['Telur','Keju','Sambal','Saus Tomat'],
            'Mie Ayam'           => ['Telur','Sambal'],
            'Nasi Goreng Seafood'=> ['Sambal','Saus Tomat'],
            'Roti Bakar'         => ['Keju'],
        ];
        foreach ($addonMap as $menuName => $addonNames) {
            $menu = Menu::where('name', $menuName)->first();
            if (!$menu) continue;
            $ids = collect($addonNames)->map(fn($n) => $a[$n]->id ?? null)->filter()->values()->toArray();
            $menu->addons()->sync($ids);
        }

        $this->call(TransactionSeeder::class);
    }
}
