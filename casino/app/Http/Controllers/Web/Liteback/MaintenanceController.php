<?php

namespace VanguardLTE\Http\Controllers\Web\Liteback;

use Illuminate\Http\Request;
use VanguardLTE\Http\Controllers\Controller;
use VanguardLTE\Services\LicenseService;
use VanguardLTE\Services\ManualBackupService;
use VanguardLTE\Services\PatchManager;
use VanguardLTE\Services\UpdaterService;

final class MaintenanceController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->check() && (int) auth()->user()->role_id === 6, 403);
            return $next($request);
        });
    }
    public function index()
    {
        $backups = array_reverse(glob(storage_path('app/manual-backups/backup-*.zip')) ?: []);
        return view('liteback.maintenance.index', ['version' => config('app.version'), 'backups' => $backups]);
    }

    public function backup(ManualBackupService $backup)
    {
        return $this->action(fn () => 'Backup ready: ' . $backup->create() . '. Download it below.');
    }
    public function downloadBackup(string $name)
    {
        abort_unless(preg_match('/^backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{12}\.zip$/D', $name), 404);
        $path = storage_path('app/manual-backups/' . $name); abort_unless(is_file($path), 404);
        return response()->download($path, $name, ['Cache-Control' => 'no-store']);
    }
    private function action(callable $action)
    {
        try { return redirect()->route('liteback.maintenance.index')->with('success', $action()); }
        catch (\Throwable $e) { report($e); return redirect()->route('liteback.maintenance.index')->withErrors($e->getMessage()); }
    }
}
