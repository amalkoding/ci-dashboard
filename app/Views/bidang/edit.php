<?php

use CodeIgniter\I18n\Time;
?>
<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="page-content">
    <div class="page-header">
        <h1>Edit Bidang</h1>
    </div>
    <div class="row">
        <div class="col-xs-12">
            <?php if (session()->has('error')): ?>
                <div class="alert alert-danger"><?= esc(session('error')) ?></div>
            <?php endif; ?>
            <?php if (session()->has('success')): ?>
                <div class="alert alert-success"><?= esc(session('success')) ?></div>
            <?php endif; ?>
            <div id="ajax-alert" class="alert" style="display: none;"></div>
            <div class="widget-box">
                <div class="widget-header">
                    <h4 class="widget-title">Form Edit Bidang</h4>
                </div>
                <div class="widget-body">
                    <div class="widget-main">
                        <form id="editBidangForm" class="form-horizontal">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= esc($bidang['id']) ?>">
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">User</label>
                                <div class="col-xs-12 col-sm-9">
                                    <select name="user_id" class="form-control" required>
                                        <option value="">Pilih User (Role: Unit Kerja)</option> <!-- PERBAIKAN: Ubah dari SPI ke Unit Kerja -->
                                        <?php foreach ($users as $user): ?>
                                            <option value="<?= $user['id'] ?>" <?= $bidang['user_id'] == $user['id'] ? 'selected' : '' ?>><?= esc($user['username']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="text-danger" id="user_id-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Nama Bidang</label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="text" name="nama_bidang" value="<?= esc($bidang['nama_bidang']) ?>" class="form-control" required>
                                    <span class="text-danger" id="nama_bidang-error"></span>
                                </div>
                            </div>
                            <div class="form-actions center">
                                <button type="submit" class="btn btn-primary" id="submitButton">
                                    <i class="ace-icon fa fa-save"></i> Simpan
                                </button>
                                <a href="<?= base_url('bidang') ?>" class="btn btn-default">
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
        function showAjaxAlert(message, type = 'danger') {
            var alertDiv = $('#ajax-alert');
            alertDiv.removeClass('alert-success alert-danger alert-warning').addClass('alert-' + type);
            alertDiv.html('<button type="button" class="close" data-dismiss="alert">&times;</button>' + message);
            alertDiv.show();
        }

        $('#editBidangForm').on('submit', function(e) {
            e.preventDefault();

            $('.text-danger').text('');
            $('#ajax-alert').hide();
            $('#submitButton').prop('disabled', true).html('<i class="ace-icon fa fa-spinner fa-spin"></i> Menyimpan...');

            var formData = {
                id: $('input[name="id"]').val(),
                user_id: $('select[name="user_id"]').val(),
                nama_bidang: $('input[name="nama_bidang"]').val(),
                '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
            };

            $.ajax({
                url: '<?= base_url('api/bidangs/') ?>' + formData.id,
                type: 'PUT',
                data: JSON.stringify(formData),
                contentType: 'application/json',
                dataType: 'json',
                success: function(response) {
                    showAjaxAlert(response.message || 'Bidang berhasil diperbarui.', 'success');
                    if (response.csrf_hash) {
                        $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                    }
                    setTimeout(function() {
                        window.location.href = '<?= base_url('bidang') ?>';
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
                        alertMessage = 'Error Server (Status: ' + xhr.status + '): ' + (xhr.responseText ? xhr.responseText.substring(0, 100) + '...' : 'Respons kosong.');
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