<?php
require_once __DIR__.'/app/bootstrap.php';
$proOpen = setting('pro_available','0') === '1';
$proPrice = setting('pro_price','');
$payPhone = setting('pro_payment_phone',DEFAULT_PRO_PAYMENT_PHONE);
$digits = preg_replace('/\D+/', '', $payPhone);
$phoneReady = strlen($digits) === 11 && $digits[0] === '7';
$paymentReady = $proOpen && is_numeric($proPrice) && (float)$proPrice > 0 && $phoneReady;
$result = $_SESSION['pro_request_result'] ?? null;
unset($_SESSION['pro_request_result']);
render_header('PAI-DOMEN Pro');
?>
<section class="section-heading"><div><span class="eyebrow">РАСШИРЕННЫЙ ТАРИФ</span><h1>💎 PAI-DOMEN Pro</h1><p>Дополнительные инструменты для медицинских организаций и их сотрудников</p></div><span class="status-pill"><?= $paymentReady ? 'Подключение по заявке' : 'Пока недоступна' ?></span></section>
<?php if($result): ?>
<div class="panel pro-result"><div class="eyebrow">ЗАЯВКА СОЗДАНА</div><h2><?=e($result['request_code']??'')?></h2><p><?=e($result['status']??'Заявка принята')?></p><p><b>Сообщение для перевода:</b></p><div class="payment-message"><code><?=e($result['payment_message']??'')?></code></div>
<?php if(!empty($result['payment_ready'])): ?><div class="alert info">Перевод по ЮMoney на номер <b><?=e($result['payment_phone'])?></b>, сумма <b><?=e($result['amount'])?> ₽</b>. Укажите это сообщение в комментарии к переводу. После оплаты заполните сведения о переводе ниже. Платёж проверяется администратором вручную.</div>
<form method="post" action="actions/pro-payment-submit.php" class="form-grid"><?=csrf_field()?><input type="hidden" name="request_code" value="<?=e($result['request_code'])?>"><label>Рабочая почта, указанная в заявке<input type="email" name="email" required></label><label>Сумма перевода, ₽<input type="number" name="amount" step="0.01" min="1" value="<?=e($result['amount'])?>" required></label><label>Номер операции / ID перевода<input name="transfer_reference" maxlength="120" required></label><label>Дата перевода<input type="date" name="transfer_date" value="<?=date('Y-m-d')?>" required></label><button class="btn btn-green">Передать данные платежа на проверку</button></form>
<?php else: ?><div class="alert warning">Pro пока недоступна для оплаты. Заявка сохранена как запрос на подключение/уведомление. Не переводите деньги до появления подтверждённых реквизитов и тарифа.</div><?php endif; ?></div>
<?php endif; ?>
<div class="pro-feature-grid">
 <article class="pro-feature"><span>📊</span><h2>Расширенная аналитика</h2><p>Дополнительные отчёты, сводки и инструменты контроля организации.</p><small>Планируется</small></article>
 <article class="pro-feature"><span>🧼</span><h2>«СанСанара»</h2><p>Отдельный модуль. Перечень функций и точное название будут утверждены до запуска.</p><small>Планируется</small></article>
 <article class="pro-feature"><span>🏥</span><h2>Расширенные инструменты организаций</h2><p>Дополнительные настройки, роли и рабочие процессы для подключённых учреждений.</p><small>Планируется</small></article>
 <article class="pro-feature"><span>🔗</span><h2>Интеграции и автоматизация</h2><p>Подключение внешних сервисов и дополнительные сценарии обмена данными.</p><small>Планируется</small></article>
</div>
<div class="panel"><h2>Статус доступа</h2>
<?php if(!$proOpen): ?><div class="alert warning"><b>PAI-DOMEN Pro пока недоступна.</b> Сейчас можно оставить заявку в лист ожидания. Приём оплаты не открыт.</div>
<?php elseif(!$paymentReady): ?><div class="alert warning"><b>Подключение Pro ещё не настроено.</b> Администратор должен указать утверждённую стоимость и полный номер получателя. Заявка будет сохранена без приёма оплаты.</div>
<?php else: ?><div class="alert success"><b>Приём заявок Pro открыт.</b> Стоимость: <?=e(number_format((float)$proPrice,2,',',' '))?> ₽. Перевод по телефону через ЮMoney сверяется вручную.</div><?php endif; ?>
<h2>Оставить заявку организации</h2>
<form method="post" action="actions/pro-request-submit.php" class="form-grid"><?=csrf_field()?>
<label class="span-2">Полное наименование организации<input name="organization" maxlength="250" required></label>
<label>ИНН организации<input name="inn" inputmode="numeric" pattern="[0-9]{10}([0-9]{2})?" maxlength="12" required></label>
<label>ФИО контактного лица<input name="contact_name" maxlength="180" required></label>
<label>Рабочая почта<input type="email" name="email" maxlength="190" required></label>
<label>Телефон для связи<input type="tel" name="phone" maxlength="40" required></label>
<label class="span-2">Комментарий<textarea name="message" rows="3" maxlength="1200" placeholder="Какие возможности планируете использовать?"></textarea></label>
<label class="span-2 checkline"><input type="checkbox" name="consent" value="1" required> Согласен на обработку контактных данных для рассмотрения заявки.</label>
<button class="btn btn-green"><?= $paymentReady ? 'Создать заявку на Pro' : 'Встать в очередь Pro' ?></button>
</form>
<p class="tiny muted">Не указывайте данные пациентов, диагнозы, паспортные сведения или медицинские документы в заявке.</p>
</div>
<?php render_footer(); ?>
