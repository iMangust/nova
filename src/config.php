<?php
declare(strict_types=1);
return [
    'name' => 'Студия НОВА', 'legal' => 'ООО «Студия НОВА»', 'city' => 'Елизово',
    'tagline' => 'Интернет и телевидение · Елизовский муниципальный округ',
    'base' => 'http://new.elizovo.ru', 'cabinet' => 'https://app.elizovo.ru/', 'old' => 'https://elizovo.ru',
    'tz' => 'Asia/Kamchatka', 'debug' => true, 'snow' => true, 'theme' => 'day',
    'address' => '684000, Камчатский край, г. Елизово, ул. Ленина, 29',
    'email' => 'support@elizovotv.ru',
    'max' => [
        /* официальная ссылка на чат компании в MAX (открывает приложение с контактом) */
        'label' => '+7 (90577) 2-11-11',
        'url'   => 'https://max.ru/u/f9LHodD0cOLbtnV6f1m64nvrR--QDQXdAHuIJlz3NzIRTZcFRiVSPxN4LyQ',
        'note'  => 'Ответим в рабочее время: Пн–Пт 10:00–19:00, Сб–Вс 10:00–17:00',
    ],
    'messengers' => [
        'max' => [
            'label' => '+7 (90577) 2-11-11',
            'url'   => 'https://max.ru/u/f9LHodD0cOLbtnV6f1m64nvrR--QDQXdAHuIJlz3NzIRTZcFRiVSPxN4LyQ',
            'note'  => 'Ответим в рабочее время: Пн–Пт 10:00–19:00, Сб–Вс 10:00–17:00',
            'hint'  => 'Официальный чат компании в MAX',
        ],
        'telegram' => ['username' => '', 'enabled' => '1', 'hint' => '', 'bot_token' => '', 'chat_id' => ''],
    ],
    'gis2' => [
        'enabled' => '1',
        'url'     => 'https://2gis.ru/elizovo/firm/70000001006617806',
        'org_id'  => '70000001006617806',
        'city'    => 'elizovo',
        'widget'  => '0',
        'map_link' => '1',
        'badge'   => '1',
        'rating_note' => 'Оцените нас в 2ГИС — это помогает соседям выбрать провайдера.',
    ],
    'phones' => [
        ['label' => '+7 (41531) 2-11-11', 'tel' => '+74153121111', 'note' => 'Круглосуточная поддержка'],
        ['label' => '8 (41531) 6-32-25',  'tel' => '+74153163225', 'note' => 'Офис · тарифы, договоры, оплата'],
    ],
    'hours' => [
        ['Офис, Пн–Пт', '10:00–19:00, обед 14:00–15:00'],
        ['Офис, Сб–Вс', '10:00–17:00, без обеда'],
        ['Поддержка', 'круглосуточно, без выходных'],
    ],
    'docs' => [
        ['Политика конфиденциальности (интернет)', 'https://elizovotv.ru/Politika_konfidencialnosti_Redakciya__02.pdf'],
        ['Политика конфиденциальности (кабельное ТВ)', 'https://elizovotv.ru/Politika_konfidencialnosti_Redakciya__02_ktv.pdf'],
    ],
    /* [ссылка, заголовок, подменю, префикс активного раздела] */
    'menu' => [
        ['/news', 'Новости', [], '/news'],
        ['/internet/tarify/mkd', 'Интернет', [
            ['/internet/tarify/mkd', 'Тарифы для квартир'],
            ['/internet/tarify/chastnyy-sektor', 'Частный сектор и СНТ'],
            ['/internet/tarify/yurlicam', 'Юридическим лицам'],
            ['/internet/pokrytie', 'Зона покрытия'],
        ], '/internet'],
        ['/tv', 'Телевидение', [
            ['/tv/kabelnoe', 'Кабельное телевидение'],
            ['/tv/iptv', 'Интерактивное ТВ · IPTVPORTAL'],
            ['/tv/tarify', 'Подключение и расценки'],
        ], '/tv'],
        ['/abonentam', 'Абонентам', [
            ['https://app.elizovo.ru/', 'Личный кабинет'],
            ['/abonentam/oplata', 'Способы оплаты'],
            ['/abonentam/instrukcii', 'Инструкции'],
            ['/abonentam/dokumenty', 'Документы'],
            ['/abonentam/faq', 'Вопросы и ответы'],
        ], '/abonentam'],
        ['/company', 'Компания', [
            ['/company', 'О компании'],
            ['/company/kontakty', 'Контакты'],
            ['/company/vakansii', 'Вакансии'],
            ['/podklyuchenie', 'Заявка на подключение'],
        ], '/company'],
    ],
];