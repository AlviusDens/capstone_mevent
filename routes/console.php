<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    $orders = DB::table('orders')->where('status', 'pending')->where('expires_at', '<', now())->get();
    foreach ($orders as $o) {
        DB::transaction(function () use ($o) {
            $changed = DB::table('orders')->where('id', $o->id)->where('status', 'pending')
                ->update(['status' => 'cancelled', 'updated_at' => now()]);
            if (!$changed) return;

            DB::table('payments')->where('order_id', $o->id)->update(['status' => 'failed', 'updated_at' => now()]);
            DB::table('e_tickets')->where('order_id', $o->id)->update(['status' => 'cancelled', 'updated_at' => now()]);
            foreach (DB::table('order_items')->where('order_id', $o->id)->get() as $it) {
                DB::table('ticket_types')->where('id', $it->ticket_type_id)->update([
                    'reserved_quota' => DB::raw('GREATEST(reserved_quota - ' . (int) $it->quantity . ', 0)'),
                ]);
            }
        });
    }
})->everyMinute();
