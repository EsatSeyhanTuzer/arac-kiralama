<?php
/**
 * includes/storage.php
 * JSON dosyalarından veri okuma / yazma katmanı (veritabanı yerine).
 *
 * Güvenlik kuralları:
 *  - Yazma işlemleri data/.lock dosyasıyla kilitlenir (aynı anda iki istek veriyi bozmasın).
 *  - JSON bozuk veya dosya okunamıyorsa istisna fırlatılır; mevcut veri BOŞ LİSTEYLE EZİLMEZ.
 *  - Yazma önce geçici dosyaya yapılır, sonra asıl dosyanın yerine taşınır (yarım yazma riskini azaltır).
 */

declare(strict_types=1);

/** Veri katmanı hatası. Sayfalar bunu yakalayıp kullanıcıya anlaşılır mesaj gösterir. */
class StorageException extends RuntimeException
{
}

/**
 * JSON dosyasını okur ve diziye çevirir.
 * Dosya yoksa boş liste ile oluşturur; BOZUKSA istisna fırlatır (üzerine yazmaz).
 */
function json_read(string $file): array
{
    if (!file_exists($file)) {
        if (@file_put_contents($file, "[]\n", LOCK_EX) === false) {
            throw new StorageException('Veri dosyası oluşturulamadı: ' . basename($file));
        }
        return [];
    }

    $raw = @file_get_contents($file);
    if ($raw === false) {
        throw new StorageException('Veri dosyası okunamadı: ' . basename($file));
    }

    // UTF-8 BOM varsa temizle (Windows editörleri ekleyebilir)
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;

    if (trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        throw new StorageException(
            'Veri dosyasındaki JSON bozuk (' . basename($file) . '). Mevcut veri korunmuştur; dosyayı düzeltin.'
        );
    }
    return $data;
}

/** Diziyi JSON olarak güvenli şekilde dosyaya yazar (geçici dosya + taşıma). */
function json_write(string $file, array $data): void
{
    $json = json_encode(
        array_values($data),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );

    $tmp = $file . '.tmp';
    if (@file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
        throw new StorageException('Veri dosyasına yazılamadı. data/ klasörünün yazma izni olduğundan emin olun.');
    }
    // rename() hedef dosyayı atomik olarak değiştirir; olmazsa doğrudan yazmayı dene.
    if (!@rename($tmp, $file)) {
        $ok = @file_put_contents($file, $json . "\n", LOCK_EX);
        @unlink($tmp);
        if ($ok === false) {
            throw new StorageException('Veri dosyası güncellenemedi.');
        }
    }
}

/**
 * Okuma-değiştirme-yazma işlemini tek kilit altında yapar.
 * $callback(array $current): array  -> yeni listeyi döndürür.
 * $callback içinde istisna fırlatılırsa dosyaya HİÇBİR ŞEY yazılmaz.
 */
function json_transaction(string $file, callable $callback): mixed
{
    $lock = @fopen(LOCK_FILE, 'c');
    if ($lock === false) {
        throw new StorageException('Kilit dosyası açılamadı. data/ klasörünün yazma izni olduğundan emin olun.');
    }
    try {
        flock($lock, LOCK_EX);
        $current = json_read($file);
        $result  = $callback($current);   // [yeniListe, dönüşDeğeri]
        [$newList, $returnValue] = $result;
        json_write($file, $newList);
        return $returnValue;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

// ---------------------------------------------------------------------------
// Araç işlemleri (CRUD)
// ---------------------------------------------------------------------------

/** READ: Tüm araçları döndürür. */
function vehicles_all(): array
{
    return json_read(VEHICLES_FILE);
}

/** READ: Tek araç. Bulunamazsa null. */
function vehicle_find(string $id): ?array
{
    foreach (vehicles_all() as $vehicle) {
        if (($vehicle['id'] ?? null) === $id) {
            return $vehicle;
        }
    }
    return null;
}

/** Plaka başka bir araçta var mı? ($exceptId düzenlenen aracın kendisini hariç tutar) */
function plate_exists(array $vehicles, string $plate, ?string $exceptId = null): bool
{
    $needle = normalize_plate($plate);
    foreach ($vehicles as $v) {
        if ($exceptId !== null && ($v['id'] ?? '') === $exceptId) {
            continue;
        }
        if (normalize_plate((string) ($v['plaka'] ?? '')) === $needle) {
            return true;
        }
    }
    return false;
}

/** Benzersiz araç ID'si üretir (listede olmayan bir değer bulana kadar dener). */
function generate_vehicle_id(array $vehicles): string
{
    $existing = array_column($vehicles, 'id');
    do {
        $id = 'arac_' . bin2hex(random_bytes(6));
    } while (in_array($id, $existing, true));
    return $id;
}

/**
 * CREATE: Yeni araç ekler. Doğrulanmış alanlar beklenir.
 * Plaka tekrarında StorageException fırlatır.
 */
function vehicle_create(array $fields): array
{
    return json_transaction(VEHICLES_FILE, function (array $vehicles) use ($fields) {
        if (plate_exists($vehicles, $fields['plaka'])) {
            throw new StorageException('Bu plaka ile kayıtlı başka bir araç zaten var.');
        }
        $now     = date('Y-m-d H:i:s');
        $vehicle = ['id' => generate_vehicle_id($vehicles)] + $fields + [
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $vehicles[] = $vehicle;
        return [$vehicles, $vehicle];
    });
}

/** UPDATE: Var olan aracı günceller. Yeni kayıt OLUŞTURMAZ; yoksa hata verir. */
function vehicle_update(string $id, array $fields): array
{
    return json_transaction(VEHICLES_FILE, function (array $vehicles) use ($id, $fields) {
        foreach ($vehicles as $index => $v) {
            if (($v['id'] ?? null) !== $id) {
                continue;
            }
            if (plate_exists($vehicles, $fields['plaka'], $id)) {
                throw new StorageException('Bu plaka ile kayıtlı başka bir araç zaten var.');
            }
            $vehicles[$index] = array_merge($v, $fields, [
                'id'         => $v['id'],                       // ID asla değişmez
                'created_at' => $v['created_at'] ?? date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return [$vehicles, $vehicles[$index]];
        }
        throw new StorageException('Güncellenmek istenen araç bulunamadı.');
    });
}

/** DELETE: Yalnızca verilen ID'li aracı siler; diğerlerine dokunmaz. */
function vehicle_delete(string $id): array
{
    return json_transaction(VEHICLES_FILE, function (array $vehicles) use ($id) {
        $deleted = null;
        $kept    = [];
        foreach ($vehicles as $v) {
            if (($v['id'] ?? null) === $id && $deleted === null) {
                $deleted = $v;
                continue;
            }
            $kept[] = $v;
        }
        if ($deleted === null) {
            throw new StorageException('Silinmek istenen araç bulunamadı.');
        }
        return [$kept, $deleted];
    });
}

// ---------------------------------------------------------------------------
// Dashboard istatistikleri (her çağrıda JSON'dan hesaplanır, sabit veri yok)
// ---------------------------------------------------------------------------
function vehicle_stats(array $vehicles): array
{
    $stats = [
        'total'           => count($vehicles),
        'Müsait'          => 0,
        'Kirada'          => 0,
        'Bakımda'         => 0,
        'fleet_value'     => 0.0,   // Tüm araçların günlük fiyatları toplamı
        'rented_income'   => 0.0,   // Şu an kirada olan araçların günlük getirisi
        'available_value' => 0.0,   // Müsait araçların günlük potansiyeli
    ];
    foreach ($vehicles as $v) {
        $status = $v['durum'] ?? '';
        $price  = (float) ($v['fiyat'] ?? 0);
        if (isset($stats[$status])) {
            $stats[$status]++;
        }
        $stats['fleet_value'] += $price;
        if ($status === 'Kirada') {
            $stats['rented_income'] += $price;
        } elseif ($status === 'Müsait') {
            $stats['available_value'] += $price;
        }
    }
    return $stats;
}

/** En son eklenen N araç (created_at'e göre). */
function recent_vehicles(array $vehicles, int $limit = 5): array
{
    usort($vehicles, fn($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
    return array_slice($vehicles, 0, $limit);
}

// ---------------------------------------------------------------------------
// Kullanıcı işlemleri
// ---------------------------------------------------------------------------
function user_find_by_username(string $username): ?array
{
    foreach (json_read(USERS_FILE) as $user) {
        if (strcasecmp((string) ($user['username'] ?? ''), $username) === 0) {
            return $user;
        }
    }
    return null;
}
