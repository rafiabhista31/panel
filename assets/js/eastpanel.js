/**
 * EastPanel Custom JavaScript
 * Extends RuangAdmin (Bootstrap 4 + jQuery + DataTables + Chart.js)
 */

/* ============================================================
   GLOBAL DataTables DEFAULTS (Indonesian language)
   ============================================================ */
if (typeof $.fn.dataTable !== 'undefined') {
    $.extend($.fn.dataTable.defaults, {
        responsive:  true,
        paging:      true,
        searching:   true,
        ordering:    true,
        lengthMenu:  [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
        pageLength:  25,
        language: {
            search:           'Cari:',
            lengthMenu:       'Tampilkan _MENU_ entri',
            info:             'Menampilkan _START_ sampai _END_ dari _TOTAL_ entri',
            infoEmpty:        'Menampilkan 0 sampai 0 dari 0 entri',
            infoFiltered:     '(difilter dari _MAX_ total entri)',
            paginate: {
                first:    'Pertama',
                last:     'Terakhir',
                next:     'Berikutnya',
                previous: 'Sebelumnya'
            },
            zeroRecords:   'Tidak ada data yang cocok',
            emptyTable:    'Tidak ada data tersedia',
            processing:    '<i class="fas fa-spinner fa-spin"></i> Memproses...',
            loadingRecords:'Memuat...'
        },
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
             '<"row"<"col-sm-12"tr>>' +
             '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        drawCallback: function() {
            // Re-init tooltips on redraw
            $('[data-toggle="tooltip"]').tooltip();
        }
    });
}

/* ============================================================
   DOCUMENT READY
   ============================================================ */
$(document).ready(function () {

    /* ----------------------------------------------------------
       1. Initialize DataTables on all .datatable elements
       ---------------------------------------------------------- */
    if (typeof $.fn.dataTable !== 'undefined') {
        $('.datatable').each(function () {
            if (!$.fn.dataTable.isDataTable(this)) {
                $(this).DataTable();
            }
        });
    }

    /* ----------------------------------------------------------
       2. Flash message auto-hide after 5 seconds
       ---------------------------------------------------------- */
    setTimeout(function () {
        $('.alert.alert-dismissible:not(.alert-permanent)').fadeOut(500, function () {
            $(this).remove();
        });
    }, 5000);

    /* ----------------------------------------------------------
       7. Sidebar active state detection
       ---------------------------------------------------------- */
    EastPanel.sidebar.highlightActive();

    /* ----------------------------------------------------------
       8. Form validation
       ---------------------------------------------------------- */
    EastPanel.forms.init();

    /* ----------------------------------------------------------
       10. Initialize Bootstrap Tooltips and Popovers
       ---------------------------------------------------------- */
    $('[data-toggle="tooltip"]').tooltip({ boundary: 'window' });
    $('[data-toggle="popover"]').popover({ boundary: 'window' });

    /* ----------------------------------------------------------
       6. Dashboard charts (only if canvas#storageChart exists)
       ---------------------------------------------------------- */
    if ($('#storageChart').length && typeof Chart !== 'undefined') {
        EastPanel.charts.initStorageChart();
    }
    if ($('#activityChart').length && typeof Chart !== 'undefined') {
        EastPanel.charts.initActivityChart();
    }

    /* ----------------------------------------------------------
       File Manager bindings (only on file-manager page)
       ---------------------------------------------------------- */
    if ($('#fileManagerContainer').length) {
        EastPanel.fileManager.init();
    }

    /* ----------------------------------------------------------
       Animate counters on dashboard
       ---------------------------------------------------------- */
    EastPanel.dashboard.animateCounters();

});

/* ============================================================
   EASTPANEL NAMESPACE
   ============================================================ */
var EastPanel = EastPanel || {};

/* ============================================================
   3. CONFIRM DELETE HELPER
   ============================================================ */
EastPanel.confirmDelete = function (message, callback) {
    message = message || 'Apakah Anda yakin ingin menghapus item ini?';

    // If SweetAlert2 is available
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d63031',
            cancelButtonColor:  '#6c757d',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText:  'Batal'
        }).then(function (result) {
            if (result.isConfirmed && typeof callback === 'function') {
                callback();
            }
        });
        return;
    }

    // Fallback to Bootstrap modal if #confirmDeleteModal exists
    var $modal = $('#confirmDeleteModal');
    if ($modal.length) {
        $modal.find('.modal-body p').text(message);
        $modal.find('#confirmDeleteBtn').off('click').on('click', function () {
            $modal.modal('hide');
            if (typeof callback === 'function') callback();
        });
        $modal.modal('show');
        return;
    }

    // Native confirm as last fallback
    if (window.confirm(message) && typeof callback === 'function') {
        callback();
    }
};

// Alias for quick inline use
function confirmDelete(message, callback) {
    return EastPanel.confirmDelete(message, callback);
}

/* ============================================================
   4. AJAX HELPER
   ============================================================ */
EastPanel.ajax = {
    /**
     * ajaxRequest(url, method, data, successCallback, errorCallback)
     * CSRF-safe jQuery AJAX wrapper.
     */
    request: function (url, method, data, successCallback, errorCallback) {
        method = (method || 'GET').toUpperCase();

        // Get CSRF token from meta tag if present
        var csrfToken = $('meta[name="csrf-token"]').attr('content') || '';

        $.ajax({
            url:         url,
            type:        method,
            data:        data,
            dataType:    'json',
            headers:     {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function (response) {
                if (typeof successCallback === 'function') {
                    successCallback(response);
                }
            },
            error: function (xhr, status, error) {
                console.error('[EastPanel AJAX Error]', status, error);
                if (typeof errorCallback === 'function') {
                    errorCallback(xhr, status, error);
                } else {
                    EastPanel.notify('error', 'Terjadi kesalahan: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : error));
                }
            }
        });
    }
};

// Global alias
function ajaxRequest(url, method, data, successCallback, errorCallback) {
    return EastPanel.ajax.request(url, method, data, successCallback, errorCallback);
}

/* ============================================================
   NOTIFY HELPER
   ============================================================ */
EastPanel.notify = function (type, message) {
    var iconMap = { success: 'check-circle', error: 'times-circle', warning: 'exclamation-triangle', info: 'info-circle' };
    var classMap = { success: 'success', error: 'danger', warning: 'warning', info: 'info' };
    var icon  = iconMap[type]  || 'info-circle';
    var cls   = classMap[type] || 'info';

    var $toast = $(
        '<div class="alert alert-' + cls + ' alert-dismissible fade show position-fixed" ' +
        'style="top:1rem;right:1rem;z-index:9999;min-width:280px;" role="alert">' +
        '<i class="fas fa-' + icon + ' mr-2"></i>' + message +
        '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>' +
        '</div>'
    );
    $('body').append($toast);
    setTimeout(function () { $toast.alert('close'); }, 4000);
};

/* ============================================================
   5. FILE MANAGER JS
   ============================================================ */
EastPanel.fileManager = {
    init: function () {
        this.bindUpload();
        this.bindDelete();
        this.bindRename();
        this.bindEdit();
        this.bindSelectAll();
    },

    /* Upload with progress */
    bindUpload: function () {
        $('#uploadForm').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var formData = new FormData(this);
            var $btn = $form.find('[type="submit"]');
            var $progress = $('#uploadProgress');
            var $bar = $progress.find('.progress-bar');

            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Mengupload...');
            $progress.removeClass('d-none');

            $.ajax({
                url:         $form.attr('action') || window.location.href,
                type:        'POST',
                data:        formData,
                processData: false,
                contentType: false,
                xhr: function () {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener('progress', function (evt) {
                        if (evt.lengthComputable) {
                            var pct = Math.round((evt.loaded / evt.total) * 100);
                            $bar.css('width', pct + '%').text(pct + '%');
                        }
                    }, false);
                    return xhr;
                },
                success: function (resp) {
                    if (resp && resp.success) {
                        EastPanel.notify('success', 'File berhasil diupload.');
                        setTimeout(function () { location.reload(); }, 800);
                    } else {
                        EastPanel.notify('error', (resp && resp.message) ? resp.message : 'Upload gagal.');
                    }
                },
                error: function () {
                    EastPanel.notify('error', 'Upload gagal. Periksa koneksi Anda.');
                },
                complete: function () {
                    $btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Upload');
                    $bar.css('width', '0%').text('');
                    $progress.addClass('d-none');
                }
            });
        });
    },

    /* Delete confirmation */
    bindDelete: function () {
        $(document).on('click', '.btn-delete-file', function (e) {
            e.preventDefault();
            var $btn      = $(this);
            var filename  = $btn.data('filename') || $btn.data('name') || 'file ini';
            var deleteUrl = $btn.data('url') || $btn.attr('href');

            EastPanel.confirmDelete('Hapus "' + filename + '"?', function () {
                EastPanel.ajax.request(deleteUrl, 'POST', { _action: 'delete', filename: filename },
                    function (resp) {
                        if (resp && resp.success) {
                            EastPanel.notify('success', '"' + filename + '" dihapus.');
                            $btn.closest('.file-card, tr').fadeOut(300, function () { $(this).remove(); });
                        } else {
                            EastPanel.notify('error', (resp && resp.message) || 'Gagal menghapus.');
                        }
                    }
                );
            });
        });
    },

    /* Rename modal population */
    bindRename: function () {
        $(document).on('click', '.btn-rename-file', function () {
            var oldName = $(this).data('filename') || $(this).data('name');
            $('#renameModal #oldFilename').val(oldName);
            $('#renameModal #newFilename').val(oldName);
            $('#renameModal').modal('show');
        });

        $('#renameForm').on('submit', function (e) {
            e.preventDefault();
            var oldName = $('#renameModal #oldFilename').val();
            var newName = $('#renameModal #newFilename').val().trim();
            if (!newName) { EastPanel.notify('warning', 'Nama baru tidak boleh kosong.'); return; }

            EastPanel.ajax.request(window.location.href, 'POST',
                { _action: 'rename', old_name: oldName, new_name: newName },
                function (resp) {
                    if (resp && resp.success) {
                        EastPanel.notify('success', 'File berhasil diubah nama.');
                        $('#renameModal').modal('hide');
                        setTimeout(function () { location.reload(); }, 600);
                    } else {
                        EastPanel.notify('error', (resp && resp.message) || 'Gagal mengubah nama.');
                    }
                }
            );
        });
    },

    /* Edit file modal — load content via AJAX */
    bindEdit: function () {
        $(document).on('click', '.btn-edit-file', function () {
            var filename = $(this).data('filename') || $(this).data('name');
            var loadUrl  = $(this).data('url') || window.location.href;

            $('#editFileModal #editFilename').val(filename);
            $('#editFileModal #editFileContent').val('').prop('disabled', true);
            $('#editFileModal').modal('show');

            EastPanel.ajax.request(loadUrl, 'GET',
                { _action: 'get_content', filename: filename },
                function (resp) {
                    if (resp && resp.success) {
                        $('#editFileModal #editFileContent').val(resp.content).prop('disabled', false);
                    } else {
                        EastPanel.notify('error', 'Gagal memuat isi file.');
                        $('#editFileModal').modal('hide');
                    }
                }
            );
        });

        $('#editFileForm').on('submit', function (e) {
            e.preventDefault();
            var filename = $('#editFileModal #editFilename').val();
            var content  = $('#editFileModal #editFileContent').val();

            EastPanel.ajax.request(window.location.href, 'POST',
                { _action: 'save_content', filename: filename, content: content },
                function (resp) {
                    if (resp && resp.success) {
                        EastPanel.notify('success', 'File disimpan.');
                        $('#editFileModal').modal('hide');
                    } else {
                        EastPanel.notify('error', (resp && resp.message) || 'Gagal menyimpan.');
                    }
                }
            );
        });
    },

    /* Select all checkbox */
    bindSelectAll: function () {
        $('#selectAll').on('change', function () {
            $('.file-checkbox').prop('checked', $(this).is(':checked'));
        });
    }
};

/* ============================================================
   6. DASHBOARD CHARTS (Chart.js)
   ============================================================ */
EastPanel.charts = {
    initStorageChart: function () {
        var ctx = document.getElementById('storageChart').getContext('2d');

        // Gradient fill
        var gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0,   'rgba(108, 92, 231, 0.8)');
        gradient.addColorStop(1,   'rgba(108, 92, 231, 0.05)');

        var used   = parseFloat($('#storageUsed').data('value')  || 0);
        var total  = parseFloat($('#storageTotal').data('value') || 100);
        var free   = Math.max(total - used, 0);

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Terpakai', 'Tersedia'],
                datasets: [{
                    data:            [used, free],
                    backgroundColor: ['#6c5ce7', '#e9ecef'],
                    borderWidth:     0,
                    hoverOffset:     6
                }]
            },
            options: {
                cutout:    '72%',
                animation: { animateRotate: true, duration: 1000 },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ctx.label + ': ' + ctx.parsed.toFixed(2) + ' MB';
                            }
                        }
                    }
                }
            }
        });
    },

    initActivityChart: function () {
        var ctx = document.getElementById('activityChart').getContext('2d');
        var gradient = ctx.createLinearGradient(0, 0, 0, 200);
        gradient.addColorStop(0, 'rgba(108,92,231,0.6)');
        gradient.addColorStop(1, 'rgba(108,92,231,0.0)');

        var labels = [];
        var values = [];
        $('#activityChart').data('labels') && (labels = $('#activityChart').data('labels').split(','));
        $('#activityChart').data('values') && (values = $('#activityChart').data('values').split(',').map(Number));

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label:           'Aktivitas',
                    data:            values,
                    fill:            true,
                    backgroundColor: gradient,
                    borderColor:     '#6c5ce7',
                    borderWidth:     2,
                    tension:         0.4,
                    pointBackgroundColor: '#3b2d8f',
                    pointRadius:     4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                },
                animation: { duration: 1000 }
            }
        });
    }
};

/* ============================================================
   7. SIDEBAR ACTIVE STATE
   ============================================================ */
EastPanel.sidebar = {
    highlightActive: function () {
        var currentPage = window.location.pathname.split('/').pop() || 'index.php';
        var currentSearch = window.location.search;

        $('.sidebar .nav-link').each(function () {
            var href = $(this).attr('href') || '';
            var hrefPage = href.split('/').pop();

            if (!href || href === '#') return;

            // Match on filename + query string when available
            if (hrefPage === currentPage) {
                // Check query params too if link has them
                var linkSearch = href.indexOf('?') !== -1 ? href.substring(href.indexOf('?')) : '';
                if (!linkSearch || linkSearch === currentSearch) {
                    $(this).addClass('active');
                    $(this).closest('.nav-item').addClass('active');
                    // Open parent collapse
                    $(this).closest('.collapse').addClass('show');
                    $(this).closest('.nav-item').prev('.nav-item').find('[data-toggle="collapse"]').attr('aria-expanded', 'true');
                }
            }
        });
    }
};

/* ============================================================
   8. FORM VALIDATION
   ============================================================ */
EastPanel.forms = {
    init: function () {
        // Password confirmation match
        $('form').on('submit', function (e) {
            var $pass    = $(this).find('[name="password"]');
            var $confirm = $(this).find('[name="password_confirm"], [name="confirm_password"]');

            if ($pass.length && $confirm.length) {
                if ($pass.val() !== $confirm.val()) {
                    e.preventDefault();
                    EastPanel.notify('error', 'Password dan konfirmasi password tidak cocok.');
                    $confirm.addClass('is-invalid').focus();
                    return false;
                }
            }

            // Minimum password length (6)
            if ($pass.length && $pass.val().length > 0 && $pass.val().length < 6) {
                e.preventDefault();
                EastPanel.notify('error', 'Password minimal 6 karakter.');
                $pass.addClass('is-invalid').focus();
                return false;
            }

            // Minimum username length (3)
            var $username = $(this).find('[name="username"]');
            if ($username.length && $username.val().length > 0 && $username.val().length < 3) {
                e.preventDefault();
                EastPanel.notify('error', 'Username minimal 3 karakter.');
                $username.addClass('is-invalid').focus();
                return false;
            }
        });

        // Clear invalid state on input
        $('form').on('input', '.is-invalid', function () {
            $(this).removeClass('is-invalid');
        });

        // Confirm password live check
        $(document).on('input', '[name="password_confirm"], [name="confirm_password"]', function () {
            var $pass = $(this).closest('form').find('[name="password"]');
            if ($pass.val() && $(this).val() && $pass.val() !== $(this).val()) {
                $(this).addClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('Password tidak cocok.');
            } else {
                $(this).removeClass('is-invalid').addClass('is-valid');
            }
        });
    }
};

/* ============================================================
   DASHBOARD COUNTER ANIMATION
   ============================================================ */
EastPanel.dashboard = {
    animateCounters: function () {
        $('.counter-animate').each(function () {
            var $el   = $(this);
            var end   = parseFloat($el.data('value') || $el.text()) || 0;
            var start = 0;
            var duration = 1000;
            var step     = end / (duration / 16);
            var current  = start;
            var suffix   = $el.data('suffix') || '';

            var timer = setInterval(function () {
                current += step;
                if (current >= end) {
                    current = end;
                    clearInterval(timer);
                }
                $el.text(Number.isInteger(end) ? Math.floor(current) + suffix : current.toFixed(2) + suffix);
            }, 16);
        });
    }
};
