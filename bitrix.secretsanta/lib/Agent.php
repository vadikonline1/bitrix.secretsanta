<?php

namespace Bitrix\Secretsanta;

/**
 * Runs every 15 minutes: draws when the registration is over and retries
 * pending notifications.
 */
class Agent
{
    public static function run(): string
    {
        try {
            EventService::runAutomation();
        } catch (\Throwable $exception) {
            Notifier::log('agent-error', $exception->getMessage());
        }

        return '\\Bitrix\\Secretsanta\\Agent::run();';
    }
}
