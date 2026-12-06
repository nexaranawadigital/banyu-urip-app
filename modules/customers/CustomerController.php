<?php
declare(strict_types=1);

class CustomerController
{
    public static function handleCreate(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
            Helper::redirect('customers');
        }

        $type        = ($_POST['customer_type'] ?? 'B2C') === 'B2B' ? 'B2B' : 'B2C';
        $name        = trim((string)($_POST['name'] ?? ''));
        $picName     = trim((string)($_POST['pic_name'] ?? ''));
        $phoneWa     = trim((string)($_POST['phone_wa'] ?? ''));
        $email       = trim((string)($_POST['email'] ?? ''));
        $address     = trim((string)($_POST['address'] ?? ''));
        $mapsUrl     = trim((string)($_POST['maps_url'] ?? ''));
        $customPrice = trim((string)($_POST['custom_price_per_tank'] ?? ''));
        $creditLimit = max(0, (float)preg_replace('/[^0-9]/', '', (string)($_POST['credit_limit'] ?? '0')));
        $termsDays   = max(0, (int)($_POST['payment_terms_days'] ?? 0));

        if ($name === '' || $phoneWa === '' || $address === '') {
            Helper::setFlash('error', 'Nama pelanggan, nomor WhatsApp, dan alamat pengiriman wajib diisi.');
            Helper::redirect('customers');
        }

        // Jika B2C, pastikan plafon tempo 0 agar tidak terjadi piutang tanpa kontrak
        if ($type === 'B2C') {
            $creditLimit = 0;
            $termsDays   = 0;
        }

        $priceVal = null;
        if ($customPrice !== '') {
            $cleanPrice = (float)preg_replace('/[^0-9]/', '', $customPrice);
            if ($cleanPrice > 0) {
                $priceVal = $cleanPrice;
            }
        }

        // Buat kode pelanggan otomatis (contoh: B2B-0001 atau B2C-0001)
        $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM customers")->fetchColumn();
        $customerCode = $type . '-' . str_pad((string)$nextId, 4, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare(
            "INSERT INTO customers 
            (customer_code, customer_type, name, pic_name, phone_wa, email, address, maps_url, custom_price_per_tank, credit_limit, payment_terms_days, is_active) 
            VALUES (:code, :type, :name, :pic, :wa, :email, :addr, :maps, :price, :limit, :terms, 1)"
        );
        $stmt->execute([
            'code'  => $customerCode,
            'type'  => $type,
            'name'  => $name,
            'pic'   => $picName !== '' ? $picName : null,
            'wa'    => $phoneWa,
            'email' => $email !== '' ? $email : null,
            'addr'  => $address,
            'maps'  => $mapsUrl !== '' ? $mapsUrl : null,
            'price' => $priceVal,
            'limit' => $creditLimit,
            'terms' => $termsDays,
        ]);

        Security::logEvent($pdo, (int)Auth::user()['id'], 'CREATE_CUSTOMER', "Menambahkan pelanggan {$customerCode} - {$name} ({$type})");
        Helper::setFlash('success', "Pelanggan '{$name}' ({$customerCode}) berhasil ditambahkan.");
        Helper::redirect('customers');
    }

    public static function handleToggleStatus(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Permintaan tidak valid.');
            Helper::redirect('customers');
        }

        $id = (int)($_POST['customer_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE customers SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
        $stmt->execute(['id' => $id]);

        Helper::setFlash('success', 'Status aktif pelanggan berhasil diperbarui.');
        Helper::redirect('customers');
    }
}