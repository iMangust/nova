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
        'label' => '+7 (90577) 2-11-11',
        'url'   => '',
        'note'  => 'Ответим в рабочее время: Пн–Пт 10:00–19:00, Сб–Вс 10:00–17:00',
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