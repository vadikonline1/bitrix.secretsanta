<?php

if ($APPLICATION->GetGroupRight('bitrix.secretsanta') < 'R') {
    return false;
}

$aMenu = [
    'parent_menu' => 'global_menu_services',
    'sort' => 210,
    'text' => 'Secret Santa',
    'title' => 'Secret Santa - setări și participanți',
    'icon' => 'form_menu_icon',
    'page_icon' => 'form_page_icon',
    'items_id' => 'menu_bitrix_secretsanta',
    'items' => [
        [
            'text' => 'Setări',
            'url' => '/bitrix/admin/bitrix_secretsanta_admin.php?tab=event&lang='.LANGUAGE_ID,
            'more_url' => ['/bitrix/admin/bitrix_secretsanta_admin.php?tab=event&lang='.LANGUAGE_ID],
            'title' => 'Configurarea evenimentului Secret Santa',
        ],
        [
            'text' => 'Participanți',
            'url' => '/bitrix/admin/bitrix_secretsanta_admin.php?tab=participants&lang='.LANGUAGE_ID,
            'more_url' => ['/bitrix/admin/bitrix_secretsanta_admin.php?tab=participants&lang='.LANGUAGE_ID],
            'title' => 'Voturile utilizatorilor și corecturile administratorului',
        ],
    ],
];

return $aMenu;
