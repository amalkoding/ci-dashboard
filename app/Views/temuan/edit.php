<?php

use CodeIgniter\I18n\Time;
?>
<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="page-content">
    <div class="page-header">
        <h1>Edit Temuan</h1>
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
                    <h4 class="widget-title">Form Edit Temuan</h4>
                </div>
                <div class="widget-body">
                    <div class="widget-main">
                        <form id="editTemuanForm" class="form-horizontal" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= esc($temuan['id']) ?>">
                            <?php
                            // Definisi allowedFields berdasarkan role (sebaiknya pass dari controller, tapi hardcode di sini untuk robustness)
                            $allowedFields = [];
                            if (in_array($role, ['admin', 'spi'])) {
                                $allowedFields = [
                                    'auditor_id',
                                    'judul',
                                    'jumlah_keg',
                                    'nominal',
                                    'rekomendasi',
                                    'isi_temuan_spi',
                                    'jangka_waktu',
                                    'jenis_temuan',
                                    'unit_kerja_terkait_id',
                                    'bidang_spi_id',
                                    'tanggapan_auditee_update',
                                    'tanggal_tindak_lanjut',
                                    'dokumen_pendukung',
                                    'status_spi',
                                    'verifikator',
                                    'auditor_spi_id',
                                    'komentar_spi'
                                ];
                            } elseif ($role === 'unit_kerja') {
                                $allowedFields = ['tanggapan_auditee_update', 'tanggal_tindak_lanjut', 'dokumen_pendukung'];
                            }

                            $isSpiAdmin = in_array($role, ['spi', 'admin']);
                            $isUnitKerja = $role === 'unit_kerja';
                            $fields = [
                                'auditor_id' => ['label' => 'Auditor', 'required' => $isSpiAdmin, 'type' => 'select', 'options' => $auditors ?? [], 'opt_key' => 'id', 'opt_val' => 'username'],
                                'judul' => ['label' => 'Judul', 'required' => $isSpiAdmin, 'type' => 'text', 'maxlength' => 255],
                                'jumlah_keg' => ['label' => 'Jumlah Kegiatan', 'required' => $isSpiAdmin, 'type' => 'number', 'min' => 0],
                                'nominal' => ['label' => 'Nominal', 'required' => $isSpiAdmin, 'type' => 'number', 'step' => '0.01', 'min' => 0],
                                'rekomendasi' => ['label' => 'Rekomendasi', 'required' => $isSpiAdmin, 'type' => 'textarea', 'rows' => 3],
                                'isi_temuan_spi' => ['label' => 'Isi Temuan SPI', 'required' => $isSpiAdmin, 'type' => 'textarea', 'rows' => 5],
                                'jangka_waktu' => ['label' => 'Jangka Waktu', 'required' => $isSpiAdmin, 'type' => 'date'],
                                'jenis_temuan' => ['label' => 'Jenis Temuan', 'required' => $isSpiAdmin, 'type' => 'select', 'options' => ['administrasi' => 'Administrasi', 'keuangan' => 'Keuangan']],
                                'unit_kerja_terkait_id' => ['label' => 'Unit Kerja Terkait', 'required' => $isSpiAdmin, 'type' => 'select', 'options' => $units ?? [], 'opt_key' => 'id', 'opt_val' => 'nama_unit'],
                                'bidang_spi_id' => ['label' => 'Bidang SPI', 'required' => $isSpiAdmin, 'type' => 'select', 'options' => $bidangs ?? [], 'opt_key' => 'id', 'opt_val' => 'nama_bidang'],
                                'tanggapan_auditee_update' => ['label' => 'Tanggapan Auditee Update', 'required' => $isUnitKerja, 'type' => 'textarea', 'rows' => 3],
                                'tanggal_tindak_lanjut' => ['label' => 'Tanggal Tindak Lanjut', 'required' => $isUnitKerja, 'type' => 'date'],
                                'dokumen_pendukung' => ['label' => 'Dokumen Pendukung', 'required' => $isUnitKerja, 'type' => 'file'],
                                'status_spi' => [
                                    'label' => 'Status SPI',
                                    'required' => true, // Selalu required berdasarkan model
                                    'type' => 'select',
                                    'options' => [
                                        'BELUM DI TINDAKLANJUTI' => 'BELUM DI TINDAKLANJUTI',
                                        'DALAM PROSES TINDAK LANJUT' => 'DALAM PROSES TINDAK LANJUT',
                                        'SESUAI REKOMENDASI' => 'SESUAI REKOMENDASI',
                                        'TIDAK DAPAT DI TINDAK LANJUT' => 'TIDAK DAPAT DI TINDAK LANJUT'
                                    ]
                                ],
                                'verifikator' => ['label' => 'Verifikator', 'type' => 'checkbox', 'value' => 1, 'label_text' => 'Ya'],
                                'komentar_spi' => ['label' => 'Komentar SPI', 'type' => 'textarea', 'rows' => 3],
                                'auditor_spi_id' => ['label' => 'SPI', 'required' => $isSpiAdmin, 'type' => 'select', 'options' => $spis ?? [], 'opt_key' => 'id', 'opt_val' => 'username'],
                            ];

                            foreach ($fields as $field => $config):
                                if ($role === 'unit_kerja' && !in_array($field, $allowedFields)) continue; // Hide non-allowed for unit_kerja
                                if ($field === 'auditor_spi_id' && $role === 'spi') continue; // Hide for spi
                                $value = old($field, $temuan[$field] ?? '');
                                $isReadonly = ($role === 'unit_kerja' && !in_array($field, $allowedFields));

                                // Conditional required for dokumen_pendukung: only if unit_kerja and no existing file
                                $isRequired = isset($config['required']) && $config['required'];
                                if ($field === 'dokumen_pendukung' && $isUnitKerja && !empty($temuan['dokumen_pendukung'])) {
                                    $isRequired = false;
                                }

                                // Untuk fields readonly (non-allowed untuk unit_kerja), tambahkan hidden input untuk preserve value saat submit (meski controller pakai existing, tapi safe)
                                if ($isReadonly && $field !== 'dokumen_pendukung') { // File handle terpisah di controller
                                    echo '<input type="hidden" name="' . esc($field) . '" value="' . esc($value) . '">';
                                }
                            ?>
                                <div class="form-group <?= $isReadonly ? 'readonly-group' : '' ?>">
                                    <label class="control-label col-xs-12 col-sm-3"><?= esc($config['label']) ?><?= $isRequired ? ' <span class="text-danger">*</span>' : '' ?></label>
                                    <div class="col-xs-12 col-sm-9">
                                        <?php if ($field === 'bidang_spi_id' && $role === 'spi'): ?>
                                            <?php $selectedBidangId = $selected_bidang_id ?? 0; ?>
                                            <input type="hidden" name="bidang_spi_id" value="<?= esc($selectedBidangId) ?>">
                                            <select class="form-control" disabled>
                                                <?php foreach ($config['options'] as $opt): ?>
                                                    <option value="<?= esc($opt[$config['opt_key']]) ?>" <?= $selectedBidangId == $opt[$config['opt_key']] ? 'selected' : '' ?>><?= esc($opt[$config['opt_val']]) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php elseif ($config['type'] === 'select'): ?>
                                            <select name="<?= $field ?>" class="form-control" <?= $isRequired ? 'required' : '' ?> <?= $isReadonly ? 'disabled' : '' ?>>
                                                <?php
                                                // Untuk status_spi dan jenis_temuan, tidak perlu option kosong karena selalu ada value valid
                                                $showEmptyOption = !in_array($field, ['status_spi', 'jenis_temuan']);
                                                if ($showEmptyOption): ?>
                                                    <option value=""><?= isset($config['optional']) ? 'Pilih ' . strtolower($config['label']) . ' (Opsional)' : 'Pilih ' . strtolower($config['label']) ?></option>
                                                <?php endif; ?>
                                                <?php if (isset($config['options']) && is_array($config['options'])):
                                                    if (isset($config['options'][0]) && is_array($config['options'][0])): // array of assoc arrays (e.g., auditors, units)
                                                        foreach ($config['options'] as $opt):
                                                            $optKey = $config['opt_key'] ?? 'id';
                                                            $optVal = $config['opt_val'] ?? 'name'; ?>
                                                            <option value="<?= esc($opt[$optKey]) ?>" <?= $value == $opt[$optKey] ? 'selected' : '' ?>><?= esc($opt[$optVal]) ?></option>
                                                        <?php endforeach;
                                                    else: // assoc key => value (e.g., status_spi, jenis_temuan)
                                                        foreach ($config['options'] as $key => $text): ?>
                                                            <option value="<?= esc($key) ?>" <?= $value == $key ? 'selected' : '' ?>><?= esc($text) ?></option>
                                                <?php endforeach;
                                                    endif;
                                                endif; ?>
                                            </select>
                                        <?php elseif ($config['type'] === 'textarea'): ?>
                                            <textarea name="<?= $field ?>" class="form-control" rows="<?= $config['rows'] ?? 3 ?>" <?= $isRequired ? 'required' : '' ?> <?= $isReadonly ? 'readonly' : '' ?>><?= esc($value) ?></textarea>
                                            <?php if ($field === 'komentar_spi'): ?>
                                                <small class="text-muted">Opsional, gunakan saat verifikasi untuk status selain 'SESUAI REKOMENDASI'.</small>
                                            <?php endif; ?>
                                        <?php elseif ($config['type'] === 'checkbox'): ?>
                                            <!-- Hidden input untuk default 0 pada checkbox (standar handling unchecked) -->
                                            <input type="hidden" name="<?= $field ?>" value="0">
                                            <div class="checkbox">
                                                <label>
                                                    <input type="checkbox" name="<?= $field ?>" value="<?= $config['value'] ?>" <?= (bool)$value ? 'checked' : '' ?> <?= $isReadonly ? 'disabled' : '' ?>>
                                                    <?= esc($config['label_text']) ?>
                                                </label>
                                            </div>
                                        <?php else: // text, number, date, file 
                                        ?>
                                            <input type="<?= $config['type'] ?>" name="<?= $field ?>" class="form-control" value="<?= esc($value) ?>" <?= isset($config['maxlength']) ? 'maxlength="' . $config['maxlength'] . '"' : '' ?> <?= isset($config['min']) ? 'min="' . $config['min'] . '"' : '' ?> <?= isset($config['step']) ? 'step="' . $config['step'] . '"' : '' ?> <?= $isRequired ? 'required' : '' ?> <?= $isReadonly ? 'readonly' : '' ?> <?= $field === 'dokumen_pendukung' ? 'accept=".pdf"' : '' ?>>
                                            <?php if ($field === 'dokumen_pendukung'): ?>
                                                <?php if (!empty($temuan['dokumen_pendukung'])): ?>
                                                    <p class="text-info">Dokumen saat ini: <a href="<?= base_url('uploads/dokumen/' . esc($temuan['dokumen_pendukung'])) ?>" target="_blank"><?= esc($temuan['dokumen_pendukung']) ?></a></p>
                                                    <p class="text-muted">Upload file baru untuk mengganti dokumen lama. Kosongkan untuk mempertahankan dokumen lama.</p>
                                                <?php endif; ?>
                                                <small class="text-muted">Maksimal 2MB. Format: PDF only. <?= !empty($temuan['dokumen_pendukung']) ? 'Kosongkan untuk mempertahankan dokumen lama.' : '' ?></small>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <span class="text-danger" id="<?= $field ?>-error"></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <div class="form-actions center">
                                <button type="submit" class="btn btn-primary" id="submitButton">
                                    <i class="ace-icon fa fa-save"></i> Update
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
            var komentarTextarea = $('textarea[name="komentar_spi"]');
            if (status === 'SESUAI REKOMENDASI') {
                komentarGroup.hide();
                komentarTextarea.val('').prop('required', false);
            } else {
                komentarGroup.show();
                // Komentar opsional, tapi bisa buat required jika diperlukan (sesuai model: permit_empty)
                komentarTextarea.prop('required', false);
            }
        }).trigger('change'); // Trigger awal berdasarkan value existing

        $('#editTemuanForm').on('submit', function(e) {
            e.preventDefault();

            // Clear previous error messages
            $('.text-danger').text('');
            $('#ajax-alert').hide();
            $('#submitButton').prop('disabled', true).html('<i class="ace-icon fa fa-spinner fa-spin"></i> Memperbarui...');

            // Collect form data menggunakan FormData untuk handle file
            var formData = new FormData(this);
            formData.append('_method', 'PUT'); // Method spoofing for update
            var id = formData.get('id');

            // Tambahan: Jika field disabled (readonly), pastikan value dikirim via hidden (sudah ditambahkan di PHP)
            // Tapi JS tidak perlu handle karena PHP sudah generate hidden inputs

            $.ajax({
                url: '<?= base_url('api/temuans/') ?>' + id,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(response) {
                    showAjaxAlert(response.message || 'Temuan berhasil diperbarui.', 'success');
                    if (response.csrf_hash) {
                        $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                    }
                    setTimeout(function() {
                        window.location.href = '<?= base_url('temuan') ?>';
                    }, 2000);
                },
                error: function(xhr) {
                    $('#submitButton').prop('disabled', false).html('<i class="ace-icon fa fa-save"></i> Update');

                    let hasFieldErrors = false;
                    let alertMessage = '';

                    if (xhr.responseJSON && xhr.responseJSON.messages) {
                        $.each(xhr.responseJSON.messages, function(field, error) {
                            $('#' + field + '-error').text(error);
                        });
                        hasFieldErrors = true;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        $.each(xhr.responseJSON.errors, function(field, error) {
                            if (Array.isArray(error)) {
                                error = error[0]; // Ambil error pertama jika array
                            }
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