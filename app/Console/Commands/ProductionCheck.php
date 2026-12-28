<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:production-check')]
#[Description('Validate production environment before deployment')]
class ProductionCheck extends Command
{
    public function handle(): int
    {
        $failures = [];

        if (app()->environment() !== 'production') {
            $failures[] = 'APP_ENV harus production.';
        }
        if ((bool) config('app.debug')) {
            $failures[] = 'APP_DEBUG harus false.';
        }
        if ((bool) config('javatekno.demo_mode')) {
            $failures[] = 'JAVATEKNO_DEMO_MODE harus false.';
        }
        if (! is_string(config('app.key')) || config('app.key') === '') {
            $failures[] = 'APP_KEY belum diset.';
        }
        if (config('app.url') === 'https://example.com') {
            $failures[] = 'APP_URL masih menggunakan example.com.';
        }
        if (config('database.default') !== 'pgsql') {
            $failures[] = 'Database production harus PostgreSQL.';
        }
        if ((string) config('services.payment.midtrans.server_key') === '') {
            $failures[] = 'MIDTRANS_SERVER_KEY belum diset.';
        }
        if ((string) config('services.payment.midtrans.client_key') === '') {
            $failures[] = 'MIDTRANS_CLIENT_KEY belum diset.';
        }
        if ((string) config('services.whatsapp.fonnte_token') === '') {
            $failures[] = 'FONNTE_TOKEN belum diset.';
        }
        if ((bool) config('services.payment.midtrans.is_production')) {
            $serverKey = (string) config('services.payment.midtrans.server_key');
            if (str_starts_with($serverKey, 'SB-Mid-')) {
                $failures[] = 'MIDTRANS_IS_PRODUCTION=true tidak boleh memakai sandbox key.';
            }
        }
        if (config('queue.default') !== 'redis') {
            $failures[] = 'QUEUE_CONNECTION disarankan redis untuk production.';
        }

        if ($failures !== []) {
            foreach ($failures as $failure) {
                $this->error('- '.$failure);
            }
            $this->line('');
            $this->error('Production check gagal.');

            return self::FAILURE;
        }

        $this->info('Production check berhasil.');

        return self::SUCCESS;
    }
}
