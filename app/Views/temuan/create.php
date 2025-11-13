<?php

use CodeIgniter\I18n\Time;
?>
<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="page-content">
    <div class="page-header">
        <h1>Tambah Temuan</h1>
    </div>
    <div class="row">
        <div class="col-xs-12">
            <?php if (session()->has('error')): ?>
                <div class="alert alert-danger"><?= esc(session('error')) ?></div>
            <?php endif; ?>
            <?php if (session()->has('success')): ?>
                <div class="alert alert-success"><?= esc(session('success')) ?></div>
            <?php endif; ?>
            <!-- Div untuk alert AJAX (akan diisi via JS) -->
            <div id="ajax-alert" class="alert" style="display: none;"></div>
            <div class="widget-box">
                <div class="widget-header">
                    <h4 class="widget-title">Form Tambah Temuan</h4>
                </div>
                <div class="widget-body">
                    <div class="widget-main">
                        <form id="createTemuanForm" class="form-horizontal" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Auditor <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <select name="auditor_id" class="form-control" required>
                                        <option value="">Pilih Auditor (Role: Auditor)</option>
                                        <?php foreach ($auditors as $auditor): ?>
                                            <option value="<?= $auditor['id'] ?>"><?= esc($auditor['username']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="text-danger" id="auditor_id-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Judul <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="text" name="judul" class="form-control" required maxlength="255">
                                    <span class="text-danger" id="judul-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Jumlah Kegiatan <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="number" name="jumlah_keg" class="form-control" min="0" value="0" required>
                                    <span class="text-danger" id="jumlah_keg-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Nominal <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="number" name="nominal" class="form-control" step="0.01" min="0" required>
                                    <span class="text-danger" id="nominal-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Rekomendasi <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <textarea name="rekomendasi" class="form-control" rows="3" required></textarea>
                                    <span class="text-danger" id="rekomendasi-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Isi Temuan SPI <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <textarea name="isi_temuan_spi" class="form-control" rows="5" required></textarea>
                                    <span class="text-danger" id="isi_temuan_spi-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Jangka Waktu <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="date" name="jangka_waktu" class="form-control" required>
                                    <span class="text-danger" id="jangka_waktu-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Jenis Temuan <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <select name="jenis_temuan" class="form-control" required>
                                        <option value="">Pilih Jenis Temuan</option>
                                        <option value="administrasi">Administrasi</option>
                                        <option value="keuangan">Keuangan</option>
                                    </select>
                                    <span class="text-danger" id="jenis_temuan-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Unit Kerja Terkait <span class="text-danger">*</span></label>
                                <div class="col-xs-12 col-sm-9">
                                    <select name="unit_kerja_terkait_id" class="form-control" required>
                                        <option value="">Pilih Unit Kerja</option>
                                        <?php foreach ($units as $unit): ?>
                                            <option value="<?= $unit['id'] ?>"><?= esc($unit['nama_unit']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="text-danger" id="unit_kerja_terkait_id-error"></span>
                                </div>
                            </div>
                            <?php if ($role === 'spi'): ?>
                                <?php $selectedBidangId = $selected_bidang_id ?? 0; ?>
                                <input type="hidden" name="bidang_spi_id" value="<?= esc($selectedBidangId) ?>">
                                <div class="form-group">
                                    <label class="control-label col-xs-12 col-sm-3">Bidang SPI <span class="text-danger">*</span></label>
                                    <div class="col-xs-12 col-sm-9">
                                        <select class="form-control" disabled>
                                            <?php foreach ($bidangs as $bidang): ?>
                                                <option value="<?= $bidang['id'] ?>" <?= $bidang['id'] == $selectedBidangId ? 'selected' : '' ?>><?= esc($bidang['nama_bidang']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="text-danger" id="bidang_spi_id-error"></span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="form-group">
                                    <label class="control-label col-xs-12 col-sm-3">Bidang SPI <span class="text-danger">*</span></label>
                                    <div class="col-xs-12 col-sm-9">
                                        <select name="bidang_spi_id" class="form-control" required>
                                            <option value="">Pilih Bidang SPI</option>
                                            <?php foreach ($bidangs as $bidang): ?>
                                                <option value="<?= $bidang['id'] ?>"><?= esc($bidang['nama_bidang']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="text-danger" id="bidang_spi_id-error"></span>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Tanggapan Auditee Update</label>
                                <div class="col-xs-12 col-sm-9">
                                    <textarea name="tanggapan_auditee_update" class="form-control" rows="3"></textarea>
                                    <span class="text-danger" id="tanggapan_auditee_update-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Tanggal Tindak Lanjut</label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="date" name="tanggal_tindak_lanjut" class="form-control">
                                    <span class="text-danger" id="tanggal_tindak_lanjut-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Dokumen Pendukung</label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="file" name="dokumen_pendukung" class="form-control" accept=".pdf">
                                    <small class="text-muted">Maksimal 2MB. Format: PDF only.</small>
                                    <span class="text-danger" id="dokumen_pendukung-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Status SPI</label>
                                <div class="col-xs-12 col-sm-9">
                                    <select name="status_spi" class="form-control">
                                        <option value="BELUM DI TINDAKLANJUTI" selected>BELUM DI TINDAKLANJUTI</option>
                                        <option value="DALAM PROSES TINDAK LANJUT">DALAM PROSES TINDAK LANJUT</option>
                                        <option value="SESUAI REKOMENDASI">SESUAI REKOMENDASI</option>
                                        <option value="TIDAK DAPAT DI TINDAK LANJUT">TIDAK DAPAT DI TINDAK LANJUT</option>
                                    </select>
                                    <span class="text-danger" id="status_spi-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Verifikator</label>
                                <div class="col-xs-12 col-sm-9">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="verifikator" value="1">
                                            Ya
                                        </label>
                                    </div>
                                    <span class="text-danger" id="verifikator-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Komentar SPI</label>
                                <div class="col-xs-12 col-sm-9">
                                    <textarea name="komentar_spi" class="form-control" rows="3" placeholder="Masukkan komentar SPI (hanya untuk status selain 'SESUAI REKOMENDASI')"></textarea>
                                    <small class="text-muted">Opsional, gunakan saat verifikasi.</small>
                                    <span class="text-danger" id="komentar_spi-error"></span>
                                </div>
                            </div>
                            <?php if ($role !== 'spi'): ?>
                                <div class="form-group">
                                    <label class="control-label col-xs-12 col-sm-3">SPI <span class="text-danger">*</span></label>
                                    <div class="col-xs-12 col-sm-9">
                                        <select name="auditor_spi_id" class="form-control" required>
                                            <option value="">Pilih SPI (Role: SPI)</option>
                                            <?php foreach ($spis as $spi): ?>
                                                <option value="<?= $spi['id'] ?>"><?= esc($spi['username']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="text-danger" id="auditor_spi_id-error"></span>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="form-actions center">
                                <button type="submit" class="btn btn-primary" id="submitButton">
                                    <i class="ace-icon fa fa-save"></i> Simpan
                                </button>
                                <a href="<?= base_url('temuan') ?>" class="btn btn-default">
                                    <i class="ace-icon fa fa-times"></i> Batal
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="text/javascript">
    jQuery(function($) {
        // Fungsi untuk menampilkan alert AJAX
        function showAjaxAlert(message, type = 'danger') {
            var alertDiv = $('#ajax-alert');
            alertDiv.removeClass('alert-success alert-danger alert-warning').addClass('alert-' + type);
            alertDiv.html('<button type="button" class="close" data-dismiss="alert">&times;</button>' + message);
            alertDiv.show();
        }

        // Validasi dinamis untuk komentar SPI berdasarkan status
        $('select[name="status_spi"]').on('change', function() {
            var status = $(this).val();
            var komentarGroup = $('.form-group:has(textarea[name="komentar_spi"])');
            if (status === 'SESUAI REKOMENDASI') {
                komentarGroup.hide();
                $('textarea[name="komentar_spi"]').val('').prop('required', false);
            } else {
                komentarGroup.show();
                // Komentar opsional, tapi bisa buat required jika diperlukan
                $('textarea[name="komentar_spi"]').prop('required', false);
            }
        }).trigger('change'); // Trigger awal

        $('#createTemuanForm').on('submit', function(e) {
            e.preventDefault();

            // Clear previous error messages
            $('.text-danger').text('');
            $('#ajax-alert').hide();
            $('#submitButton').prop('disabled', true).html('<i class="ace-icon fa fa-spinner fa-spin"></i> Menyimpan...');

            // Collect form data menggunakan FormData untuk handle file
            var formData = new FormData(this);

            $.ajax({
                url: '<?= base_url('api/temuans') ?>',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(response) {
                    showAjaxAlert(response.message || 'Temuan berhasil ditambahan.', 'success');
                    if (response.csrf_hash) {
                        $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                    }
                    setTimeout(function() {
                        window.location.href = '<?= base_url('temuan') ?>';
                    }, 2000);
                },
                error: function(xhr) {
                    $('#submitButton').prop('disabled', false).html('<i class="ace-icon fa fa-save"></i> Simpan');

                    let hasFieldErrors = false;
                    let alertMessage = '';

                    if (xhr.responseJSON && xhr.responseJSON.messages) {
                        $.each(xhr.responseJSON.messages, function(field, error) {
                            $('#' + field + '-error').text(error);
                        });
                        hasFieldErrors = true;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        $.each(xhr.responseJSON.errors, function(field, error) {
                            $('#' + field + '-error').text(error);
                        });
                        hasFieldErrors = true;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        alertMessage = xhr.responseJSON.message;
                    } else {
                        alertMessage = 'Error Server (Status: ' + xhr.status + '): ' + (xhr.responseText ? xhr.responseText.substring(0, 100) + '...' : 'Respons kosong. Cek log server.');
                    }

                    if (!hasFieldErrors && alertMessage) {
                        showAjaxAlert(alertMessage, 'danger');
                    }

                    if (xhr.responseJSON && xhr.responseJSON.csrf_hash) {
                        $('input[name="<?= csrf_token() ?>"]').val(xhr.responseJSON.csrf_hash);
                    }
                }
            });
        });
    });
</script>
<?= $this->endSection() ?>