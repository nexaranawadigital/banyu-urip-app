<?php
declare(strict_types=1);

class FleetController
{
    public static function handleUpdateTruck(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('fleet');
        }

        $truckId    = (int)($_POST['truck_id'] ?? 0);
        $plate      = strtoupper(trim((string)($_POST['plate_number'] ?? '')));
        $truckName  = trim((string)($_POST['truck_name'] ?? ''));
        $capacity   = max(1000, (int)($_POST['capacity_liters'] ?? 8000));
        $driverId   = (int)($_POST['default_driver_id'] ?? 0);
        $status     = $_POST['status'] ?? 'available';
        $notes      = trim((string)($_POST['notes'] ?? ''));

        if ($truckId <= 0 || $plate === '' || $truckName === '') {
            Helper::setFlash('error', 'Plat nomor dan nama armada wajib diisi.');
            Helper::redirect('fleet');
        }

        if (!in_array($status, ['available', 'on_delivery', 'maintenance'], true)) {
            $status = 'available';
        }

        $stmt = $pdo->prepare(
            "UPDATE trucks 
             SET plate_number = :plate, truck_name = :name, capacity_liters = :cap, 
                 default_driver_id = :driver, status = :status, notes = :notes 
             WHERE id = :id"
        );
        $stmt->execute([
            'plate'  => $plate,
            'name'   => $truckName,
            'cap'    => $capacity,
            'driver' => $driverId > 0 ? $driverId : null,
            'status' => $status,
            'notes'  => $notes !== '' ? $notes : null,
            'id'     => $truckId,
        ]);

        Security::logEvent($pdo, (int)Auth::user()['id'], 'UPDATE_TRUCK', "Memperbarui data armada {$plate} ({$status})");
        Helper::setFlash('success', "Data armada {$plate} berhasil diperbarui.");
        Helper::redirect('fleet');
    }
}