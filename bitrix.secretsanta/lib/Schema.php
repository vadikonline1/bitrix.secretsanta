<?php

namespace Bitrix\Secretsanta;

use Bitrix\Main\Application;

/**
 * Idempotent schema and public/admin stub maintenance.
 * The module may live in /local/modules (standard) or /bitrix/modules.
 */
class Schema
{
    public const VERSION = '1.0.0';

    /**
     * Creates missing tables and stores the schema version. Safe to call on
     * every request: it is a no-op once the version is stored.
     *
     * @return array<int,string>
     */
    public static function migrate(): array
    {
        if (Settings::get('SCHEMA_VERSION', '') === self::VERSION) {
            try {
                $connection = Application::getConnection();
                $connection->query('SELECT 1 FROM b_bitrix_secretsanta_event LIMIT 1');
                $connection->query('SELECT 1 FROM b_bitrix_secretsanta_participant LIMIT 1');
                $connection->query('SELECT 1 FROM b_bitrix_secretsanta_assignment LIMIT 1');

                return [];
            } catch (\Throwable $exception) {
                // A table was removed manually: recreate the missing structures below.
            }
        }

        $report = [];
        $hasError = false;
        $sqlFile = __DIR__.'/../install/db/install.sql';
        $sql = @file_get_contents($sqlFile);

        if ($sql !== false && trim($sql) !== '') {
            $connection = Application::getConnection();
            foreach (explode(';', $sql) as $query) {
                $query = trim($query);
                if ($query === '') {
                    continue;
                }

                try {
                    $connection->queryExecute($query);
                    $report[] = 'OK: '.substr(preg_replace('/\s+/', ' ', $query) ?? $query, 0, 90);
                } catch (\Throwable $exception) {
                    $hasError = true;
                    $report[] = 'ERR: '.$exception->getMessage();
                }
            }
        } else {
            $hasError = true;
            $report[] = 'ERR: install.sql not found';
        }

        if (! $hasError) {
            Settings::save(['SCHEMA_VERSION' => self::VERSION]);
        }

        return $report;
    }

    public static function adminPages(): array
    {
        return [
            'admin' => 'bitrix_secretsanta_admin.php',
        ];
    }

    public static function publicPages(): array
    {
        return [
            'index' => 'index.php',
        ];
    }

    public static function buildAdminStub(string $pageName): string
    {
        return '<?php
// Auto-generated stub - Secret Santa module (do not edit manually).
$__secretsanta_root = is_dir($_SERVER["DOCUMENT_ROOT"]."/local/modules/bitrix.secretsanta")
    ? $_SERVER["DOCUMENT_ROOT"]."/local/modules/bitrix.secretsanta"
    : $_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/bitrix.secretsanta";
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_before.php");
require_once($__secretsanta_root."/admin/pages/'.$pageName.'.php");
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_admin.php");
?>';
    }

    public static function buildPublicStub(string $filePath): string
    {
        return '<?php
// Auto-generated stub - Secret Santa module (do not edit manually).
$__secretsanta_root = is_dir($_SERVER["DOCUMENT_ROOT"]."/local/modules/bitrix.secretsanta")
    ? $_SERVER["DOCUMENT_ROOT"]."/local/modules/bitrix.secretsanta"
    : $_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/bitrix.secretsanta";
require_once($__secretsanta_root."/public/'.$filePath.'");
?>';
    }

    /**
     * @return array{ok:bool,report:array<int,string>}
     */
    public static function refreshAdminStubs(): array
    {
        $adminDir = $_SERVER['DOCUMENT_ROOT'].'/bitrix/admin';
        $report = [];

        if (! is_dir($adminDir) || ! is_writable($adminDir)) {
            return ['ok' => false, 'report' => ['Admin directory is not writable: '.$adminDir]];
        }

        foreach (self::adminPages() as $pageName => $fileName) {
            $target = $adminDir.'/'.$fileName;
            if (@file_put_contents($target, self::buildAdminStub($pageName)) !== false) {
                @chmod($target, 0644);
                $report[] = 'OK: '.$fileName;
            } else {
                $report[] = 'ERR: could not write '.$fileName;
            }
        }

        return ['ok' => true, 'report' => $report];
    }

    /**
     * @return array{ok:bool,report:array<int,string>}
     */
    public static function refreshPublicStubs(?string $publicPath = null): array
    {
        $publicPath = $publicPath ?: $_SERVER['DOCUMENT_ROOT'].'/secretsanta';
        $report = [];

        if (! is_dir($publicPath) && ! @mkdir($publicPath, 0755, true)) {
            return ['ok' => false, 'report' => ['Could not create public directory: '.$publicPath]];
        }

        foreach (self::publicPages() as $pageName => $fileName) {
            $target = $publicPath.'/'.$fileName;
            if (@file_put_contents($target, self::buildPublicStub($fileName)) !== false) {
                @chmod($target, 0644);
                $report[] = 'OK: '.$fileName;
            } else {
                $report[] = 'ERR: could not write '.$fileName;
            }
        }

        return ['ok' => true, 'report' => $report];
    }

    /**
     * @return array{ok:bool,report:array<int,string>}
     */
    public static function ensureUpToDate(): array
    {
        try {
            self::migrate();
        } catch (\Throwable $exception) {
            // The table check below still reports what is missing.
        }

        $tables = [
            'b_bitrix_secretsanta_event',
            'b_bitrix_secretsanta_participant',
            'b_bitrix_secretsanta_assignment',
        ];
        $report = [];

        try {
            $connection = Application::getConnection();
            foreach ($tables as $table) {
                try {
                    $connection->query('SELECT 1 FROM '.$table.' LIMIT 1');
                    $report[] = 'OK: '.$table;
                } catch (\Throwable $exception) {
                    $report[] = 'MISSING: '.$table;
                }
            }
        } catch (\Throwable $exception) {
            return ['ok' => false, 'report' => [$exception->getMessage()]];
        }

        return ['ok' => true, 'report' => $report];
    }
}
