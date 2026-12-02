<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class DatabaseBackupController extends Controller
{
    private function authorizeBackup(): void
    {
        abort_unless(auth('admin')->user()?->hasRole('super_admin','admin'),403);
    }
    public function index()
    {
        $this->authorizeBackup();
        return view('management.pages.database-backups');
    }
    public function store(Request $request)
    {
        $this->authorizeBackup();
        $request->validate(['current_password'=>'required|string|max:255']);
        if (!Hash::check($request->input('current_password'),auth('admin')->user()->password)) return back()->withErrors(['current_password'=>'Incorrect password.']);
        if (!config('database_backup.enabled')) return back()->withErrors(['backup'=>'Database backup is not enabled.']);
        $connection=DB::connection();
        $cfg=$connection->getConfig();
        $binary=realpath((string)config('database_backup.binary'));
        $defaults=realpath((string)config('database_backup.defaults_file'));
        if (!in_array($connection->getDriverName(),['mysql','mariadb'],true) || !$binary || !is_file($binary) || !$defaults || !is_file($defaults) || !is_readable($defaults) || !empty($cfg['unix_socket']) || !is_string($cfg['host']??null)) return back()->withErrors(['backup'=>'Configure a native MySQL/MariaDB client, private option file and TCP database connection.']);
        $public=realpath(public_path());
        if (!$public || str_starts_with(strtolower($defaults),strtolower($public.DIRECTORY_SEPARATOR))) return back()->withErrors(['backup'=>'Option file must be outside the public directory.']);
        $database=$connection->getDatabaseName();
        if (!preg_match('/^[A-Za-z0-9_][A-Za-z0-9_-]*$/D',$database)) return back()->withErrors(['backup'=>'Unsupported database name.']);
        $dir=storage_path('app/database-backups');
        if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) return back()->withErrors(['backup'=>'Cannot create private backup directory.']);
        if (is_link($dir) || (DIRECTORY_SEPARATOR!=='\\' && !chmod($dir,0700))) return back()->withErrors(['backup'=>'Backup directory must be private.']);
        $lock=fopen($dir.DIRECTORY_SEPARATOR.'.backup.lock','c');
        if (!$lock) return back()->withErrors(['backup'=>'Cannot open backup lock.']);
        if (!flock($lock,LOCK_EX|LOCK_NB)) { fclose($lock); return back()->withErrors(['backup'=>'Another backup is running.']); }
        $name='database-'.now()->format('Ymd-His').'-'.Str::uuid().'.sql';
        $file=$dir.DIRECTORY_SEPARATOR.$name;
        $partial=$file.'.partial';
        try {
            // Array arguments bypass shell interpolation. Credentials are in the private option file.
            $process=new Process([$binary,'--defaults-file='.$defaults,'--host='.$cfg['host'],'--port='.(int)($cfg['port']??3306),'--user='.$cfg['username'],'--single-transaction','--quick','--routines','--events','--triggers','--hex-blob','--result-file='.$partial,$database]);
            $process->setTimeout(90);
            $process->disableOutput();
            $process->run();
            clearstatcache(true,$partial);
            if (!$process->isSuccessful() || !is_file($partial) || filesize($partial)===0) throw new \RuntimeException('Dump failed');
            if (DIRECTORY_SEPARATOR!=='\\' && !chmod($partial,0600)) throw new \RuntimeException('Permissions failed');
            if (!rename($partial,$file)) throw new \RuntimeException('Publish failed');
            Log::info('Database backup created',['admin_id'=>auth('admin')->id(),'file'=>$name]);
        } catch (\Throwable $e) {
            if (is_file($partial)) unlink($partial);
            Log::warning('Database backup failed',['admin_id'=>auth('admin')->id()]);
            return back()->withErrors(['backup'=>'Backup failed. Check client compatibility, permissions, credentials and timeout on the server.']);
        } finally { flock($lock,LOCK_UN); fclose($lock); }
        return response()->download($file,$name,['Cache-Control'=>'private, no-store','Content-Type'=>'application/octet-stream']);
    }
}
