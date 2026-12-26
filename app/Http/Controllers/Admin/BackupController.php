<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\Process;

class BackupController extends Controller
{
    public function index(): View
    {
        return view('admin.backups', ['backups' => BackupRecord::latest()->paginate(20)]);
    }

    public function create(Request $request): StreamedResponse
    {
        $filename = 'javatekno-backup-'.now()->format('Y-m-d-His').'.sql';
        $path = storage_path('app/private/backups/'.$filename);
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        if (config('database.default') === 'pgsql') {
            $database = config('database.connections.pgsql.database');
            $host = config('database.connections.pgsql.host');
            $port = config('database.connections.pgsql.port');
            $username = config('database.connections.pgsql.username');
            $password = (string) config('database.connections.pgsql.password');
            $command = [
                'pg_dump',
                '-h', $host,
                '-p', (string) $port,
                '-U', $username,
                '-d', $database,
                '-F', 'p',
                '-f', $path,
            ];
            $environment = array_merge($_ENV, [
                'PGPASSWORD' => $password,
            ]);
            $process = new Process($command, null, $environment);
            $process->setTimeout(3600);
            $process->run();
            $exitCode = $process->getExitCode();
            $output = $process->getErrorOutput();
            if ($exitCode !== 0) {
                throw new RuntimeException('Backup database gagal: '.$output);
            }
        } else {
            $source = database_path('database.sqlite');
            if (! is_file($source)) {
                throw new RuntimeException('Database backup source tidak ditemukan.');
            }
            copy($source, $path);
        }

        BackupRecord::create([
            'initiator_id' => $request->user()->id,
            'file_reference' => 'private/backups/'.$filename,
            'status' => 'completed',
            'file_size' => filesize($path),
        ]);

        return response()->streamDownload(fn () => readfile($path), $filename, [
            'Content-Type' => 'application/sql',
        ]);
    }
}
