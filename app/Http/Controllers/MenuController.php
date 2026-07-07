<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\AddOn;
use App\Models\Table;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request, $tableCode)
    {
        $table = Table::where('code', $tableCode)->where('is_active', true)->firstOrFail();
        $owner = User::where('role', 'owner')->where('is_active', true)->first();

        // Check operational hours
        if ($owner && $owner->open_time && $owner->close_time) {
            $tz      = $owner->timezone ?? 'Asia/Jakarta';
            $nowTime = now()->setTimezone($tz)->format('H:i');
            $open    = $owner->open_time;
            $close   = $owner->close_time;

            $isOpen = $close > $open
                ? ($nowTime >= $open && $nowTime < $close)
                : ($nowTime >= $open || $nowTime < $close); // overnight

            if (!$isOpen) {
                return view('menu.closed', compact('owner', 'table'));
            }
        }

        $menus = Menu::with(['addons', 'menuCategory'])
            ->get()
            ->sortBy(fn($m) => [$m->menuCategory ? $m->menuCategory->sort_order : ($m->category === 'drinks' ? 0 : 99), $m->name])
            ->groupBy(function ($m) {
                if ($m->menuCategory) return $m->menuCategory->name;
                return $m->category === 'drinks' ? 'Minuman' : 'Makanan';
            });

        return view('menu.index', compact('table', 'menus', 'owner'));
    }

    public function takeaway(Request $request)
    {
        $owner = User::where('role', 'owner')->where('is_active', true)->first();

        if ($owner && $owner->open_time && $owner->close_time) {
            $tz      = $owner->timezone ?? 'Asia/Jakarta';
            $nowTime = now()->setTimezone($tz)->format('H:i');
            $open    = $owner->open_time;
            $close   = $owner->close_time;
            $isOpen  = $close > $open
                ? ($nowTime >= $open && $nowTime < $close)
                : ($nowTime >= $open || $nowTime < $close);

            if (!$isOpen) {
                $table = new \App\Models\Table(['code' => 'TAKEAWAY', 'name' => 'Take Away']);
                return view('menu.closed', compact('owner', 'table'));
            }
        }

        $menus = Menu::with(['addons', 'menuCategory'])
            ->get()
            ->sortBy(fn($m) => [$m->menuCategory ? $m->menuCategory->sort_order : ($m->category === 'drinks' ? 0 : 99), $m->name])
            ->groupBy(fn($m) => $m->menuCategory ? $m->menuCategory->name : ($m->category === 'drinks' ? 'Minuman' : 'Makanan'));

        // Virtual table object — not persisted in DB
        $table = new \App\Models\Table(['code' => 'TAKEAWAY', 'name' => 'Take Away']);

        return view('menu.index', compact('table', 'menus', 'owner'));
    }
}
