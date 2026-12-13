<?php
/**
 * includes/vehicle-form.php
 * Ekleme ve düzenleme sayfalarının ortak formu.
 *
 * Beklenen değişkenler:
 *   $formAction : formun gönderileceği adres
 *   $values     : alan değerleri (dizi)
 *   $errors     : sunucu doğrulama hataları (alan => mesaj)
 *   $submitText : gönder butonu yazısı
 *   $editing    : true ise düzenleme modu (gizli id alanı eklenir)
 *   $vehicleId  : düzenlenen aracın ID'si
 */
$err = fn(string $f): string => isset($errors[$f]) ? '<small class="field-error show" data-error-for="' . e($f) . '">' . e($errors[$f]) . '</small>'
                                                    : '<small class="field-error" data-error-for="' . e($f) . '"></small>';
$cls = fn(string $f): string => isset($errors[$f]) ? ' has-error' : '';
$maxYear = (int) date('Y') + 1;
?>
<form method="post" action="<?= e($formAction) ?>" class="form-card" novalidate data-vehicle-form
      data-max-year="<?= e($maxYear) ?>">
    <?= csrf_field() ?>
    <?php if (!empty($editing)): ?>
        <input type="hidden" name="id" value="<?= e($vehicleId) ?>">
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="flash flash-error" role="alert">
            <span>Formda hatalar var, işaretli alanları düzeltin.</span>
        </div>
    <?php endif; ?>

    <div class="form-grid">
        <div class="field<?= $cls('marka') ?>">
            <label for="marka">Marka <em>*</em></label>
            <input type="text" id="marka" name="marka" value="<?= e($values['marka']) ?>" maxlength="40" required placeholder="Örn: Renault">
            <?= $err('marka') ?>
        </div>

        <div class="field<?= $cls('model') ?>">
            <label for="model">Model <em>*</em></label>
            <input type="text" id="model" name="model" value="<?= e($values['model']) ?>" maxlength="60" required placeholder="Örn: Clio">
            <?= $err('model') ?>
        </div>

        <div class="field<?= $cls('yil') ?>">
            <label for="yil">Model yılı <em>*</em></label>
            <input type="number" id="yil" name="yil" value="<?= e($values['yil']) ?>" min="1980" max="<?= e($maxYear) ?>" step="1" required placeholder="<?= e(date('Y')) ?>">
            <?= $err('yil') ?>
        </div>

        <div class="field<?= $cls('plaka') ?>">
            <label for="plaka">Plaka <em>*</em></label>
            <input type="text" id="plaka" name="plaka" value="<?= e($values['plaka']) ?>" maxlength="14" required placeholder="34 ABC 123" style="text-transform: uppercase">
            <?= $err('plaka') ?>
        </div>

        <div class="field<?= $cls('yakit') ?>">
            <label for="yakit">Yakıt türü <em>*</em></label>
            <select id="yakit" name="yakit" required>
                <option value="">Seçiniz</option>
                <?php foreach (FUEL_OPTIONS as $o): ?>
                    <option value="<?= e($o) ?>" <?= $values['yakit'] === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('yakit') ?>
        </div>

        <div class="field<?= $cls('vites') ?>">
            <label for="vites">Vites türü <em>*</em></label>
            <select id="vites" name="vites" required>
                <option value="">Seçiniz</option>
                <?php foreach (GEAR_OPTIONS as $o): ?>
                    <option value="<?= e($o) ?>" <?= $values['vites'] === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('vites') ?>
        </div>

        <div class="field<?= $cls('fiyat') ?>">
            <label for="fiyat">Günlük fiyat (₺) <em>*</em></label>
            <input type="number" id="fiyat" name="fiyat" value="<?= e($values['fiyat']) ?>" min="0.01" step="0.01" required placeholder="1500">
            <?= $err('fiyat') ?>
        </div>

        <div class="field<?= $cls('durum') ?>">
            <label for="durum">Durum <em>*</em></label>
            <select id="durum" name="durum" required>
                <?php foreach (STATUS_OPTIONS as $o): ?>
                    <option value="<?= e($o) ?>" <?= $values['durum'] === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('durum') ?>
        </div>

        <div class="field full<?= $cls('gorsel') ?>">
            <label for="gorsel">Görsel <span class="optional">(isteğe bağlı)</span></label>
            <div class="image-row">
                <div class="grow">
                    <input type="text" id="gorsel" name="gorsel" value="<?= e($values['gorsel']) ?>" maxlength="500"
                           placeholder="https://… veya assets/images/car-blue.svg">
                    <small class="hint">İnternet adresi ya da <code>assets/images/</code> altındaki dosya yolu. Boş bırakılırsa varsayılan görsel kullanılır.</small>
                    <?= $err('gorsel') ?>
                </div>
                <img class="form-preview" id="image-preview" src="<?= e($values['gorsel'] !== '' ? $values['gorsel'] : PLACEHOLDER_IMAGE) ?>"
                     alt="Görsel önizleme" referrerpolicy="no-referrer" data-fallback-img>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <a href="vehicles.php" class="btn btn-secondary">İptal</a>
        <button type="submit" class="btn btn-primary"><?= e($submitText) ?></button>
    </div>
</form>
