@extends('backend.layouts.master')

@section('meta')
    <title>App Releases - APK Distribution | {{ config('app.name', 'Field Marketing') }}</title>
    <style>
        .ar-banner-btn {
            background-color: #ffffff;
        }

        .ar-banner-btn.btn-outline-primary:hover {
            background-color: var(--bs-primary, #0d6efd);
            color: #ffffff;
        }

        .ar-banner-btn.btn-outline-dark:hover {
            background-color: #212529;
            color: #ffffff;
        }

        #btnRefreshReleases {
            background-color: #ffffff;
            color: #4b5563;
            border-color: #d1d5db;
        }

        #btnRefreshReleases:hover,
        #btnRefreshReleases:focus {
            background-color: #4b5563;
            border-color: #4b5563;
            color: #ffffff;
        }

        .ar-banner-btn iconify-icon,
        #btnRefreshReleases iconify-icon,
        .js-copy-url iconify-icon,
        .js-show-qr iconify-icon,
        .js-activate-release iconify-icon,
        .js-delete-release iconify-icon,
        .ar-download-btn iconify-icon {
            color: currentColor !important;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">App Releases</h6>
            <p class="text-sm text-secondary-light mb-0">
                Upload Android APK builds (up to 250 MB), generate Short URL &amp; QR Code, and notify all MRs.
            </p>
        </div>
        <button type="button" class="btn btn-primary btn-sm px-14 py-8 radius-8 d-inline-flex align-items-center gap-1"
            data-bs-toggle="collapse" data-bs-target="#uploadApkCollapse" aria-expanded="true">
            <iconify-icon icon="solar:upload-outline" class="text-lg"></iconify-icon>
            Upload New APK
        </button>
    </div>

    {{-- Permanent Latest Download Short URL & QR Card --}}
    <div class="card radius-12 mb-24 border bg-primary-50">
        <div class="card-body p-20">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <div class="text-xs fw-semibold text-primary-600 text-uppercase mb-1">
                        Permanent Latest App Download Link (Auto-points to Active Version)
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <code class="fs-6 fw-semibold text-dark bg-white px-12 py-6 radius-6 border"
                            id="latestShortUrlText">{{ $latestDownloadUrl }}</code>
                        @if ($latestRelease)
                            <span class="badge bg-success-100 text-success-600 px-10 py-6 radius-6">
                                Active: {{ $latestRelease->version_name }} ({{ $latestRelease->formattedSize() }})
                            </span>
                        @else
                            <span class="badge bg-warning-focus text-warning-main px-10 py-6 radius-6">
                                No APK uploaded yet
                            </span>
                        @endif
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button"
                        class="btn btn-sm btn-outline-primary ar-banner-btn d-inline-flex align-items-center gap-1 js-copy-url"
                        data-url="{{ $latestDownloadUrl }}">
                        <iconify-icon icon="solar:copy-outline" class="text-base"></iconify-icon>
                        Copy Link
                    </button>
                    <button type="button"
                        class="btn btn-sm btn-outline-dark ar-banner-btn d-inline-flex align-items-center gap-1 js-show-qr"
                        data-url="{{ $latestDownloadUrl }}"
                        data-title="Latest App Download ({{ $latestRelease ? $latestRelease->version_name : 'Permanent Link' }})">
                        <iconify-icon icon="solar:qr-code-outline" class="text-base"></iconify-icon>
                        QR Code
                    </button>
                    @if ($latestRelease)
                        <a href="{{ $latestDownloadUrl }}"
                            class="btn btn-sm btn-success d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:download-outline" class="text-base"></iconify-icon>
                            Download Latest
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Upload New APK Form --}}
    <div class="collapse show mb-24" id="uploadApkCollapse">
        <div class="card radius-12">
            <div class="card-header">
                <h6 class="card-title mb-0 fw-semibold">Upload New APK Release</h6>
            </div>
            <div class="card-body">
                <form id="apkUploadForm" onsubmit="return false;">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="arAppName" class="form-label fw-medium">App Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="arAppName" name="app_name" class="form-control" placeholder="e.g. FMM"
                                required>
                        </div>

                        <div class="col-md-2">
                            <label for="arVersionName" class="form-label fw-medium">Version Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="arVersionName" name="version_name" class="form-control"
                                placeholder="e.g. 1.0.2" required>
                        </div>

                        <div class="col-md-2">
                            <label for="arVersionCode" class="form-label fw-medium">Version Code <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="arVersionCode" name="version_code" class="form-control" maxlength="50"
                                placeholder="e.g. 1.1.2" required>
                        </div>

                        <div class="col-md-4">
                            <label for="arApkFile" class="form-label fw-medium">APK File (.apk, Max 250 MB) <span
                                    class="text-danger">*</span></label>
                            <input type="file" id="arApkFile" class="form-control" accept=".apk" required>
                            <div class="text-xs text-muted mt-1" id="arFileInfo">Supports chunked upload up to 250 MB.</div>
                        </div>

                        <div class="col-md-8">
                            <label for="arNotes" class="form-label fw-medium">Release Notes / What's New</label>
                            <textarea id="arNotes" name="release_notes" rows="2" class="form-control"
                                placeholder="Describe what changed in this update..."></textarea>
                        </div>

                        <div class="col-md-4 d-flex flex-column justify-content-end gap-2">
                            <div class="form-check style-check d-flex align-items-center gap-2">
                                <input class="form-check-input m-0" type="checkbox" id="arIsActive" checked>
                                <label class="form-check-label fw-medium mb-0 cursor-pointer" for="arIsActive">
                                    Set as Active / Latest Version
                                </label>
                            </div>
                            <div class="form-check style-check d-flex align-items-center gap-2">
                                <input class="form-check-input m-0" type="checkbox" id="arNotifyMrs" checked>
                                <label class="form-check-label fw-medium mb-0 cursor-pointer" for="arNotifyMrs">
                                    Send Update Notification to All MRs
                                </label>
                            </div>
                        </div>

                        <div class="col-12 d-none" id="arProgressWrap">
                            <div class="d-flex justify-content-between text-xs fw-semibold mb-1">
                                <span id="arProgressLabel">Uploading...</span>
                                <span id="arProgressPct">0%</span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div id="arProgressBar"
                                    class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                    role="progressbar" style="width: 0%;"></div>
                            </div>
                        </div>

                        <div class="col-12 d-flex justify-content-end gap-2">
                            <button type="submit" id="btnUploadApk"
                                class="btn btn-primary px-20 py-9 d-inline-flex align-items-center gap-1">
                                <iconify-icon icon="solar:cloud-upload-outline" class="text-lg"></iconify-icon>
                                Upload &amp; Publish
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Releases List Table --}}
    <div class="card radius-12">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h6 class="card-title mb-0 fw-semibold">Uploaded APK Versions</h6>
            <button type="button" id="btnRefreshReleases"
                class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:refresh-outline" class="text-base"></iconify-icon>
                Refresh
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 55px;">S.L</th>
                            <th>App &amp; Version</th>
                            <th>File &amp; Size</th>
                            <th>Short URL</th>
                            <th class="text-center">QR Code</th>
                            <th class="text-center">Downloads</th>
                            <th class="text-center">Status</th>
                            <th>Uploaded</th>
                            <th class="text-end" style="width: 150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="arTableBody">
                        <tr>
                            <td colspan="9" class="text-center text-muted py-24">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- QR Code Modal --}}
    <div class="modal fade" id="qrCodeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content radius-12">
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold" id="qrModalTitle">Scan to Download APK</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-24">
                    <div id="qrCodeContainer" class="d-inline-block p-12 bg-white border radius-8 mb-12"></div>
                    <div class="text-xs text-muted text-break mb-16" id="qrModalUrl"></div>
                    <button type="button" id="btnDownloadQrPng"
                        class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                        <iconify-icon icon="solar:download-outline" class="text-base"></iconify-icon>
                        Download QR Image
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <script>
        (function() {
            const CHUNK_SIZE = 1536 * 1024; // 1.5 MB chunks (safe under 2M upload_max_filesize)
            const MAX_BYTES = 250 * 1024 * 1024;
            const getCsrf = () => $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function notify(icon, title, text) {
                if (window.Swal) {
                    Swal.fire({
                        icon,
                        title,
                        text,
                        timer: icon === 'success' ? 1800 : undefined,
                        showConfirmButton: icon !== 'success'
                    });
                } else {
                    alert(title + (text ? ': ' + text : ''));
                }
            }

            function loadReleases() {
                $.post("{{ route('app-releases.list.ajax') }}", {
                        _token: getCsrf()
                    })
                    .done(function(res) {
                        const rows = res.data || [];
                        if (!rows.length) {
                            $('#arTableBody').html(
                                '<tr><td colspan="9" class="text-center text-muted py-24">No APK releases uploaded yet.</td></tr>'
                            );
                            return;
                        }

                        const html = rows.map(r => {
                            const statusBadge = r.is_active ?
                                '<span class="badge bg-success-100 text-success-600 px-10 py-4 radius-6">Active</span>' :
                                '<span class="badge bg-neutral-200 text-secondary-light px-10 py-4 radius-6">Archived</span>';

                            const activateBtn = !r.is_active ?
                                `<button type="button" class="btn btn-xs btn-outline-success js-activate-release" data-url="${esc(r.activate_url)}" title="Set as Active">
                                        <iconify-icon icon="solar:check-circle-outline"></iconify-icon>
                                   </button>` :
                                '';

                            return `
                                <tr>
                                    <td>${String(r.sl).padStart(2, '0')}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">${esc(r.app_name)}</div>
                                        <div class="text-xs text-primary-600 fw-medium">${esc(r.version_name)} (Code: ${esc(r.version_code)})</div>
                                        ${r.release_notes ? `<div class="text-xs text-muted mt-1">${esc(r.release_notes).slice(0, 80)}</div>` : ''}
                                    </td>
                                    <td>
                                        <div class="text-sm text-dark">${esc(r.file_name)}</div>
                                        <div class="text-xs text-muted">${esc(r.formatted_size)}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <code class="text-xs bg-light px-8 py-4 radius-4 border">${esc(r.short_url)}</code>
                                            <button type="button" class="btn btn-xs btn-outline-primary js-copy-url" data-url="${esc(r.short_url)}" title="Copy Short URL">
                                                <iconify-icon icon="solar:copy-outline"></iconify-icon>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-dark js-show-qr d-inline-flex align-items-center gap-1"
                                            data-url="${esc(r.short_url)}"
                                            data-title="${esc(r.app_name)} ${esc(r.version_name)}">
                                            <iconify-icon icon="solar:qr-code-outline"></iconify-icon> QR
                                        </button>
                                    </td>
                                    <td class="text-center fw-semibold">${r.download_count}</td>
                                    <td class="text-center">${statusBadge}</td>
                                    <td>
                                        <div class="text-xs text-dark">${esc(r.uploader_name)}</div>
                                        <div class="text-xs text-muted">${esc(r.created_at)}</div>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <a href="${esc(r.short_url)}" class="btn btn-xs btn-outline-primary ar-download-btn" title="Download APK">
                                                <iconify-icon icon="solar:download-outline"></iconify-icon>
                                            </a>
                                            ${activateBtn}
                                            <button type="button" class="btn btn-xs btn-outline-danger js-delete-release" data-url="${esc(r.delete_url)}" title="Delete">
                                                <iconify-icon icon="mdi:delete"></iconify-icon>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('');

                        $('#arTableBody').html(html);
                    })
                    .fail(function() {
                        $('#arTableBody').html(
                            '<tr><td colspan="9" class="text-center text-danger py-24">Failed to load releases.</td></tr>'
                        );
                    });
            }

            $('#arApkFile').on('change', function() {
                const f = this.files && this.files[0];
                if (!f) {
                    $('#arFileInfo').text('Supports chunked upload up to 250 MB.');
                    return;
                }
                const mb = (f.size / 1048576).toFixed(2);
                $('#arFileInfo').text(`Selected: ${f.name} (${mb} MB)`);
            });

            $('#apkUploadForm').on('submit', async function(e) {
                e.preventDefault();
                const fileInput = document.getElementById('arApkFile');
                const file = fileInput.files && fileInput.files[0];
                if (!file) {
                    notify('warning', 'Missing File', 'Please select an .apk file.');
                    return;
                }
                if (!file.name.toLowerCase().endsWith('.apk')) {
                    notify('warning', 'Invalid File', 'Only .apk files are allowed.');
                    return;
                }
                if (file.size > MAX_BYTES) {
                    notify('warning', 'File Too Large', 'Maximum allowed APK size is 250 MB.');
                    return;
                }

                const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
                const uploadId = 'apk_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);

                $('#btnUploadApk').prop('disabled', true);
                $('#arProgressWrap').removeClass('d-none');
                $('#arProgressBar').css('width', '0%');
                $('#arProgressPct').text('0%');
                $('#arProgressLabel').text(`Uploading ${file.name}...`);

                try {
                    for (let idx = 0; idx < totalChunks; idx++) {
                        const start = idx * CHUNK_SIZE;
                        const end = Math.min(file.size, start + CHUNK_SIZE);
                        const fd = new FormData();
                        fd.append('_token', getCsrf());
                        fd.append('upload_id', uploadId);
                        fd.append('chunk_index', idx);
                        fd.append('total_chunks', totalChunks);
                        fd.append('chunk', file.slice(start, end), file.name);

                        await $.ajax({
                            url: "{{ route('app-releases.upload.chunk') }}",
                            type: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': getCsrf()
                            },
                            data: fd,
                            processData: false,
                            contentType: false,
                        });

                        const pct = Math.round(((idx + 1) / totalChunks) * 95);
                        const mbDone = (end / 1048576).toFixed(1);
                        const mbTotal = (file.size / 1048576).toFixed(1);
                        $('#arProgressBar').css('width', pct + '%');
                        $('#arProgressPct').text(pct + '%');
                        $('#arProgressLabel').text(`Uploading ${mbDone} MB / ${mbTotal} MB...`);
                    }

                    $('#arProgressLabel').text('Finalizing APK & sending notifications...');
                    const finalRes = await $.ajax({
                        url: "{{ route('app-releases.upload.finalize') }}",
                        type: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': getCsrf()
                        },
                        data: {
                            _token: getCsrf(),
                            upload_id: uploadId,
                            total_chunks: totalChunks,
                            file_name: file.name,
                            app_name: $('#arAppName').val(),
                            version_name: $('#arVersionName').val(),
                            version_code: $('#arVersionCode').val(),
                            release_notes: $('#arNotes').val(),
                            is_active: $('#arIsActive').is(':checked') ? 1 : 0,
                            notify_mrs: $('#arNotifyMrs').is(':checked') ? 1 : 0,
                        }
                    });

                    $('#arProgressBar').css('width', '100%');
                    $('#arProgressPct').text('100%');

                    notify('success', 'Uploaded!', finalRes.msg || 'APK published successfully.');
                    $('#arVersionName').val('');
                    $('#arVersionCode').val('');
                    $('#arNotes').val('');
                    fileInput.value = '';
                    $('#arFileInfo').text('Supports chunked upload up to 250 MB.');
                    loadReleases();
                    setTimeout(() => location.reload(), 1200);
                } catch (err) {
                    if (err && err.status === 419) {
                        notify('warning', 'Session Expired',
                            'Your session expired (CSRF token mismatch). Please refresh the page and upload again.'
                        );
                    } else {
                        const msg = err?.responseJSON?.message || err?.responseJSON?.msg ||
                            'Upload failed. Please try again.';
                        notify('error', 'Upload Failed', msg);
                    }
                } finally {
                    $('#btnUploadApk').prop('disabled', false);
                    setTimeout(() => $('#arProgressWrap').addClass('d-none'), 1500);
                }
            });

            $(document).on('click', '.js-copy-url', function() {
                const url = $(this).data('url');
                if (navigator.clipboard && url) {
                    navigator.clipboard.writeText(url).then(() => notify('success', 'Copied',
                        'Short URL copied to clipboard.'));
                }
            });

            $(document).on('click', '.js-show-qr', function() {
                const url = $(this).data('url');
                const title = $(this).data('title') || 'Scan to Download APK';
                $('#qrModalTitle').text(title);
                $('#qrModalUrl').text(url);
                const container = document.getElementById('qrCodeContainer');
                container.innerHTML = '';

                if (window.QRCode) {
                    new QRCode(container, {
                        text: url,
                        width: 210,
                        height: 210,
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } else {
                    container.innerHTML = '<div class="text-danger text-xs">QR library failed to load.</div>';
                }

                const modal = new bootstrap.Modal(document.getElementById('qrCodeModal'));
                modal.show();
            });

            $('#btnDownloadQrPng').on('click', function() {
                const canvas = document.querySelector('#qrCodeContainer canvas');
                const img = document.querySelector('#qrCodeContainer img');
                const dataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : null);
                if (!dataUrl) return;
                const a = document.createElement('a');
                a.href = dataUrl;
                a.download = 'app_download_qr.png';
                a.click();
            });

            $(document).on('click', '.js-activate-release', function() {
                const url = $(this).data('url');
                $.post(url, {
                        _token: getCsrf()
                    })
                    .done(res => {
                        notify('success', 'Updated', res.msg);
                        loadReleases();
                    })
                    .fail(() => notify('error', 'Failed', 'Could not activate version.'));
            });

            $(document).on('click', '.js-delete-release', function() {
                const url = $(this).data('url');
                const doDel = () => $.ajax({
                    url,
                    type: 'POST',
                    data: {
                        _token: getCsrf(),
                        _method: 'DELETE'
                    }
                }).done(res => {
                    notify('success', 'Deleted', res.msg);
                    loadReleases();
                }).fail(() => notify('error', 'Failed', 'Could not delete release.'));

                if (window.Swal) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Delete this APK release?',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, delete',
                        confirmButtonColor: '#d33'
                    }).then(r => {
                        if (r.isConfirmed) doDel();
                    });
                } else if (confirm('Delete this APK release?')) {
                    doDel();
                }
            });

            $('#btnRefreshReleases').on('click', loadReleases);
            loadReleases();
        })();
    </script>
@endsection
