<?php

use CodeIgniter\I18n\Time;
?>
<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="page-header">
    <h1>Kelola Temuan</h1>
</div>
<div class="row">
    <div class="col-xs-12">
        <?php if (session()->has('success')): ?>
            <div class="alert alert-success"><?= esc(session('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->has('error')): ?>
            <div class="alert alert-danger"><?= esc(session('error')) ?></div>
        <?php endif; ?>
        <!-- Div untuk alert AJAX (akan diisi via JS) -->
        <div id="ajax-alert" class="alert" style="display: none;"></div>
        <div class="table-header">
            Daftar Temuan
            <?php if ($canCreate): ?>
                <a href="<?= base_url('temuan/create') ?>" class="btn btn-sm btn-success pull-right">
                    <i class="ace-icon fa fa-plus"></i> Tambah Temuan
                </a>
            <?php endif; ?>
        </div>
        <div class="clearfix">
            <div class="pull-right tableTools-container"></div>
        </div>
        <div class="table-responsive">
            <table id="temuan-table" class="table table-striped table-bordered table-hover">
                <thead>
                    <tr>
                        <?php if ($role !== 'spi'): ?>
                            <th><input type="checkbox" id="select-all"></th>
                        <?php else: ?>
                            <th></th>
                        <?php endif; ?>
                        <th>No</th>
                        <th>Auditor Username</th>
                        <th>Judul</th>
                        <th>Jumlah Keg</th>
                        <th>Nominal</th>
                        <th>Rekomendasi</th>
                        <th>Isi Temuan SPI</th>
                        <th>Jangka Waktu</th>
                        <th>Jenis Temuan</th>
                        <th>Unit Nama</th>
                        <th>Bidang Nama</th>
                        <th>Tanggapan Auditee Update</th>
                        <th>Tanggal Tindak Lanjut</th>
                        <th>Dokumen Pendukung</th>
                        <th>Status SPI</th>
                        <th>Verifikator</th>
                        <th>Komentar SPI</th>
                        <th>Auditor SPI Username</th>
                        <th>Created At</th>
                        <th>Updated At</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Delete Selected Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="deleteModalLabel">Konfirmasi Hapus yang Dipilih</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <span id="delete-message">Apakah Anda yakin ingin menghapus temuan yang dipilih?</span>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">Hapus</button>
            </div>
        </div>
    </div>
</div>

<?= csrf_field() ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="text/javascript">
    jQuery(function($) {
        var role = '<?= $role ?>'; // Pass role dari PHP ke JS untuk kondisi per row
        var userId = <?= session()->get('user_id') ?>; // Pass user ID untuk kondisi SPI

        // Fungsi untuk menampilkan alert AJAX
        function showAjaxAlert(message, type = 'danger') {
            var alertDiv = $('#ajax-alert');
            alertDiv.removeClass('alert-success alert-danger alert-warning').addClass('alert-' + type);
            alertDiv.html('<button type="button" class="close" data-dismiss="alert">&times;</button>' + message);
            alertDiv.show();
            // Auto-hide setelah 5 detik untuk success
            if (type === 'success') {
                setTimeout(function() {
                    alertDiv.fadeOut();
                }, 5000);
            }
        }

        var checkboxColumnConfig = {
            data: null,
            defaultContent: role === 'spi' ? '' : '<input type="checkbox" class="select-row">',
            orderable: false,
            searchable: false
        };

        var myTable = $('#temuan-table').DataTable({
            bAutoWidth: false,
            aaSorting: [],
            processing: true,
            serverSide: true,
            ajax: {
                url: '<?= base_url('api/temuans/data') ?>',
                type: 'POST',
                data: function(d) {
                    d['<?= csrf_token() ?>'] = $('input[name="<?= csrf_token() ?>"]').val();
                    return d;
                },
                complete: function(xhr) {
                    var response = xhr.responseJSON;
                    if (response && response.csrf_hash) {
                        $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                    }
                },
                error: function(xhr, error, thrown) {
                    console.error('AJAX Error:', xhr.status, error, thrown);

                    let hasFieldErrors = false;
                    let alertMessage = '';

                    if (xhr.responseJSON && (xhr.responseJSON.messages || xhr.responseJSON.errors)) {
                        let errors = xhr.responseJSON.messages || xhr.responseJSON.errors;
                        let errorList = Object.values(errors).join('<br>');
                        alertMessage = 'Kesalahan validasi: <br>' + errorList;
                        hasFieldErrors = true;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        alertMessage = xhr.responseJSON.message;
                    } else {
                        alertMessage = 'Terjadi kesalahan saat memuat data (Status: ' + xhr.status + '): ';
                        if (xhr.responseText) {
                            alertMessage += xhr.responseText.substring(0, 100) + '...';
                        } else {
                            alertMessage += 'Respons kosong. Cek log server.';
                        }
                    }

                    showAjaxAlert(alertMessage, 'danger');
                }
            },
            columnDefs: [{
                orderable: false,
                searchable: false,
                targets: [0, 21]
            }],
            columns: [checkboxColumnConfig, {
                    data: null,
                    render: function(data, type, row, meta) {
                        return meta.row + 1 + meta.settings._iDisplayStart;
                    },
                    searchable: false,
                    orderable: false
                },
                {
                    data: 'auditor_username',
                    defaultContent: ''
                },
                {
                    data: 'judul',
                    defaultContent: ''
                },
                {
                    data: 'jumlah_keg',
                    defaultContent: 0
                },
                {
                    data: 'nominal',
                    defaultContent: '',
                    render: function(data) {
                        return data ? 'Rp ' + parseFloat(data).toLocaleString('id-ID', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }) : '';
                    }
                },
                {
                    data: 'rekomendasi',
                    defaultContent: '',
                    render: function(data) {
                        return data ? data.substring(0, 50) + (data.length > 50 ? '...' : '') : '';
                    }
                },
                {
                    data: 'isi_temuan_spi',
                    defaultContent: '',
                    render: function(data) {
                        return data ? data.substring(0, 50) + (data.length > 50 ? '...' : '') : '';
                    }
                },
                {
                    data: 'jangka_waktu',
                    defaultContent: '',
                    render: function(data) {
                        return data ? new Date(data + 'T00:00:00').toLocaleDateString('id-ID') : '';
                    }
                },
                {
                    data: 'jenis_temuan',
                    defaultContent: 'administrasi'
                },
                {
                    data: 'nama_unit',
                    defaultContent: ''
                },
                {
                    data: 'nama_bidang',
                    defaultContent: ''
                },
                {
                    data: 'tanggapan_auditee_update',
                    defaultContent: '',
                    render: function(data) {
                        return data ? data.substring(0, 50) + (data.length > 50 ? '...' : '') : '';
                    }
                },
                {
                    data: 'tanggal_tindak_lanjut',
                    defaultContent: '',
                    render: function(data) {
                        return data ? new Date(data + 'T00:00:00').toLocaleDateString('id-ID') : '';
                    }
                },
                {
                    data: 'dokumen_pendukung',
                    defaultContent: '',
                    render: function(data) {
                        if (!data) return '';
                        return '<a href="<?= base_url('uploads/dokumen/') ?>' + data + '" target="_blank" class="btn btn-xs btn-info">Lihat Dokumen</a>';
                    }
                },
                {
                    data: 'status_spi',
                    defaultContent: 'BELUM DI TINDAKLANJUTI'
                },
                {
                    data: 'verifikator',
                    defaultContent: '',
                    render: function(data) {
                        return (data == 1) ? '<span class="label label-success">Ya</span>' : '<span class="label label-default">Tidak</span>';
                    }
                },
                {
                    data: 'komentar_spi',
                    defaultContent: '',
                    render: function(data, type, row) {
                        // Hanya tampilkan komentar jika status bukan "SESUAI REKOMENDASI"
                        if (row.status_spi === 'SESUAI REKOMENDASI') {
                            return '<span class="label label-info">Sesuai Rekomendasi</span>';
                        }
                        if (!data) return '<span class="text-muted">Belum ada komentar</span>';
                        return data.substring(0, 50) + (data.length > 50 ? '...' : '');
                    }
                },
                {
                    data: 'auditor_spi_username',
                    defaultContent: ''
                },
                {
                    data: 'created_at',
                    defaultContent: '',
                    render: function(data) {
                        return data ? new Date(data).toLocaleString('id-ID', {
                            day: '2-digit',
                            month: '2-digit',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        }) : '';
                    }
                },
                {
                    data: 'updated_at',
                    defaultContent: '',
                    render: function(data) {
                        return data ? new Date(data).toLocaleString('id-ID', {
                            day: '2-digit',
                            month: '2-digit',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        }) : '';
                    }
                },
                {
                    orderable: false,
                    defaultContent: '',
                    render: function(data, type, row) {
                        if (!row || !row.id) return '';
                        var actions = '';
                        var canEditThis = <?= json_encode($canEdit) ?>; // Default dari PHP
                        var canDeleteThis = <?= json_encode($canDelete) ?>; // Default dari PHP

                        // Override untuk role spi: bisa edit/delete hanya jika auditor_spi_id == userId
                        if (role === 'spi') {
                            canEditThis = (row.auditor_spi_id == userId);
                            canDeleteThis = (row.auditor_spi_id == userId);
                        }
                        // Override untuk role unit_kerja: disable edit jika ketiga field terisi DAN status_spi != 'TIDAK DAPAT DI TINDAK LANJUT'
                        else if (role === 'unit_kerja') {
                            var allFieldsFilled = row.tanggapan_auditee_update && row.tanggal_tindak_lanjut && row.dokumen_pendukung;
                            if (allFieldsFilled && row.status_spi !== 'TIDAK DAPAT DI TINDAK LANJUT') {
                                canEditThis = false;
                            }
                            canDeleteThis = false; // Unit kerja tidak bisa delete
                        }

                        <?php if ($canEdit): ?>
                            if (canEditThis) {
                                actions += '<a class="green" href="<?= base_url('temuan/edit/') ?>' + row.id + '">' +
                                    '<i class="ace-icon fa fa-pencil bigger-130"></i>' +
                                    '</a> ';
                            }
                        <?php endif; ?>
                        <?php if ($canDelete): ?>
                            if (canDeleteThis) {
                                actions += '<a class="red delete-temuan" data-id="' + row.id + '" href="javascript:void(0)" title="Delete">' +
                                    '<i class="ace-icon fa fa-trash-o bigger-130"></i>' +
                                    '</a>';
                            }
                        <?php endif; ?>
                        return '<div class="hidden-sm hidden-xs action-buttons">' + actions + '</div>' +
                            '<div class="hidden-md hidden-lg">' +
                            '<div class="inline pos-rel">' +
                            '<button class="btn btn-minier btn-yellow dropdown-toggle" data-toggle="dropdown">' +
                            '<i class="ace-icon fa fa-caret-down icon-only bigger-120"></i>' +
                            '</button>' +
                            '<ul class="dropdown-menu dropdown-yellow dropdown-menu-right dropdown-caret dropdown-close">' +
                            <?php if ($canEdit): ?>(canEditThis ? '<li><a href="<?= base_url('temuan/edit/') ?>' + row.id + '" title="Edit"><i class="ace-icon fa fa-pencil-square-o bigger-120 green"></i></a></li>' : '') +
                            <?php endif; ?>
                        <?php if ($canDelete): ?>
                                (canDeleteThis ? '<li><a class="delete-temuan" data-id="' + row.id + '" href="javascript:void(0)" title="Delete"><i class="ace-icon fa fa-trash-o bigger-120 red"></i></a></li>' : '') +
                            <?php endif; ?> '</ul>' +
                            '</div>' +
                            '</div>';
                    }
                }
            ],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ entri",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
                processing: "Memproses...",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                }
            }
        });

        // Sembunyikan kolom checkbox untuk role spi
        if (role === 'spi') {
            myTable.column(0).visible(false);
        }

        $.fn.dataTable.Buttons.defaults.dom.container.className = 'dt-buttons btn-overlap btn-group btn-overlap';
        new $.fn.dataTable.Buttons(myTable, {
            buttons: [{
                    extend: 'colvis',
                    text: '<i class="fa fa-search bigger-110 blue"></i> <span class="hidden">Show/hide columns</span>',
                    className: 'btn btn-white btn-primary btn-bold',
                    columns: ':not(:first):not(:last)'
                },
                {
                    extend: 'copy',
                    text: '<i class="fa fa-copy bigger-110 pink"></i> <span class="hidden">Copy to clipboard</span>',
                    className: 'btn btn-white btn-primary btn-bold'
                },
                {
                    extend: 'csv',
                    text: '<i class="fa fa-database bigger-110 orange"></i> <span class="hidden">Export to CSV</span>',
                    className: 'btn btn-white btn-primary btn-bold'
                },
                {
                    extend: 'print',
                    text: '<i class="fa fa-print bigger-110 grey"></i> <span class="hidden">Print</span>',
                    className: 'btn btn-white btn-primary btn-bold',
                    autoPrint: false,
                    message: 'This print was produced using the Print button for DataTables'
                }
            ]
        });
        myTable.buttons().container().appendTo($('.tableTools-container'));

        <?php if ($canDelete): ?>
            var defaultCopyAction = myTable.button(1).action();
            myTable.button(1).action(function(e, dt, button, config) {
                defaultCopyAction(e, dt, button, config);
                $('.dt-button-info').addClass('gritter-item-wrapper gritter-info gritter-center white');
            });

            var defaultColvisAction = myTable.button(0).action();
            myTable.button(0).action(function(e, dt, button, config) {
                defaultColvisAction(e, dt, button, config);
                if ($('.dt-button-collection > .dropdown-menu').length == 0) {
                    $('.dt-button-collection')
                        .wrapInner('<ul class="dropdown-menu dropdown-light dropdown-caret dropdown-caret" />')
                        .find('a').attr('href', '#').wrap("<li />");
                }
                $('.dt-button-collection').appendTo('.tableTools-container .dt-buttons');
            });

            setTimeout(function() {
                $('.tableTools-container').find('a.dt-button').each(function() {
                    var div = $(this).find(' > div').first();
                    if (div.length == 1) div.tooltip({
                        container: 'body',
                        title: div.parent().text()
                    });
                    else $(this).tooltip({
                        container: 'body',
                        title: $(this).text()
                    });
                });
            }, 500);

            <?php if ($role !== 'spi'): ?>
                $('#select-all').on('click', function() {
                    $('.select-row').prop('checked', this.checked);
                });
            <?php endif; ?>

            // Hanya tampilkan tombol bulk delete jika bukan role 'spi'
            if (role !== 'spi') {
                var deleteBtn = $('<a class="dt-button buttons-delete btn btn-white btn-danger btn-bold" tabindex="0"><span><i class="fa fa-trash-o bigger-110 red"></i> <span>Hapus yang Dipilih</span></span></a>');
                deleteBtn.appendTo($('.tableTools-container .dt-buttons'));

                deleteBtn.on('click', function() {
                    var selectedIds = $('.select-row:checked').map(function() {
                        return myTable.row($(this).closest('tr')).data().id;
                    }).get();

                    if (selectedIds.length === 0) {
                        showAjaxAlert('Pilih setidaknya satu temuan untuk dihapus.', 'danger');
                        return;
                    }

                    $('#delete-message').text('Apakah Anda yakin ingin menghapus ' + selectedIds.length + ' temuan yang dipilih?');
                    $('#deleteModal').modal('show');
                    $('#confirmDelete').data('ids', selectedIds);
                });
            }

            $('#confirmDelete').on('click', function() {
                var selectedIds = $(this).data('ids');
                if (!selectedIds || selectedIds.length === 0) {
                    showAjaxAlert('Tidak ada temuan yang dipilih.', 'danger');
                    $('#deleteModal').modal('hide');
                    return;
                }

                $.ajax({
                    url: '<?= base_url('api/temuans/delete-all') ?>',
                    type: 'POST',
                    data: {
                        ids: selectedIds,
                        '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
                    },
                    dataType: 'json',
                    success: function(response) {
                        $('#deleteModal').modal('hide');
                        myTable.ajax.reload();
                        showAjaxAlert(response.message || 'Temuan berhasil dihapus.', 'success');
                        if (response.csrf_hash) {
                            $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                        }
                    },
                    error: function(xhr) {
                        console.error('AJAX Error:', xhr.status, xhr.responseText);

                        let hasFieldErrors = false;
                        let alertMessage = '';

                        if (xhr.responseJSON && (xhr.responseJSON.messages || xhr.responseJSON.errors)) {
                            let errors = xhr.responseJSON.messages || xhr.responseJSON.errors;
                            let errorList = Object.values(errors).join('<br>');
                            alertMessage = 'Kesalahan validasi: <br>' + errorList;
                            hasFieldErrors = true;
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            alertMessage = xhr.responseJSON.message;
                        } else {
                            alertMessage = 'Terjadi kesalahan saat menghapus temuan (Status: ' + xhr.status + '): ';
                            if (xhr.responseText) {
                                alertMessage += xhr.responseText.substring(0, 100) + '...';
                            } else {
                                alertMessage += 'Respons kosong. Cek log server.';
                            }
                        }

                        showAjaxAlert(alertMessage, 'danger');
                    }
                });
            });

            $(document).on('click', '.delete-temuan', function(e) {
                e.preventDefault();
                var id = $(this).data('id');
                if (confirm('Apakah Anda yakin ingin menghapus temuan ini?')) {
                    $.ajax({
                        url: '<?= base_url('api/temuans/') ?>' + id,
                        type: 'POST',
                        data: {
                            _method: 'DELETE',
                            '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
                        },
                        dataType: 'json',
                        success: function(response) {
                            myTable.ajax.reload();
                            showAjaxAlert(response.message || 'Temuan berhasil dihapus.', 'success');
                            if (response.csrf_hash) {
                                $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                            }
                        },
                        error: function(xhr) {
                            console.error('AJAX Error:', xhr.status, xhr.responseText);

                            let hasFieldErrors = false;
                            let alertMessage = '';

                            if (xhr.responseJSON && (xhr.responseJSON.messages || xhr.responseJSON.errors)) {
                                let errors = xhr.responseJSON.messages || xhr.responseJSON.errors;
                                let errorList = Object.values(errors).join('<br>');
                                alertMessage = 'Kesalahan validasi: <br>' + errorList;
                                hasFieldErrors = true;
                            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                                alertMessage = xhr.responseJSON.message;
                            } else {
                                alertMessage = 'Terjadi kesalahan saat menghapus temuan (Status: ' + xhr.status + '): ';
                                if (xhr.responseText) {
                                    alertMessage += xhr.responseText.substring(0, 100) + '...';
                                } else {
                                    alertMessage += 'Respons kosong. Cek log server.';
                                }
                            }

                            showAjaxAlert(alertMessage, 'danger');
                        }
                    });
                }
            });
        <?php else: ?>
            // Hide delete features jika tidak bisa delete
            $('.dt-buttons').hide();
        <?php endif; ?>

        $('[data-rel="tooltip"]').tooltip();
    });
</script>
<?= $this->endSection() ?>