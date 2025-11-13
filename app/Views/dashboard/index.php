<?php
// app/Views/dashboard/index.php
use CodeIgniter\I18n\Time;
?>
<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="page-content">
    <div class="ace-settings-container" id="ace-settings-container">
        <div class="btn btn-app btn-xs btn-warning ace-settings-btn" id="ace-settings-btn">
            <i class="ace-icon fa fa-cog bigger-130"></i>
        </div>
        <div class="ace-settings-box clearfix" id="ace-settings-box">
            <div class="pull-left width-50">
                <div class="ace-settings-item">
                    <div class="pull-left">
                        <select id="skin-colorpicker" class="hide">
                            <option data-skin="no-skin" value="#438EB9">#438EB9</option>
                            <option data-skin="skin-1" value="#222A2D">#222A2D</option>
                            <option data-skin="skin-2" value="#C6487E">#C6487E</option>
                            <option data-skin="skin-3" value="#D0D0D0">#D0D0D0</option>
                        </select>
                    </div>
                    <span>&nbsp; Choose Skin</span>
                </div>
                <div class="ace-settings-item">
                    <input type="checkbox" class="ace ace-checkbox-2 ace-save-state" id="ace-settings-navbar" autocomplete="off" />
                    <label class="lbl" for="ace-settings-navbar"> Fixed Navbar</label>
                </div>
                <div class="ace-settings-item">
                    <input type="checkbox" class="ace ace-checkbox-2 ace-save-state" id="ace-settings-sidebar" autocomplete="off" />
                    <label class="lbl" for="ace-settings-sidebar"> Fixed Sidebar</label>
                </div>
                <div class="ace-settings-item">
                    <input type="checkbox" class="ace ace-checkbox-2 ace-save-state" id="ace-settings-breadcrumbs" autocomplete="off" />
                    <label class="lbl" for="ace-settings-breadcrumbs"> Fixed Breadcrumbs</label>
                </div>
                <div class="ace-settings-item">
                    <input type="checkbox" class="ace ace-checkbox-2" id="ace-settings-rtl" autocomplete="off" />
                    <label class="lbl" for="ace-settings-rtl"> Right To Left (rtl)</label>
                </div>
                <div class="ace-settings-item">
                    <input type="checkbox" class="ace ace-checkbox-2 ace-save-state" id="ace-settings-add-container" autocomplete="off" />
                    <label class="lbl" for="ace-settings-add-container">
                        Inside
                        <b>.container</b>
                    </label>
                </div>
            </div><!-- /.pull-left -->
            <div class="pull-left width-50">
                <div class="ace-settings-item">
                    <input type="checkbox" class="ace ace-checkbox-2" id="ace-settings-hover" autocomplete="off" />
                    <label class="lbl" for="ace-settings-hover"> Submenu on Hover</label>
                </div>
                <div class="ace-settings-item">
                    <input type="checkbox" class="ace ace-checkbox-2" id="ace-settings-compact" autocomplete="off" />
                    <label class="lbl" for="ace-settings-compact"> Compact Sidebar</label>
                </div>
                <div class="ace-settings-item">
                    <input type="checkbox" class="ace ace-checkbox-2" id="ace-settings-highlight" autocomplete="off" />
                    <label class="lbl" for="ace-settings-highlight"> Alt. Active Item</label>
                </div>
            </div><!-- /.pull-left -->
        </div><!-- /.ace-settings-box -->
    </div><!-- /.ace-settings-container -->
    <div class="page-header">
        <h1>Dashboard <small><i class="ace-icon fa fa-angle-double-right"></i> overview &amp; stats</small></h1>
    </div>

    <!-- Flashdata -->
    <?php if (session()->has('success')): ?>
        <div class="alert alert-success alert-block">
            <button type="button" class="close" data-dismiss="alert">×</button>
            <i class="ace-icon fa fa-check green"></i> <?= esc(session('success')) ?>
        </div>
    <?php endif; ?>
    <?php if (session()->has('error')): ?>
        <div class="alert alert-danger alert-block">
            <button type="button" class="close" data-dismiss="alert">×</button>
            <i class="ace-icon fa fa-times red"></i> <?= esc(session('error')) ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Left Column: Infoboxes + Tables -->
        <div class="col-md-8">
            <!-- Infoboxes Row -->
            <div class="row">
                <div class="col-md-4" style="font-size: 1.5em;">
                    <div class="infobox infobox-green" style="width:100%!important;">
                        <div class="infobox-icon">
                            <i class="ace-icon fa fa-file-text-o"></i>
                        </div>
                        <div class="infobox-data">
                            <span class="infobox-data-number"><?= $totalTemuan ?></span>
                            <div class="infobox-content">Total Temuan</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" style="font-size: 1.5em;">
                    <div class="infobox infobox-red" style="width:100%!important;">
                        <div class="infobox-icon">
                            <i class="ace-icon fa fa-exclamation-triangle"></i>
                        </div>
                        <div class="infobox-data">
                            <span class="infobox-data-number"><?= $belumDitindak ?></span>
                            <div class="infobox-content">Belum Ditindaklanjuti</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" style="font-size: 1.5em;">
                    <div class="infobox infobox-blue" style="width:100%!important;">
                        <div class="infobox-icon">
                            <i class="ace-icon fa fa-check-circle"></i>
                        </div>
                        <div class="infobox-data">
                            <span class="infobox-data-number"><?= $sudahDitindak ?></span>
                            <div class="infobox-content">Sudah Ditindaklanjuti</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-6"></div>

            <!-- Table 1: Tabel yang Belum Menyeselesaikan Temuan -->
            <div class="row">
                <div class="col-md-12">
                    <div class="widget-box">
                        <div class="widget-header widget-header-flat widget-header-small">
                            <h5 class="widget-title"><i class="ace-icon fa fa-table"></i> TABEL YANG BELUM MENYELESAIKAN TEMUAN</h5>
                        </div>
                        <div class="widget-body">
                            <div class="widget-main">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>NO</th>
                                            <th>UNIT KERJA</th>
                                            <?php foreach ($statusMap as $key => $status): ?>
                                                <th><?= $key ?> (<?= $status ?>)</th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($unitKerja)): ?>
                                            <tr>
                                                <td colspan="<?= count($statusMap) + 2 ?>" class="center">Data belum tersedia</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($unitKerja as $i => $u): ?>
                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= esc($u['nama']) ?></td>
                                                    <?php foreach ($statusMap as $key => $status): ?>
                                                        <td>Rp <?= number_format($u['status'][$status] ?? 0, 0, ',', '.') ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <?php if (!empty($unitKerja)): ?>
                                            <tr>
                                                <td colspan="2"><strong>TOTAL</strong></td>
                                                <?php foreach ($statusMap as $key => $status): ?>
                                                    <td>Rp <?= number_format($totalStatus[$status] ?? 0, 0, ',', '.') ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                            <tr>
                                                <td colspan="2"><strong>PERSENTASE PENYELESAIAN</strong></td>
                                                <?php foreach ($statusMap as $key => $status): ?>
                                                    <td><?= $grandTotal ? round(($totalStatus[$status] ?? 0) / $grandTotal * 100, 1) : 0 ?>%</td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="space-6"></div>

            <!-- Table 2: Tabel EWS -->
            <div class="row">
                <div class="col-md-12">
                    <div class="widget-box">
                        <div class="widget-header widget-header-flat widget-header-small">
                            <h5 class="widget-title"><i class="ace-icon fa fa-table"></i> TABEL EWS</h5>
                        </div>
                        <div class="widget-body">
                            <div class="widget-main">
                                <?php if (!empty($ews) && $hasUrgentEws): ?>
                                    <div class="alert alert-danger alert-block">
                                        <button type="button" class="close" data-dismiss="alert">×</button>
                                        <i class="ace-icon fa fa-exclamation-triangle red"></i>
                                        Ada <?= $urgentCount ?> temuan mendekati deadline (H-15) atau overdue! Segera tindak lanjuti.
                                    </div>
                                <?php endif; ?>
                                <table class="table table-bordered table-striped <?= !empty($ews) && $hasUrgentEws ? 'table-danger' : '' ?>">
                                    <thead>
                                        <tr>
                                            <th>NO</th>
                                            <th>JENIS TEMUAN</th>
                                            <th>STATUS</th>
                                            <th>DUE DATE</th>
                                            <th>HARI KE DEADADELINE</th>
                                            <th>JUMLAH KEG</th>
                                            <th>NOMINAL (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($ews)): ?>
                                            <tr>
                                                <td colspan="7" class="center">Data belum tersedia</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($ews as $i => $row): ?>
                                                <?php
                                                $rowClass = '';
                                                if ($row['days_to_due'] <= 0) {
                                                    $rowClass = 'danger'; // Overdue: merah penuh
                                                } elseif ($row['days_to_due'] <= 15) {
                                                    $rowClass = 'warning'; // H-15: kuning/oranye, tapi sesuai request gunakan danger untuk highlight
                                                }
                                                ?>
                                                <tr class="<?= $rowClass ?>">
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= ucfirst(esc($row['jenis_temuan'])) ?></td>
                                                    <td><?= esc($row['status_spi']) ?></td>
                                                    <td><?= $row['jangka_waktu'] ? Time::parse($row['jangka_waktu'])->toLocalizedString('dd/MM/yyyy') : 'Tidak Ditetapkan' ?></td>
                                                    <td>
                                                        <?= $row['days_to_due'] <= 0 ? '<span class="label label-danger">Overdue (' . abs($row['days_to_due']) . ' hari)</span>' : ($row['days_to_due'] <= 15 ? '<span class="label label-warning">H-' . $row['days_to_due'] . '</span>' : 'H-' . $row['days_to_due']) ?>
                                                    </td>
                                                    <td><?= (int)$row['jumlah_keg'] ?></td>
                                                    <td>Rp <?= number_format((float)$row['nominal'], 0, ',', '.') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <?php if (!empty($ews)): ?>
                                            <tr class="info">
                                                <td colspan="5"><strong>TOTAL</strong></td>
                                                <td><?= $totalEwsKeg ?></td>
                                                <td>Rp <?= number_format($totalEwsRp, 0, ',', '.') ?></td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="space-6"></div>

            <!-- Table 3: Tabel EWS per Bidang SPI -->
            <div class="row">
                <div class="col-md-12">
                    <div class="widget-box">
                        <div class="widget-header widget-header-flat widget-header-small">
                            <h5 class="widget-title"><i class="ace-icon fa fa-table"></i> EWS PER BIDANG SPI</h5>
                        </div>
                        <div class="widget-body">
                            <div class="widget-main">
                                <?php if (!empty($bidangEws) && $bidangHasUrgent): ?>
                                    <div class="alert alert-danger alert-block">
                                        <button type="button" class="close" data-dismiss="alert">×</button>
                                        <i class="ace-icon fa fa-exclamation-triangle red"></i>
                                        Ada <?= $bidangUrgentCount ?> temuan EWS per bidang mendekati deadline (H-15) atau overdue! Segera tindak lanjuti.
                                    </div>
                                <?php endif; ?>
                                <table class="table table-bordered table-striped <?= !empty($bidangEws) && $bidangHasUrgent ? 'table-danger' : '' ?>">
                                    <thead>
                                        <tr>
                                            <th>NO</th>
                                            <th>BIDANG SPI</th>
                                            <th>JENIS TEMUAN</th>
                                            <th>STATUS</th>
                                            <th>DUE DATE</th>
                                            <th>HARI KE DEADLINE</th>
                                            <th>JUMLAH KEG</th>
                                            <th>NOMINAL (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($bidangEws)): ?>
                                            <tr>
                                                <td colspan="8" class="center">Data belum tersedia</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($bidangEws as $i => $row): ?>
                                                <?php
                                                $rowClass = '';
                                                if ($row['days_to_due'] <= 0) {
                                                    $rowClass = 'danger';
                                                } elseif ($row['days_to_due'] <= 15) {
                                                    $rowClass = 'warning';
                                                }
                                                ?>
                                                <tr class="<?= $rowClass ?>">
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= esc($row['bidang']) ?></td>
                                                    <td><?= ucfirst(esc($row['jenis_temuan'])) ?></td>
                                                    <td><?= esc($row['status_spi']) ?></td>
                                                    <td><?= $row['jangka_waktu'] ? Time::parse($row['jangka_waktu'])->toLocalizedString('dd/MM/yyyy') : 'Tidak Ditetapkan' ?></td>
                                                    <td>
                                                        <?= $row['days_to_due'] <= 0 ? '<span class="label label-danger">Overdue (' . abs($row['days_to_due']) . ' hari)</span>' : ($row['days_to_due'] <= 15 ? '<span class="label label-warning">H-' . $row['days_to_due'] . '</span>' : 'H-' . $row['days_to_due']) ?>
                                                    </td>
                                                    <td><?= $row['jumlah_keg'] ?></td>
                                                    <td>Rp <?= number_format($row['nominal'], 0, ',', '.') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <?php if (!empty($bidangEws)): ?>
                                            <tr class="info">
                                                <td colspan="6"><strong>TOTAL</strong></td>
                                                <td><?= $bidangTotalKeg ?></td>
                                                <td>Rp <?= number_format($bidangTotalRp, 0, ',', '.') ?></td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="space-6"></div>

            <!-- Table 4: Tabel Status Temuan (Conditional) -->
            <?php if ($role === 'unit_kerja'): ?>
                <div class="row">
                    <div class="col-md-12">
                        <div class="widget-box">
                            <div class="widget-header widget-header-flat widget-header-small">
                                <h5 class="widget-title"><i class="ace-icon fa fa-table"></i> STATUS TEMUAN (RUPIAH)</h5>
                            </div>
                            <div class="widget-body">
                                <div class="widget-main">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>STATUS TEMUAN (RUPIAH)</th>
                                                <?php foreach ($statusOrder as $status): ?>
                                                    <th><?= $status ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $unitRpSum = array_sum($unitStatusRp);
                                            $unitKegSum = array_sum($unitStatusKeg);
                                            if ($unitRpSum == 0 && $unitKegSum == 0):
                                            ?>
                                                <tr>
                                                    <td colspan="<?= count($statusOrder) + 1 ?>" class="center">Data belum tersedia</td>
                                                </tr>
                                            <?php else: ?>
                                                <tr>
                                                    <th><strong>Nilai (Rp)</strong></th>
                                                    <?php foreach ($statusOrder as $status): ?>
                                                        <td>Rp <?= number_format($unitStatusRp[$status] ?? 0, 0, ',', '.') ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
                                                <tr>
                                                    <th><strong>Jumlah Kegiatan</strong></th>
                                                    <?php foreach ($statusOrder as $status): ?>
                                                        <td><?= number_format($unitStatusKeg[$status] ?? 0, 0, ',', '.') ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="space-6"></div>
            <?php endif; ?>
        </div>

        <!-- Right Column: Charts -->
        <div class="col-md-4">
            <div class="row">
                <!-- Chart 1: PIE RUPIAH TOTAL -->
                <div class="col-md-6">
                    <div class="widget-box">
                        <div class="widget-header widget-header-flat widget-header-small">
                            <h5 class="widget-title"><i class="ace-icon fa fa-pie-chart"></i> PIE RUPIAH TOTAL</h5>
                        </div>
                        <div class="widget-body">
                            <div class="widget-main">
                                <?php
                                $totalRpSum = array_sum(array_column($pieTotalRpData, 'value'));
                                if ($totalRpSum > 0):
                                ?>
                                    <canvas id="pieTotalRpChart" height="200"></canvas>
                                <?php else: ?>
                                    <p class="text-center text-muted">Data belum tersedia</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart 2: PIE KEG TOTAL -->
                <div class="col-md-6">
                    <div class="widget-box">
                        <div class="widget-header widget-header-flat widget-header-small">
                            <h5 class="widget-title"><i class="ace-icon fa fa-pie-chart"></i> PIE KEG TOTAL</h5>
                        </div>
                        <div class="widget-body">
                            <div class="widget-main">
                                <?php
                                $totalKegSum = array_sum(array_column($pieTotalKegData, 'value'));
                                if ($totalKegSum > 0):
                                ?>
                                    <canvas id="pieTotalKegChart" height="200"></canvas>
                                <?php else: ?>
                                    <p class="text-center text-muted">Data belum tersedia</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart 3: PIE ADMIN STATUS -->
                <div class="col-md-6">
                    <div class="widget-box">
                        <div class="widget-header widget-header-flat widget-header-small">
                            <h5 class="widget-title"><i class="ace-icon fa fa-pie-chart"></i> PIE ADMIN STATUS</h5>
                        </div>
                        <div class="widget-body">
                            <div class="widget-main">
                                <?php
                                $adminSum = array_sum(array_column($pieAdminStatusData, 'value'));
                                if ($adminSum > 0):
                                ?>
                                    <canvas id="pieAdminStatusChart" height="200"></canvas>
                                <?php else: ?>
                                    <p class="text-center text-muted">Data belum tersedia</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart 4: PIE KEU STATUS -->
                <div class="col-md-6">
                    <div class="widget-box">
                        <div class="widget-header widget-header-flat widget-header-small">
                            <h5 class="widget-title"><i class="ace-icon fa fa-pie-chart"></i> PIE KEU STATUS</h5>
                        </div>
                        <div class="widget-body">
                            <div class="widget-main">
                                <?php
                                $keuSum = array_sum(array_column($pieKeuStatusData, 'value'));
                                if ($keuSum > 0):
                                ?>
                                    <canvas id="pieKeuStatusChart" height="200"></canvas>
                                <?php else: ?>
                                    <p class="text-center text-muted">Data belum tersedia</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Helper function to build pie chart
        const buildPie = (canvasId, data, title) => {
            const canvas = document.getElementById(canvasId);
            if (!canvas || data.length === 0) return; // Skip if no data or no canvas

            const labels = data.map(r => r.label);
            const values = data.map(r => r.value);

            new Chart(canvas, {
                type: 'pie',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        backgroundColor: ['#36A2EB', '#FFCE56', '#FF6384', '#4BC0C0', '#9966FF']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top'
                        },
                        title: {
                            display: true,
                            text: title
                        }
                    }
                }
            });
        };

        // Data from controller
        const pieTotalRpData = <?= json_encode($pieTotalRpData) ?>;
        const pieTotalKegData = <?= json_encode($pieTotalKegData) ?>;
        const pieAdminStatusData = <?= json_encode($pieAdminStatusData) ?>;
        const pieKeuStatusData = <?= json_encode($pieKeuStatusData) ?>;

        // Build charts only if canvas exists (i.e., data is available)
        buildPie('pieTotalRpChart', pieTotalRpData, 'Total Rupiah: Administratif vs Keuangan');
        buildPie('pieTotalKegChart', pieTotalKegData, 'Total Jumlah Keg: Administratif vs Keuangan');
        buildPie('pieAdminStatusChart', pieAdminStatusData, 'Administratif per Status (Rupiah)');
        buildPie('pieKeuStatusChart', pieKeuStatusData, 'Keuangan per Status (Rupiah)');
    });
</script>

<?= $this->endSection() ?>