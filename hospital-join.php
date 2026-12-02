<?php
require_once __DIR__.'/app/bootstrap.php';
render_header('Подключение медицинской организации');
?>
<section class="section-heading"><div><span class="eyebrow">МИС ДЛЯ МЕДИЦИНСКИХ ОРГАНИЗАЦИЙ</span><h1>Подключение больницы или клиники</h1><p>Оставьте заявку для проверки организации и лицензионных сведений.</p></div></section>
<div class="panel hospital-join-panel"><?php if (setting("hospital_registration_enabled","1")!=="1"): ?><div class="alert warning"><b>Приём заявок временно приостановлен.</b> Обратитесь к администратору платформы по контактам ниже.</div><?php else: ?><div class="alert success"><b>Приём заявок открыт.</b> Заполните анкету организации. Заявка поступит на ручную проверку администратору.</div><?php endif; ?><div class="alert info">Заявка не создаёт доступ к медицинским данным. Подключение возможно после проверки лицензии, договора, модели обработки данных и выделения изолированного контура организации.</div>

<?php if (setting("hospital_registration_enabled","1")==="1"): ?><form method="post" action="actions/hospital-join-submit.php" enctype="multipart/form-data" class="form-grid">
<?=csrf_field()?>
<label class="span-2">Полное наименование организации *<input name="organization" required maxlength="250"></label>
<label>ИНН *<input name="inn" required inputmode="numeric" pattern="[0-9]{10}([0-9]{2})?" maxlength="12"></label>
<label>ОГРН *<input name="ogrn" required inputmode="numeric" pattern="[0-9]{13}([0-9]{2})?" maxlength="15"></label>
<label class="span-2">Юридический адрес *<input name="legal_address" required maxlength="500"></label>
<label>Номер медицинской лицензии *<input name="license_number" required maxlength="120"></label>
<label>Дата выдачи лицензии<input name="license_date" type="date"></label>
<label>ФИО контактного лица *<input name="contact_name" required maxlength="200"></label>
<label>Должность<input name="contact_position" maxlength="120"></label>
<label>Рабочая почта *<input type="email" name="email" required maxlength="190"></label>
<label>Телефон *<input name="phone" required maxlength="40"></label>
<label class="span-2">Копия лицензии (PDF/JPG/PNG, до 10 МБ) *<input type="file" name="license_file" accept=".pdf,.jpg,.jpeg,.png" required></label>
<label class="span-2 checkline"><input type="checkbox" name="consent" value="1" required> Подтверждаю полномочия на подачу заявки и согласие на обработку контактных данных для рассмотрения заявки.</label>
<button class="btn btn-green">Отправить заявку на проверку</button>
</form><?php endif; ?></div>
<?php render_footer(); ?>