<?php
/**
 * includes/validation.php
 * Araç formu için SUNUCU TARAFI doğrulama.
 * (JavaScript doğrulaması kullanıcı deneyimi içindir; asıl güvenlik burasıdır.)
 */

declare(strict_types=1);

/**
 * Ham form verisini (genellikle $_POST) doğrular ve temizler.
 *
 * @return array{0: array<string,mixed>, 1: array<string,string>}
 *         [temizlenmişVeri, hatalar]  -- hatalar boşsa veri güvenle kaydedilebilir.
 */
function validate_vehicle_input(array $input): array
{
    $errors = [];

    // Alanlar metin/sayı olmalı; dizi gibi beklenmeyen bir tür (örn. marka[]=x) gelirse reddedilir.
    foreach (['marka', 'model', 'yil', 'plaka', 'yakit', 'vites', 'fiyat', 'durum', 'gorsel'] as $field) {
        if (isset($input[$field]) && !is_scalar($input[$field])) {
            $errors[$field] = 'Geçersiz veri türü gönderildi.';
            $input[$field] = '';
        }
    }

    $marka  = trim((string) ($input['marka'] ?? ''));
    $model  = trim((string) ($input['model'] ?? ''));
    $yilRaw = trim((string) ($input['yil'] ?? ''));
    $plaka  = trim((string) ($input['plaka'] ?? ''));
    $yakit  = trim((string) ($input['yakit'] ?? ''));
    $vites  = trim((string) ($input['vites'] ?? ''));
    $fiyatR = trim((string) ($input['fiyat'] ?? ''));
    $durum  = trim((string) ($input['durum'] ?? ''));
    $gorsel = trim((string) ($input['gorsel'] ?? ''));

    // Marka
    if ($marka === '') {
        $errors['marka'] = 'Marka boş bırakılamaz.';
    } elseif (mb_strlen($marka) > 40) {
        $errors['marka'] = 'Marka en fazla 40 karakter olabilir.';
    }

    // Model
    if ($model === '') {
        $errors['model'] = 'Model boş bırakılamaz.';
    } elseif (mb_strlen($model) > 60) {
        $errors['model'] = 'Model en fazla 60 karakter olabilir.';
    }

    // Model yılı
    $maxYear = (int) date('Y') + 1;
    if ($yilRaw === '') {
        $errors['yil'] = 'Model yılı boş bırakılamaz.';
        $yil = 0;
    } elseif (!preg_match('/^\d{4}$/', $yilRaw)) {
        $errors['yil'] = 'Model yılı 4 haneli geçerli bir sayı olmalıdır.';
        $yil = 0;
    } else {
        $yil = (int) $yilRaw;
        if ($yil < 1980 || $yil > $maxYear) {
            $errors['yil'] = "Model yılı 1980 ile {$maxYear} arasında olmalıdır.";
        }
    }

    // Plaka (Türk plaka biçimi: il kodu 01-81 + 1-3 harf + 2-4 rakam)
    $plateNorm = normalize_plate($plaka);
    if ($plaka === '') {
        $errors['plaka'] = 'Plaka boş bırakılamaz.';
    } elseif (!preg_match('/^(0[1-9]|[1-7][0-9]|8[01])[A-Z]{1,3}\d{2,4}$/', $plateNorm)) {
        $errors['plaka'] = 'Geçerli bir plaka girin (örn: 34 ABC 123).';
    } else {
        // Okunaklı biçime çevir: 34ABC123 => 34 ABC 123
        preg_match('/^(\d{2})([A-Z]{1,3})(\d{2,4})$/', $plateNorm, $m);
        $plaka = $m[1] . ' ' . $m[2] . ' ' . $m[3];
    }

    // Yakıt / vites / durum: yalnızca izin verilen değerler
    if (!in_array($yakit, FUEL_OPTIONS, true)) {
        $errors['yakit'] = 'Geçerli bir yakıt türü seçin.';
    }
    if (!in_array($vites, GEAR_OPTIONS, true)) {
        $errors['vites'] = 'Geçerli bir vites türü seçin.';
    }
    if (!in_array($durum, STATUS_OPTIONS, true)) {
        $errors['durum'] = 'Geçersiz araç durumu. Müsait, Kirada veya Bakımda seçilmelidir.';
    }

    // Günlük fiyat
    $fiyat = 0.0;
    if ($fiyatR === '') {
        $errors['fiyat'] = 'Günlük kiralama fiyatı boş bırakılamaz.';
    } else {
        $normalized = str_replace(',', '.', $fiyatR);
        if (!is_numeric($normalized)) {
            $errors['fiyat'] = 'Günlük fiyat sayısal bir değer olmalıdır.';
        } else {
            $fiyat = round((float) $normalized, 2);
            if ($fiyat < 0) {
                $errors['fiyat'] = 'Günlük fiyat negatif olamaz.';
            } elseif ($fiyat == 0.0) {
                $errors['fiyat'] = 'Günlük fiyat 0\'dan büyük olmalıdır.';
            } elseif ($fiyat > 1000000) {
                $errors['fiyat'] = 'Günlük fiyat çok yüksek görünüyor.';
            }
        }
    }

    // Görsel: boş olabilir; doluysa http(s) URL veya assets/images/ altında yerel yol olmalı
    if ($gorsel !== '') {
        $isUrl   = filter_var($gorsel, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $gorsel);
        $isLocal = preg_match('#^assets/images/[A-Za-z0-9_\-./]+\.(png|jpe?g|webp|gif|svg)$#i', $gorsel)
                   && strpos($gorsel, '..') === false;
        if (!$isUrl && !$isLocal) {
            $errors['gorsel'] = 'Görsel, http(s) ile başlayan bir URL veya assets/images/ altında bir dosya yolu olmalıdır.';
        } elseif (mb_strlen($gorsel) > 500) {
            $errors['gorsel'] = 'Görsel adresi çok uzun.';
        }
    }

    $clean = [
        'marka'  => $marka,
        'model'  => $model,
        'yil'    => $yil,
        'plaka'  => $plaka,
        'yakit'  => $yakit,
        'vites'  => $vites,
        'fiyat'  => $fiyat,
        'durum'  => $durum,
        'gorsel' => $gorsel,
    ];
    return [$clean, $errors];
}
