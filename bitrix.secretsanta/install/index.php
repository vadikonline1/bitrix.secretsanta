<?php

use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\ModuleManager;

class bitrix_secretsanta extends CModule
{
    public $MODULE_ID = 'bitrix.secretsanta';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME = 'Secret Santa';
    public $MODULE_DESCRIPTION = 'Secret Santa: vot public, repartizare automată în perechi și notificări.';
    public $PARTNER_NAME = 'vadikonline1';
    public $PARTNER_URI = 'https://github.com/vadikonline1/bitrix.secretsanta/';

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__.'/version.php';
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
    }

    public function DoInstall(): bool
    {
        global $APPLICATION;

        $this->InstallDB();
        $this->InstallFiles();
        $this->InstallUserGroup();
        $this->InstallDefaultOptions();
        $this->InstallMailTemplates();
        $this->InstallAgents();

        ModuleManager::registerModule($this->MODULE_ID);

        $this->CreatePublicFolder();
        $this->CreateDefaultEvent();

        $APPLICATION->IncludeAdminFile(
            'Installing module '.$this->MODULE_ID,
            __DIR__.'/step.php'
        );

        return true;
    }

    public function DoUninstall(): bool
    {
        global $APPLICATION;

        $this->UnInstallAgents();
        $this->UnInstallMailTemplates();
        $this->UnInstallDB();
        $this->UnInstallFiles();

        Option::delete($this->MODULE_ID);

        ModuleManager::unRegisterModule($this->MODULE_ID);

        $APPLICATION->IncludeAdminFile(
            'Uninstalling module '.$this->MODULE_ID,
            __DIR__.'/unstep.php'
        );

        return true;
    }

    public function InstallDB(): bool
    {
        global $DB;

        $sql = @file_get_contents(__DIR__.'/db/install.sql');
        if ($sql) {
            foreach (explode(';', $sql) as $query) {
                $query = trim($query);
                if ($query !== '') {
                    $DB->Query($query);
                }
            }
        }

        return true;
    }

    public function UnInstallDB(): bool
    {
        global $DB;

        $DB->Query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ([
            'b_bitrix_secretsanta_assignment',
            'b_bitrix_secretsanta_participant',
            'b_bitrix_secretsanta_event',
        ] as $table) {
            $DB->Query('DROP TABLE IF EXISTS '.$table);
        }
        $DB->Query('SET FOREIGN_KEY_CHECKS = 1');

        return true;
    }

    public function InstallFiles(): bool
    {
        if (! class_exists('Bitrix\Secretsanta\Schema')) {
            @require_once __DIR__.'/../lib/Schema.php';
        }
        if (! class_exists('Bitrix\Secretsanta\Settings')) {
            @require_once __DIR__.'/../lib/Settings.php';
        }

        if (class_exists('Bitrix\Secretsanta\Schema')) {
            \Bitrix\Secretsanta\Schema::refreshAdminStubs();
        }

        return true;
    }

    public function CreatePublicFolder(): bool
    {
        if (! class_exists('Bitrix\Secretsanta\Schema')) {
            @require_once __DIR__.'/../lib/Schema.php';
        }
        if (! class_exists('Bitrix\Secretsanta\Settings')) {
            @require_once __DIR__.'/../lib/Settings.php';
        }

        if (class_exists('Bitrix\Secretsanta\Schema')) {
            \Bitrix\Secretsanta\Schema::refreshPublicStubs($_SERVER['DOCUMENT_ROOT'].'/secretsanta');
        }

        return true;
    }

    public function UnInstallFiles(): bool
    {
        $adminFile = $_SERVER['DOCUMENT_ROOT'].'/bitrix/admin/bitrix_secretsanta_admin.php';
        if (file_exists($adminFile)) {
            @unlink($adminFile);
        }

        $publicDir = $_SERVER['DOCUMENT_ROOT'].'/secretsanta';
        if (is_dir($publicDir)) {
            $this->deleteDirectory($publicDir);
        }

        return true;
    }

    public function deleteDirectory(string $dir): bool
    {
        if (! file_exists($dir)) {
            return true;
        }
        if (! is_dir($dir)) {
            return @unlink($dir);
        }

        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            if (! $this->deleteDirectory($dir.DIRECTORY_SEPARATOR.$item)) {
                return false;
            }
        }

        return @rmdir($dir);
    }

    public function InstallUserGroup(): bool
    {
        global $APPLICATION;

        $groupId = null;
        $dbGroup = CGroup::GetList('', '', ['STRING_ID' => 'BITRIX_SECRETSANTA_GROUP']);
        if ($arGroup = $dbGroup->Fetch()) {
            $groupId = (int) $arGroup['ID'];
        }

        if (! $groupId) {
            $cGroup = new CGroup();
            $groupId = (int) $cGroup->Add([
                'NAME' => 'Secret Santa',
                'STRING_ID' => 'BITRIX_SECRETSANTA_GROUP',
                'DESCRIPTION' => 'Users with access to the Secret Santa module',
                'ACTIVE' => 'Y',
                'C_SORT' => 200,
            ]);
        }

        if ($groupId > 0) {
            $APPLICATION->SetGroupRight($this->MODULE_ID, $groupId, 'W');
            $APPLICATION->SetGroupRight($this->MODULE_ID, 1, 'W');
            Option::set($this->MODULE_ID, 'secretsanta_group_id', $groupId);
        }

        return true;
    }

    public function InstallDefaultOptions(): bool
    {
        $defaults = [
            'EVENT_NOTIFY_TIME' => '09:00',
            'AUTO_DRAW' => 'Y',
            'NOTIFY_IM' => 'Y',
            'NOTIFY_EMAIL' => 'Y',
        ];

        foreach ($defaults as $key => $value) {
            if (Option::get($this->MODULE_ID, $key, '') === '') {
                Option::set($this->MODULE_ID, $key, $value);
            }
        }

        return true;
    }

    public function InstallMailTemplates(): bool
    {
        if (! class_exists('Bitrix\Secretsanta\MailTemplates')) {
            @require_once __DIR__.'/../lib/MailTemplates.php';
        }

        if (class_exists('Bitrix\Secretsanta\MailTemplates')) {
            \Bitrix\Secretsanta\MailTemplates::install();
        }

        return true;
    }

    public function UnInstallMailTemplates(): bool
    {
        if (! class_exists('Bitrix\Secretsanta\MailTemplates')) {
            @require_once __DIR__.'/../lib/MailTemplates.php';
        }

        if (class_exists('Bitrix\Secretsanta\MailTemplates')) {
            \Bitrix\Secretsanta\MailTemplates::uninstall();
        }

        return true;
    }

    public function InstallAgents(): bool
    {
        $agent = '\\Bitrix\\Secretsanta\\Agent::run();';

        CAgent::RemoveAgent($agent, $this->MODULE_ID);
        CAgent::AddAgent(
            $agent,
            $this->MODULE_ID,
            'N',
            900,
            ConvertTimeStamp(time() + 120, 'FULL'),
            'Y',
            100
        );

        return true;
    }

    public function UnInstallAgents(): bool
    {
        CAgent::RemoveAgent('\\Bitrix\\Secretsanta\\Agent::run();', $this->MODULE_ID);

        return true;
    }

    public function CreateDefaultEvent(): bool
    {
        try {
            Loader::includeModule($this->MODULE_ID);
            \Bitrix\Secretsanta\EventService::ensureYear((int) date('Y'));
        } catch (\Throwable $exception) {
            // The admin can create the event manually if this fails.
        }

        return true;
    }
}
