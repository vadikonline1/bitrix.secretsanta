<?php

if ($APPLICATION->GetGroupRight('bitrix.secretsanta') < 'R') {
    return false;
}

$aMenu = [
    'parent_menu' => 'global_menu_services',
    'sort' => 210,
    'text' => 'Secret Santa',
    'title' => 'Secret Santa - eveniment, participanți și extrageri',
    'icon' => 'form_menu_icon',
    'page_icon' => 'form_page_icon',
    'items_id' => 'menu_bitrix_secretsanta',
    'items' => [
        [
            'text' => 'Eveniment',
            'url' => '/bitrix/admin/bitrix_secretsanta_admin.php?tab=event&lang='.LANGUAGE_ID,
            'more_url' => ['/bitrix/admin/bitrix_secretsanta_admin.php'],
            'title' => 'Configurarea evenimentului Secret Santa',
        ],
        [
            'text' => 'Participanți',
            'url' => '/bitrix/admin/bitrix_secretsanta_admin.php?tab=participants&lang='.LANGUAGE_ID,
            'title' => 'Răspunsurile utilizatorilor',
        ],
        [
            'text' => 'Extrageri',
            'url' => '/bitrix/admin/bitrix_secretsanta_admin.php?tab=assignments&lang='.LANGUAGE_ID,
            'title' => 'Cine oferă cadou cui',
        ],
        [
            'text' => 'Setări module',
            'url' => '/bitrix/admin/settings.php?mid=bitrix.secretsanta&lang='.LANGUAGE_ID,
            'title' => 'Setări globale Secret Santa',
        ],
    ],
];

return $aMenu;
