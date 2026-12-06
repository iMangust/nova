<?php $rec = $GLOBALS['lead'] ?? null; ?>
<section class="sec page"><div class="wrap">
  <div class="card msg <?= !empty($page['ok']) ? 'ok' : '' ?>">
    <span class="ic"><?= ic(!empty($page['ok']) ? 'i-check' : 'i-info') ?></span>
    <h1><?= e($page['h']) ?></h1>
    <p class="lead"><?= e($page['p']) ?></p>

    <?php if ($rec): ?>
    <div class="maxbox">
      <div class="lbl">Осталось отправить заявку в MAX</div>
      <textarea class="maxtext" id="maxText" rows="6" readonly aria-label="Текст заявки"><?= e(maxText($rec)) ?></textarea>
      <div class="row wrap">
        <a class="btn" data-act="max-send" href="<?= e(maxUrl()) ?>" target="_blank" rel="noopener"><?= ic('i-bolt') ?>Отправить в MAX</a>
        <button class="btn g" type="button" data-act="copy-text" data-src="#maxText"><?= ic('i-copy') ?>Скопировать текст</button>
      </div>
      <p class="fnote" id="maxNote" hidden>Текст скопирован — вставьте его в чат MAX и нажмите «Отправить».</p>
      <p class="fnote">Кнопка скопирует текст и откроет чат «Студии НОВА». Вставьте сообщение и отправьте — менеджер увидит заявку.
        <?php if (!maxReady()): ?>Если чат не открылся, найдите в MAX номер <?= e($CFG['max']['label']) ?>.<?php endif; ?></p>
    </div>
    <?php endif; ?>

    <div class="row wrap" style="margin-top:18px">
      <a class="btn g" href="/">На главную</a>
      <a class="btn g" href="/internet/tarify/mkd">Посмотреть тарифы</a>
      <a class="btn g" href="tel:<?= e($CFG['phones'][1]['tel']) ?>"><?= e($CFG['phones'][1]['label']) ?></a>
    </div>
  </div>
</div></section>