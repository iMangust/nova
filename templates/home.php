<?= block(['t' => 'masthead']) ?>

<section class="sec" id="tarify"><div class="wrap">
  <div class="sec-h">
    <div><div class="eyebrow">Тарифы</div><h2>Безлимитный интернет</h2>
      <p class="sec-sub">Выберите тип подключения — цены и скорость обновятся</p></div>
    <a class="btn g sm" href="/internet/tarify/mkd#usloviya">Условия тарифов <?= ic('i-chev') ?></a>
  </div>
  <?= tarifftabs('mkd') ?>
  <?= block(['t' => 'tariffs', 'seg' => 'mkd']) ?>
</div></section>

<section class="sec alt"><div class="wrap">
  <div class="sec-h"><div><div class="eyebrow">Телевидение</div><h2>Два способа смотреть ТВ</h2>
    <p class="sec-sub">Антенный кабель — в телевизор, приложение — на устройство дома</p></div>
    <a class="btn g sm" href="/tv">Все о телевидении <?= ic('i-chev') ?></a></div>
  <div class="tvwrap">
    <div class="tvband rv">
      <span class="ic"><?= ic('i-tv') ?></span>
      <div class="grow"><h3>Кабельное телевидение</h3><p>Более 50 телеканалов. Антенный кабель приходит прямо в телевизор — просмотр не зависит от интернета.</p></div>
      <div class="tv-p"><b>350 ₽</b><small>в месяц · квартиры</small></div>
      <div class="tv-p"><b>450 ₽</b><small>частный сектор</small></div>
      <a class="btn g sm" href="/tv/kabelnoe">Подробнее <?= ic('i-chev') ?></a>
    </div>
    <?= block(['t' => 'iptvband']) ?>
  </div>
</div></section>

<section class="sec"><div class="wrap">
  <div class="sec-h"><div><div class="eyebrow">Подключение</div><h2>Три шага до интернета</h2>
    <p class="sec-sub">Заявка → договор → монтаж и настройка</p></div>
    <a class="btn sm" href="/podklyuchenie">Оставить заявку</a></div>
  <?= block(['t' => 'steps']) ?>
</div></section>

<section class="sec alt"><div class="wrap">
  <?= block(['t' => 'covteaser']) ?>
</div></section>

<section class="sec"><div class="wrap">
  <div class="sec-h"><div><div class="eyebrow">Новости</div><h2>Новости и техработы</h2></div>
    <a class="btn g sm" href="/news">Все сообщения <?= ic('i-chev') ?></a></div>
  <?= block(['t' => 'newslist', 'limit' => 3]) ?>
</div></section>