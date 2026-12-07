<?php
declare(strict_types=1);
/* Мессенджеры компании: MAX (dev.max.ru) и Telegram.
   Единый виджет «Написать сообщение»: формирует готовый текст, копирует его
   в буфер обмена и открывает чат — deep-link с предзаполнением текста MAX не
   поддерживает (см. dev.max.ru/docs-api), поэтому текст подставляется через
   буфер обмена. Если настроен Bot API-токен, бот дополнительно получает
   уведомление о заявке (метод sendMessage). */

final class Messengers
{
    /** Настройки из $CFG['messengers'] (или legacy $CFG['max']). */
    public static function cfg(): array
    {
        global $CFG;
        $m = (array)($CFG['messengers'] ?? []);
        if ($m === []) {
            $old = (array)($CFG['max'] ?? []);
            $m = ['max' => ['label' => (string)($old['label'] ?? ''), 'url' => (string)($old['url'] ?? '')]];
        }
        $m['max']      = (array)($m['max'] ?? []);
        $m['telegram'] = (array)($m['telegram'] ?? []);
        return $m;
    }

    /** Основная ссылка на чат (MAX → Telegram) или звонок. */
    public static function primaryUrl(): string
    {
        $m = self::cfg();
        $u = trim((string)($m['max']['url'] ?? ''));
        if ($u !== '') return $u;
        $t = trim((string)($m['telegram']['username'] ?? ''));
        return $t !== '' ? 'https://t.me/' . ltrim($t, '@') : '';
    }

    public static function primaryLabel(): string
    {
        $m = self::cfg();
        $l = trim((string)($m['max']['label'] ?? ''));
        if ($l !== '') return $l;
        $t = trim((string)($m['telegram']['username'] ?? ''));
        return $t !== '' ? '@' . ltrim($t, '@') : '';
    }

    /** Все включённые мессенджеры для виджета. */
    public static function channels(): array
    {
        $m  = self::cfg();
        $out = [];
        $mu = trim((string)($m['max']['url'] ?? ''));
        if ($mu !== '') {
            $out[] = ['id' => 'max', 'name' => 'MAX',
                      'hint' => trim((string)($m['max']['hint'] ?? '')) ?: 'Официальный чат компании',
                      'url'  => $mu];
        }
        $tg = trim((string)($m['telegram']['username'] ?? ''));
        if ($tg !== '' && ($m['telegram']['enabled'] ?? '1') === '1') {
            $out[] = ['id' => 'tg', 'name' => 'Telegram',
                      'hint' => trim((string)($m['telegram']['hint'] ?? '')) ?: 'Быстрый ответ в рабочее время',
                      'url'  => 'https://t.me/' . ltrim($tg, '@')];
        }
        return $out;
    }

    /** Кнопки «Написать в …» с копированием готового текста. */
    public static function buttons(string $text, string $cls = 'btn g'): string
    {
        $o = '';
        foreach (self::channels() as $c) {
            $o .= '<a class="' . e($cls) . '" data-act="msg-send" data-msg="' . e($text) . '"'
                . ' href="' . e($c['url']) . '" target="_blank" rel="noopener">'
                . ic($c['id'] === 'tg' ? 'i-tg' : 'i-bolt') . 'Написать в ' . e($c['name']) . '</a>';
        }
        return $o;
    }

    /** Виджет выбора мессенджера (блок {'t':'msg'}). */
    public static function widget(array $b = []): string
    {
        $chs = self::channels();
        if (!$chs) return '';
        $h     = (string)($b['h'] ?? 'Напишите нам — ответим в течение рабочего дня');
        $p     = (string)($b['p'] ?? 'Выберите удобный мессенджер: мы подготовим текст сообщения, осталось будет его отправить.');
        $pres  = trim((string)($b['preset'] ?? ''))
              ?: "Здравствуйте! Пишу со сайта «Студии НОВА». У меня вопрос по услугам:";
        $note  = trim((string)($b['note'] ?? ''))
              ?: 'Текст сообщения скопируется автоматически — вставьте его в чат кнопкой «Вставить» или Ctrl+V.';

        $o = '<div class="card msgw rv"><div class="msgw-h">' . ic('i-bolt')
           . '<div class="grow"><h3>' . e($h) . '</h3><p>' . e($p) . '</p></div></div>'
           . '<textarea class="msgw-text" id="msgPreset" rows="2" aria-label="Текст сообщения">' . e($pres) . '</textarea>'
           . '<div class="msgw-chs">';
        foreach ($chs as $c) {
            $o .= '<button type="button" class="msgw-btn m-' . e($c['id']) . '" data-act="msg-pick" data-msg-src="#msgPreset"'
                . ' data-url="' . e($c['url']) . '">'
                . '<span class="mi">' . ic($c['id'] === 'tg' ? 'i-tg' : 'i-bolt') . '</span>'
                . '<span class="grow"><b>' . e($c['name']) . '</b><small>' . e($c['hint']) . '</small></span>'
                . ic('i-chev', 'i cv') . '</button>';
        }
        global $CFG;
        $tel = (array)($CFG['phones'][0] ?? []);
        if (!empty($tel['tel'])) {
            $o .= '<a class="msgw-btn m-tel" href="tel:' . e($tel['tel']) . '">'
                . '<span class="mi">' . ic('i-ph') . '</span>'
                . '<span class="grow"><b>Позвонить</b><small>' . e($tel['note'] ?: 'Круглосуточная поддержка') . '</small></span>'
                . ic('i-chev', 'i cv') . '</a>';
        }
        $o .= '</div><p class="fnote" id="msgNote" hidden>Текст скопирован — вставьте его в чат и отправьте.</p>'
            . '<p class="fnote">' . e($note) . '</p></div>';
        return $o;
    }

    /** Уведомление в Telegram-чат через Bot API (если настроены токен и chat_id). */
    public static function notifyLead(array $rec): void
    {
        $m = self::cfg();
        $tok = trim((string)($m['telegram']['bot_token'] ?? ''));
        $cid = trim((string)($m['telegram']['chat_id'] ?? ''));
        if ($tok === '' || $cid === '') return;

        $txt  = "✉ Новая заявка с сайта\n";
        $txt .= "Имя: " . ($rec['name'] ?? '-') . "\n";
        $txt .= "Телефон: " . ($rec['phone'] ?? '-') . "\n";
        $txt .= "Адрес: " . ($rec['addr'] ?? '-') . "\n";
        if (!empty($rec['tariff']))  $txt .= "Тариф: " . $rec['tariff'] . "\n";
        if (!empty($rec['comment'])) $txt .= "Комментарий: " . $rec['comment'] . "\n";

        $ctx = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query(['chat_id' => $cid, 'text' => $txt, 'disable_web_page_preview' => true]),
            'timeout' => 2,
        ], 'ssl' => ['verify_peer' => true]]);
        @file_get_contents('https://api.telegram.org/bot' . rawurlencode($tok) . '/sendMessage', false, $ctx);
    }
}
