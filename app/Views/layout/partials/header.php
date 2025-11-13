<div class="navbar navbar-default" id="navbar">
    <script type="text/javascript">
        try {
            ace.settings.check('navbar', 'fixed')
        } catch (e) {}
    </script>
    <div class="navbar-container" id="navbar-container">
        <button type="button" class="navbar-toggle menu-toggler pull-left" id="menu-toggler" data-target="#sidebar">
            <span class="sr-only">Toggle sidebar</span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
        </button>
        <div class="navbar-header pull-left">
            <a href="<?= site_url('dashboard') ?>" class="navbar-brand">
                <small><i class="fa fa-money"></i> SPI</small>
            </a>
        </div>
        <div class="navbar-buttons navbar-header pull-right" role="navigation">
            <ul class="nav ace-nav">
                <li class="purple dropdown-modal">
                    <a data-toggle="dropdown" class="dropdown-toggle" href="#">
                        <i class="ace-icon fa fa-bell icon-animated-bell"></i>
                        <?php
                        // Asumsi session memiliki 'user_id' dan 'role'
                        $userId = session()->get('user_id') ?? 0;
                        $role = session()->get('role') ?? '';

                        $temuanModel = new \App\Models\TemuanModel();
                        // Hitung total notifikasi baru (semua temuan dengan status 'BELUM DI TINDAKLANJUTI' yang relevan berdasarkan role)
                        $totalNew = 0;
                        if ($role === 'auditor') {
                            $totalNew = $temuanModel->where('auditor_id', $userId)
                                ->where('status_spi', 'BELUM DI TINDAKLANJUTI')
                                ->countAllResults();
                        } elseif ($role === 'spi') {
                            $totalNew = $temuanModel->where('status_spi', 'BELUM DI TINDAKLANJUTI')->countAllResults();
                        } elseif ($role === 'unit_kerja') {
                            $unitModel = new \App\Models\UnitModel();
                            $unit = $unitModel->where('user_id', $userId)->first();
                            if ($unit) {
                                $totalNew = $temuanModel->where('unit_kerja_terkait_id', $unit['id'])
                                    ->where('status_spi', 'BELUM DI TINDAKLANJUTI')
                                    ->countAllResults();
                            }
                        } elseif (in_array($role, ['admin', 'direktur'])) {
                            $totalNew = $temuanModel->where('status_spi', 'BELUM DI TINDAKLANJUTI')->countAllResults();
                        }
                        ?>
                        <span class="badge badge-important"><?= $totalNew ?></span>
                    </a>

                    <ul class="dropdown-menu-right dropdown-navbar navbar-pink dropdown-menu dropdown-caret dropdown-close">
                        <li class="dropdown-header">
                            <i class="ace-icon fa fa-exclamation-triangle"></i>
                            <?= $totalNew ?> Temuan Baru
                        </li>

                        <li class="dropdown-content ace-scroll" style="position: relative;">
                            <div class="scroll-track" style="display: none;">
                                <div class="scroll-bar"></div>
                            </div>
                            <div class="scroll-content" style="max-height: 200px;">
                                <ul class="dropdown-menu dropdown-navbar navbar-pink">
                                    <?php
                                    // Role yang bisa edit: admin, spi, unit_kerja
                                    $editableRoles = ['admin', 'spi', 'unit_kerja'];
                                    $canEdit = in_array($role, $editableRoles);

                                    // Ambil 3 temuan baru saja (baru dibuat, status belum tindak lanjut, berdasarkan role)
                                    $recentTemuans = [];
                                    if ($role === 'auditor') {
                                        $recentTemuans = $temuanModel->select('temuans.*, us.username as spi_username')
                                            ->join('users us', 'us.id = temuans.auditor_spi_id', 'left')
                                            ->where('auditor_id', $userId)
                                            ->where('status_spi', 'BELUM DI TINDAKLANJUTI')
                                            ->orderBy('created_at', 'DESC')
                                            ->limit(3)
                                            ->findAll();
                                    } elseif ($role === 'spi') {
                                        $recentTemuans = $temuanModel->select('temuans.*, us.username as spi_username')
                                            ->join('users us', 'us.id = temuans.auditor_spi_id', 'left')
                                            ->where('status_spi', 'BELUM DI TINDAKLANJUTI')
                                            ->orderBy('created_at', 'DESC')
                                            ->limit(3)
                                            ->findAll();
                                    } elseif ($role === 'unit_kerja') {
                                        $unitModel = new \App\Models\UnitModel();
                                        $unit = $unitModel->where('user_id', $userId)->first();
                                        if ($unit) {
                                            $recentTemuans = $temuanModel->select('temuans.*, us.username as spi_username')
                                                ->join('users us', 'us.id = temuans.auditor_spi_id', 'left')
                                                ->where('unit_kerja_terkait_id', $unit['id'])
                                                ->where('status_spi', 'BELUM DI TINDAKLANJUTI')
                                                ->orderBy('created_at', 'DESC')
                                                ->limit(3)
                                                ->findAll();
                                        }
                                    } elseif (in_array($role, ['admin', 'direktur'])) {
                                        $recentTemuans = $temuanModel->select('temuans.*, us.username as spi_username')
                                            ->join('users us', 'us.id = temuans.auditor_spi_id', 'left')
                                            ->where('status_spi', 'BELUM DI TINDAKLANJUTI')
                                            ->orderBy('created_at', 'DESC')
                                            ->limit(3)
                                            ->findAll();
                                    }

                                    if (empty($recentTemuans)) {
                                        echo '<li><a href="#"><em>Tidak ada temuan baru.</em></a></li>';
                                    } else {
                                        foreach ($recentTemuans as $temuan) {
                                            $judul = htmlspecialchars($temuan['judul'] ?? 'Temuan Baru');
                                            $spi = htmlspecialchars($temuan['spi_username'] ?? 'Unknown');
                                            $jenis = ucfirst($temuan['jenis_temuan'] ?? '');
                                            $created = date('d M Y H:i', strtotime($temuan['created_at'] ?? 'now'));

                                            // Tentukan href berdasarkan role (edit jika bisa, else ke index)
                                            $href = $canEdit ? site_url('temuan/edit/' . $temuan['id']) : site_url('temuan');
                                    ?>
                                            <li>
                                                <a href="<?= $href ?>">
                                                    <div class="clearfix">
                                                        <span class="pull-left">
                                                            <i class="btn btn-xs no-hover btn-pink fa fa-exclamation-triangle"></i>
                                                            <?= $judul ?> (<?= $jenis ?>)
                                                        </span>
                                                        <span class="pull-right badge badge-info"><?= $created ?></span>
                                                    </div>
                                                    <div class="clearfix">
                                                        <small>Dari: <?= $spi ?></small>
                                                    </div>
                                                </a>
                                            </li>
                                    <?php
                                        }
                                    }
                                    ?>
                                </ul>
                            </div>
                        </li>

                        <li class="dropdown-footer">
                            <a href="<?= site_url('temuan') ?>">
                                Lihat semua temuan
                                <i class="ace-icon fa fa-arrow-right"></i>
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="light-blue">
                    <a data-toggle="dropdown" href="#" class="dropdown-toggle">
                        <span class="user-info"><small>Welcome,</small> <?= session()->get('username') ?></span>
                        <i class="ace-icon fa fa-caret-down"></i>
                    </a>
                    <ul class="user-menu dropdown-menu-right dropdown-menu">
                        <li><a href="<?= site_url('auth/logout') ?>"><i class="ace-icon fa fa-power-off"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>