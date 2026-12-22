<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class LocalDatabaseBackup
{
    public function create(): string
    {
        $backup = ['database' => DB::connection()->getDatabaseName(), 'created_at' => now()->toIso8601String(), 'tables' => []];
        $schema = DB::getDriverName() === 'sqlite' ? 'main' : DB::connection()->getDatabaseName();
        foreach (Schema::getTableListing($schema, false) as $table) {
            $definition = null;
            if (DB::getDriverName() === 'mysql') {
                $result = (array) DB::selectOne('SHOW CREATE TABLE `'.str_replace('`', '``', $table).'`');
                $definition = array_values($result)[1];
            }
            $backup['tables'][$table] = ['schema' => $definition, 'rows' => DB::table($table)->get()->map(fn ($row) => (array) $row)->all()];
        }
        $json = json_encode($backup, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $path = 'backups/before-official-import-'.now()->format('Ymd-His').'-'.Str::random(8).'.json';
        $disk = Storage::disk('local');
        if (! $disk->put($path, $json) || hash('sha256', $disk->get($path)) !== hash('sha256', $json)) {
            throw new RuntimeException('Cadangan database gagal diverifikasi; penggantian dibatalkan.');
        }

        return $disk->path($path);
    }
}
