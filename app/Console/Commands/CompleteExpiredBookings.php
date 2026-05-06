<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Log;

#[Signature('app:complete-expired-bookings')]
#[Description('Command description')]
class CompleteExpiredBookings extends Command
{
    /**
     * Execute the console command.
     */

    protected $signature = 'bookings:complete_expired';
    protected $description = 'Ubah booking confirmed yang check_out-nya sudah lewat menjadi completed';
    public function handle()
    {
        $affected = Booking::where('status', 'confirmed')->where('check_out', '<', today())->update(['status' => 'completed']);

        Log::info("Scheduler: {$affected} booking sudah diubah menjadi completed");

        $this->info("{$affected} booking berhasil diubah menjadi completed");
    }
}
