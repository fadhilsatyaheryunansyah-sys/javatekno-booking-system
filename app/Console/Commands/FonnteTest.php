<?php

namespace App\Console\Commands;

use App\Services\WhatsApp\FonnteWhatsAppService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:fonnte-test {target : Nomor WhatsApp tujuan}')]
#[Description('Send a real Fonnte test message')]
class FonnteTest extends Command
{
    public function handle(FonnteWhatsAppService $fonnte): int
    {
        $target = (string) $this->argument('target');
        try {
            $result = $fonnte->send(
                $target,
                'Pesan tes integrasi Javatekno.'
            );
            $this->info('Pesan tes berhasil dikirim.');
            $this->line(json_encode($result, JSON_PRETTY_PRINT));

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('Pesan tes gagal: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
