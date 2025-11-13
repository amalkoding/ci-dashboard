<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use App\Models\TemuanModel;
use App\Models\UnitModel;
use App\Models\BidangModel;
use CodeIgniter\I18n\Time;

class Dashboard extends Controller
{
    public function index()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/auth/login');
        }

        $role = session()->get('role');
        $user_id = session()->get('user_id');
        $unitModel = new UnitModel();

        // Ambil unit_id jika role unit_kerja
        $unit_id = null;
        if ($role === 'unit_kerja') {
            $unit = $unitModel->where('user_id', $user_id)->first();
            if ($unit) {
                $unit_id = $unit['id'];
            }
        }

        $temuanModel = new TemuanModel();
        $bidangModel = new BidangModel();
        $currentDate = Time::today();
        $todayStr = $currentDate->toDateString(); // '2025-11-08'

        $statusOrder = [
            'SESUAI REKOMENDASI',
            'DALAM PROSES TINDAK LANJUT',
            'BELUM DI TINDAKLANJUTI',
            'TIDAK DAPAT DI TINDAK LANJUT',
        ];
        $statusMap = [1 => 'BELUM DI TINDAKLANJUTI', 2 => 'DALAM PROSES TINDAK LANJUT', 3 => 'SESUAI REKOMENDASI', 4 => 'TIDAK DAPAT DI TINDAK LANJUT'];

        // Filter logic
        $filterField = null;
        $filterValue = null;
        if ($role === 'unit_kerja' && $unit_id) {
            $filterField = 'unit_kerja_terkait_id';
            $filterValue = (int)$unit_id;
        } elseif ($role === 'auditor' && $user_id) {
            $filterField = 'auditor_id';
            $filterValue = (int)$user_id;
        }

        $extraFilter = ($filterField !== null) ? " AND {$filterField} = {$filterValue}" : '';

        // =================================================================
        // COUNTS FOR INFOBOXES
        // =================================================================
        $totalTemuanQuery = "SELECT COUNT(*) as total FROM temuans WHERE nominal > 0 {$extraFilter}";
        $totalTemuan = $temuanModel->query($totalTemuanQuery)->getRowArray()['total'] ?? 0;

        $belumDitindakQuery = "SELECT COUNT(*) as total FROM temuans WHERE status_spi = 'BELUM DI TINDAKLANJUTI' AND nominal > 0 {$extraFilter}";
        $belumDitindak = $temuanModel->query($belumDitindakQuery)->getRowArray()['total'] ?? 0;

        $sudahDitindakQuery = "SELECT COUNT(*) as total FROM temuans WHERE status_spi IN ('DALAM PROSES TINDAK LANJUT', 'SESUAI REKOMENDASI', 'TIDAK DAPAT DI TINDAK LANJUT') AND nominal > 0 {$extraFilter}";
        $sudahDitindak = $temuanModel->query($sudahDitindakQuery)->getRowArray()['total'] ?? 0;

        // =================================================================
        // 1-2. PIE – TOTAL TEMUAN BERDASARKAN RUPIAH/JUMLAH KEG (Admin vs Keu)
        // Pie 1: Distribusi Rupiah Admin vs Keu (2 slices)
        // Pie 2: Distribusi Jumlah Keg Admin vs Keu (2 slices)
        // =================================================================
        $totalAdminQuery = "
            SELECT SUM(nominal) AS total_rp, SUM(jumlah_keg) AS total_keg
            FROM temuans
            WHERE jenis_temuan = 'administrasi' AND nominal > 0 {$extraFilter}
        ";
        $totalAdmin = $temuanModel->query($totalAdminQuery)->getRowArray() ?: ['total_rp' => 0, 'total_keg' => 0];

        $totalKeuQuery = "
            SELECT SUM(nominal) AS total_rp, SUM(jumlah_keg) AS total_keg
            FROM temuans
            WHERE jenis_temuan = 'keuangan' AND nominal > 0 {$extraFilter}
        ";
        $totalKeu = $temuanModel->query($totalKeuQuery)->getRowArray() ?: ['total_rp' => 0, 'total_keg' => 0];

        $pieTotalRpData = [
            ['label' => 'Administratif', 'value' => (float)$totalAdmin['total_rp']],
            ['label' => 'Keuangan', 'value' => (float)$totalKeu['total_rp']],
        ];
        $pieTotalKegData = [
            ['label' => 'Administratif', 'value' => (int)$totalAdmin['total_keg']],
            ['label' => 'Keuangan', 'value' => (int)$totalKeu['total_keg']],
        ];

        // =================================================================
        // 3-4. PIE – BERDASARKAN STATUS UNTUK ADMIN/KEU (Rupiah)
        // Pie 3: Admin per Status
        // Pie 4: Keu per Status
        // =================================================================
        $pieAdminStatusQuery = "
            SELECT status_spi, SUM(nominal) AS total_nominal
            FROM temuans
            WHERE jenis_temuan = 'administrasi' AND nominal > 0 {$extraFilter}
            GROUP BY status_spi
            ORDER BY FIELD(status_spi, '" . implode("','", $statusOrder) . "')
        ";
        $pieAdminStatus = $temuanModel->query($pieAdminStatusQuery)->getResultArray();
        $pieAdminStatusData = array_map(function ($item) {
            return ['label' => $item['status_spi'], 'value' => (float)$item['total_nominal']];
        }, $pieAdminStatus);

        $pieKeuStatusQuery = "
            SELECT status_spi, SUM(nominal) AS total_nominal
            FROM temuans
            WHERE jenis_temuan = 'keuangan' AND nominal > 0 {$extraFilter}
            GROUP BY status_spi
            ORDER BY FIELD(status_spi, '" . implode("','", $statusOrder) . "')
        ";
        $pieKeuStatus = $temuanModel->query($pieKeuStatusQuery)->getResultArray();
        $pieKeuStatusData = array_map(function ($item) {
            return ['label' => $item['status_spi'], 'value' => (float)$item['total_nominal']];
        }, $pieKeuStatus);

        // =================================================================
        // TABEL 1: YANG BELUM MENYELESAIKAN TEMUAN (per Unit Kerja, fokus status belum selesai, tapi tampilkan semua status)
        // =================================================================
        $unitExtraFilter = ($filterField !== null) ? " WHERE t.{$filterField} = {$filterValue}" : '';
        $unitQuery = "
            SELECT u.nama_unit, t.status_spi, SUM(t.nominal) AS total_nominal
            FROM temuans t
            LEFT JOIN units u ON u.id = t.unit_kerja_terkait_id
            {$unitExtraFilter}
            GROUP BY u.nama_unit, t.status_spi
            ORDER BY u.nama_unit, FIELD(t.status_spi, '" . implode("','", $statusOrder) . "')
        ";
        $rawUnits = $temuanModel->query($unitQuery)->getResultArray();

        $unitKerja = [];
        $totalStatus = array_fill_keys($statusOrder, 0);
        foreach ($rawUnits as $r) {
            $nama = $r['nama_unit'] ?: 'Tidak Diketahui';
            if (!isset($unitKerja[$nama])) {
                $unitKerja[$nama] = ['nama' => $nama, 'status' => array_fill_keys($statusOrder, 0)];
            }
            $unitKerja[$nama]['status'][$r['status_spi']] = (float)$r['total_nominal'];
            $totalStatus[$r['status_spi']] += (float)$r['total_nominal'];
        }
        $unitKerja = array_values($unitKerja);
        $grandTotal = array_sum($totalStatus);
        $persentase = [];
        foreach ($totalStatus as $status => $val) {
            $persentase[$status] = $grandTotal > 0 ? round(($val / $grandTotal) * 100, 2) : 0;
        }

        // =================================================================
        // TABEL 2: EWS (Early Warning System) - Diubah ke detail per temuan dengan kolom tanggal dan H-15
        // Fokus pada status belum selesai, dan filter yang jangka_waktu NULL atau <= today + 15 hari (mendekati deadline atau overdue)
        // =================================================================
        $ewsExtraFilter = ($filterField !== null) ? " AND {$filterField} = {$filterValue}" : '';
        $ewsQuery = "
            SELECT id, jenis_temuan, status_spi, jangka_waktu, nominal, jumlah_keg
            FROM temuans
            WHERE status_spi IN ('BELUM DI TINDAKLANJUTI', 'DALAM PROSES TINDAK LANJUT')
              AND (jangka_waktu IS NULL OR jangka_waktu <= DATE_ADD('{$todayStr}', INTERVAL 15 DAY))
              {$ewsExtraFilter}
            ORDER BY jangka_waktu ASC, id ASC
        ";
        $ewsRaw = $temuanModel->query($ewsQuery)->getResultArray();

        $ews = [];
        $totalEwsKeg = 0;
        $totalEwsRp = 0;
        $urgentCount = 0;
        $hasUrgentEws = false;

        foreach ($ewsRaw as $row) {
            $dueDate = $row['jangka_waktu'] ? Time::parse($row['jangka_waktu']) : null;
            $daysToDue = null;
            if ($dueDate) {
                $daysToDue = $dueDate->difference($currentDate)->getDays();
                if ($daysToDue <= 15) {
                    $urgentCount++;
                    $hasUrgentEws = true;
                }
            } else {
                // Jika NULL, anggap overdue
                $daysToDue = -1;
                $urgentCount++;
                $hasUrgentEws = true;
            }

            $ews[] = [
                'id' => $row['id'],
                'jenis_temuan' => $row['jenis_temuan'],
                'status_spi' => $row['status_spi'],
                'jangka_waktu' => $row['jangka_waktu'],
                'days_to_due' => $daysToDue,
                'jumlah_keg' => (int)$row['jumlah_keg'],
                'nominal' => (float)$row['nominal']
            ];

            $totalEwsKeg += (int)$row['jumlah_keg'];
            $totalEwsRp += (float)$row['nominal'];
        }

        // =================================================================
        // TABEL 3: EWS PER BIDANG SPI - Detail per temuan dengan bidang, filter EWS conditions
        // =================================================================
        $bidangExtraFilter = ($filterField !== null) ? " AND t.{$filterField} = {$filterValue}" : '';
        $bidangEwsQuery = "
            SELECT b.nama_bidang, t.id, t.jenis_temuan, t.status_spi, t.jangka_waktu, t.nominal, t.jumlah_keg
            FROM temuans t
            LEFT JOIN bidangs b ON b.id = t.bidang_spi_id
            WHERE t.status_spi IN ('BELUM DI TINDAKLANJUTI', 'DALAM PROSES TINDAK LANJUT')
              AND (t.jangka_waktu IS NULL OR t.jangka_waktu <= DATE_ADD('{$todayStr}', INTERVAL 15 DAY))
              {$bidangExtraFilter}
            ORDER BY b.nama_bidang, t.jangka_waktu ASC, t.id ASC
        ";
        $bidangEwsRaw = $temuanModel->query($bidangEwsQuery)->getResultArray();

        $bidangEws = [];
        $bidangTotalKeg = 0;
        $bidangTotalRp = 0;
        $bidangUrgentCount = 0;
        $bidangHasUrgent = false;

        foreach ($bidangEwsRaw as $row) {
            $dueDate = $row['jangka_waktu'] ? Time::parse($row['jangka_waktu']) : null;
            $daysToDue = null;
            if ($dueDate) {
                $daysToDue = $dueDate->difference($currentDate)->getDays();
                if ($daysToDue <= 15) {
                    $bidangUrgentCount++;
                    $bidangHasUrgent = true;
                }
            } else {
                $daysToDue = -1;
                $bidangUrgentCount++;
                $bidangHasUrgent = true;
            }

            $bidangEws[] = [
                'bidang' => $row['nama_bidang'] ?: 'Tidak Diketahui',
                'jenis_temuan' => $row['jenis_temuan'],
                'status_spi' => $row['status_spi'],
                'jangka_waktu' => $row['jangka_waktu'],
                'days_to_due' => $daysToDue,
                'jumlah_keg' => (int)$row['jumlah_keg'],
                'nominal' => (float)$row['nominal']
            ];

            $bidangTotalKeg += (int)$row['jumlah_keg'];
            $bidangTotalRp += (float)$row['nominal'];
        }

        // =================================================================
        // TAMBAHAN: TABEL STATUS TEMUAN UNTUK ROLE UNIT_KERJA (Sum Rupiah & Jumlah Keg per Status)
        // =================================================================
        $unitStatusRp = [];
        $unitStatusKeg = [];
        if ($role === 'unit_kerja' && $unit_id) {
            $unitStatusQuery = "
                SELECT status_spi, SUM(nominal) AS total_nominal, SUM(jumlah_keg) AS total_keg
                FROM temuans
                WHERE unit_kerja_terkait_id = " . (int)$unit_id . "
                GROUP BY status_spi
                ORDER BY FIELD(status_spi, '" . implode("','", $statusOrder) . "')
            ";
            $unitStatusResults = $temuanModel->query($unitStatusQuery)->getResultArray();

            foreach ($statusOrder as $status) {
                $unitStatusRp[$status] = 0;
                $unitStatusKeg[$status] = 0;
            }

            foreach ($unitStatusResults as $result) {
                $status = $result['status_spi'];
                $unitStatusRp[$status] = (float)$result['total_nominal'];
                $unitStatusKeg[$status] = (int)$result['total_keg'];
            }
        }

        // =================================================================
        // KIRIM KE VIEW
        // =================================================================
        $data = [
            'title'          => 'Dashboard',
            'currentDate'    => $currentDate->toLocalizedString('dd MMMM yyyy'),

            // INFOBOX COUNTS
            'totalTemuan'    => $totalTemuan,
            'belumDitindak'  => $belumDitindak,
            'sudahDitindak'  => $sudahDitindak,

            // PIE 1-2: Total Jenis
            'pieTotalRpData' => $pieTotalRpData,
            'pieTotalKegData' => $pieTotalKegData,

            // PIE 3-4: Per Status
            'pieAdminStatusData' => $pieAdminStatusData,
            'pieKeuStatusData'   => $pieKeuStatusData,

            // Tabel 1: Belum Menyelesaikan per Unit
            'unitKerja'      => $unitKerja,
            'totalStatus'    => $totalStatus,
            'grandTotal'     => $grandTotal,
            'persentase'     => $persentase,
            'statusMap'      => $statusMap, // For view to map 1-4

            // Tabel 2: EWS (detail dengan deadline)
            'ews'            => $ews,
            'totalEwsKeg'    => $totalEwsKeg,
            'totalEwsRp'     => $totalEwsRp,
            'hasUrgentEws'   => $hasUrgentEws,
            'urgentCount'    => $urgentCount,

            // Tabel 3: EWS per Bidang (detail dengan deadline)
            'bidangEws'      => $bidangEws,
            'bidangTotalKeg' => $bidangTotalKeg,
            'bidangTotalRp'  => $bidangTotalRp,
            'bidangHasUrgent' => $bidangHasUrgent,
            'bidangUrgentCount' => $bidangUrgentCount,

            // Tambahan untuk Unit Kerja: Status per Rupiah & Keg
            'unitStatusRp'   => $unitStatusRp,
            'unitStatusKeg'  => $unitStatusKeg,
            'statusOrder'    => $statusOrder, // Untuk iterasi di view

            // Pass role to view if needed for conditional rendering
            'role'           => $role,
        ];

        return view('dashboard/index', $data);
    }
}
