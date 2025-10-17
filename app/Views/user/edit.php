<?php

use CodeIgniter\I18n\Time;
?>
<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="page-content">
    <div class="page-header">
        <h1>Edit User</h1>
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
                    <h4 class="widget-title">Form Edit User</h4>
                </div>
                <div class="widget-body">
                    <div class="widget-main">
                        <form id="editUserForm" class="form-horizontal">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= esc($user['id']) ?>">
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Username</label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="text" name="username" value="<?= esc($user['username']) ?>" class="form-control" required>
                                    <span class="text-danger" id="username-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Password</label>
                                <div class="col-xs-12 col-sm-9">
                                    <input type="password" name="password" class="form-control">
                                    <small class="help-block">Kosongkan jika tidak ingin mengubah password.</small>
                                    <span class="text-danger" id="password-error"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="control-label col-xs-12 col-sm-3">Role</label>
                                <div class="col-xs-12 col-sm-9">
                                    <select name="role" class="form-control" required>
                                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        <option value="spi" <?= $user['role'] === 'spi' ? 'selected' : '' ?>>SPI</option>
                                        <option value="unit_kerja" <?= $user['role'] === 'unit_kerja' ? 'selected' : '' ?>>Unit Kerja</option>
                                        <option value="direktur" <?= $user['role'] === 'direktur' ? 'selected' : '' ?>>Direktur</option>
                                        <option value="auditor" <?= $user['role'] === 'auditor' ? 'selected' : '' ?>>Auditor</option>
                                    </select>
                                    <span class="text-danger" id="role-error"></span>
                                </div>
                            </div>
                            <div class="form-actions center">
                                <button type="submit" class="btn btn-primary" id="submitButton">
                                    <i class="ace-icon fa fa-save"></i> Simpan
                                </button>
                                <a href="<?= base_url('user') ?>" class="btn btn-default">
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

        $('#editUserForm').on('submit', function(e) {
            e.preventDefault();

            // Clear previous error messages
            $('.text-danger').text('');
            $('#ajax-alert').hide(); // Sembunyikan alert sebelumnya
            $('#submitButton').prop('disabled', true).html('<i class="ace-icon fa fa-spinner fa-spin"></i> Menyimpan...');

            // Collect form data
            var formData = {
                id: $('input[name="id"]').val(),
                username: $('input[name="username"]').val(),
                role: $('select[name="role"]').val(),
                '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
            };

            // Only include password if provided
            if ($('input[name="password"]').val()) {
                formData.password = $('input[name="password"]').val();
            }

            $.ajax({
                url: '<?= base_url('api/users/') ?>' + formData.id,
                type: 'PUT',
                data: JSON.stringify(formData),
                contentType: 'application/json',
                dataType: 'json',
                success: function(response) {
                    // Tampilkan pesan sukses sebentar sebelum redirect
                    showAjaxAlert(response.message || 'User berhasil diperbarui.', 'success');
                    if (response.csrf_hash) {
                        $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                    }
                    setTimeout(function() {
                        window.location.href = '<?= base_url('user') ?>';
                    }, 2000);
                },
                error: function(xhr) {
                    $('#submitButton').prop('disabled', false).html('<i class="ace-icon fa fa-save"></i> Simpan');

                    let hasFieldErrors = false;
                    let alertMessage = '';

                    // Cek struktur CodeIgniter: messages untuk validation errors
                    if (xhr.responseJSON && xhr.responseJSON.messages) {
                        // Tampilkan error per field di span, tanpa alert
                        $.each(xhr.responseJSON.messages, function(field, error) {
                            $('#' + field + '-error').text(error);
                        });
                        hasFieldErrors = true;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        // Fallback jika ada errors (struktur custom)
                        $.each(xhr.responseJSON.errors, function(field, error) {
                            $('#' + field + '-error').text(error);
                        });
                        hasFieldErrors = true;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        // Error spesifik dari server
                        alertMessage = xhr.responseJSON.message;
                    } else {
                        // Fallback untuk non-JSON atau error lain
                        alertMessage = 'Error Server (Status: ' + xhr.status + '): ';
                        if (xhr.responseText) {
                            alertMessage += xhr.responseText.substring(0, 100) + '...';
                        } else {
                            alertMessage += 'Respons kosong. Cek log server.';
                        }
                    }

                    // Hanya tampil alert jika bukan field error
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