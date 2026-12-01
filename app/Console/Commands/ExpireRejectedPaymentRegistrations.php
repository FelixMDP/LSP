<?php

namespace App\Console\Commands;

use App\Models\PendaftaranVaksinasi;
use Illuminate\Console\Command;

class ExpireRejectedPaymentRegistrations extends Command
{
    protected $signature = 'vaksinasi:expire-rejected-payment-registrations';

    protected $description = 'Reject unpaid payments after their vaccination schedule ends and expire registrations past payment deadlines.';

    public function handle(): int
    {
        $expiredCount = PendaftaranVaksinasi::expireRejectedPaymentRegistrations();

        $this->info("{$expiredCount} registration(s) expired.");

        return self::SUCCESS;
    }
}
