@extends('backend.layouts.master')

@section('meta')
    <title>MR Location Map</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">MR Location Map</h6>
            <p class="m-0">View Marketing Representative location history by date</p>
        </div>

        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">MR Location Map</li>
        </ul>
    </div>

    <div class="card mb-24">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h5 class="card-title mb-0">Global Tracking Distance (All Representatives)</h5>
                <p class="m-0 text-secondary text-sm">Set how many meters an MR must move before recording/sending the next location point</p>
            </div>
            <span class="badge bg-info-focus text-info-main border border-info-main px-12 py-6 radius-4 fw-semibold" id="activeDistanceBadge">
                Active: {{ $distance ?? mr_location_distance() }} m
            </span>
        </div>

        <div class="card-body">
            <form id="globalDistanceForm" method="POST" action="{{ route('locations.distance.update') }}">
                @csrf
                <div class="row align-items-end g-3">
                    <div class="col-md-8 col-lg-5">
                        <label for="locationDistanceInput" class="form-label fw-semibold">Custom Distance (Meters)</label>
                        <div class="input-group">
                            <input type="number" name="location_distance" id="locationDistanceInput"
                                class="form-control" min="1" max="100000"
                                value="{{ old('location_distance', $distance ?? mr_location_distance()) }}" required>
                            <span class="input-group-text">meters</span>
                        </div>
                        <div class="invalid-feedback d-block location_distance-error" style="display:none"></div>
                    </div>

                    <div class="col-md-4 col-lg-2">
                        <button type="submit" id="btnSaveDistance"
                            class="btn btn-success w-100 d-flex align-items-center justify-content-center gap-2">
                            <iconify-icon icon="solar:diskette-outline" class="text-lg"></iconify-icon> Save
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Location Search</h5>
        </div>

        <div class="card-body">

            <form method="GET" action="{{ route('locations.map') }}">

                <div class="row align-items-end">
                    <div class="col-md-5">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Marketing Representative
                            </label>

                            <select name="user_id" id="mrLocationUserSelect" class="form-control js-s2"
                                placeholder="Select Marketing Representative" required>
                                <option value="">Select Marketing Representative</option>

                                @foreach ($mrs as $mr)
                                    <option value="{{ $mr->user_id }}"
                                        {{ request('user_id') == $mr->user_id ? 'selected' : '' }}>
                                        {{ $mr->user?->name ?? 'N/A' }}
                                        @if ($mr->employee_id)
                                            - {{ $mr->employee_id }}
                                        @endif
                                    </option>
                                @endforeach

                            </select>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold"> Date </label>
                            <input type="date" name="date" class="form-control" value="{{ request('date') }}"
                                required>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="mb-3">
                            <button type="submit"
                                class="btn btn-primary w-100 d-flex align-items-center justify-content-center gap-2">
                                <iconify-icon icon="solar:map-point-outline" class="text-xl"></iconify-icon> Show Location
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>


    @if ($location)
        @php
            $latitudes = is_array($location->latitude) ? $location->latitude : [$location->latitude];

            $longitudes = is_array($location->longitude) ? $location->longitude : [$location->longitude];

            $coordinates = [];

            foreach ($latitudes as $index => $latitude) {
                if (isset($longitudes[$index])) {
                    $coordinates[] = [
                        'lat' => (float) $latitude,
                        'lng' => (float) $longitudes[$index],
                    ];
                }
            }
        @endphp

        <div class="card mt-24">

            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="card-title mb-0">
                        Location Route
                    </h5>

                    <p class="mb-0 mt-1 text-secondary">
                        Date: {{ $location->date->format('d M Y') }}
                    </p>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="badge bg-primary">
                        {{ count($coordinates) }} Location Points
                    </span>
                    <span class="badge bg-info text-white">
                        Interval: {{ $location->distance ?? ($distance ?? mr_location_distance()) }} m
                    </span>
                    <span class="badge bg-success text-white">
                        Total Distance: {{ ($totalDistanceMeters ?? 0) >= 1000 ? number_format($totalDistanceMeters / 1000, 2) . ' km' : number_format($totalDistanceMeters ?? 0, 1) . ' m' }}
                    </span>
                </div>
            </div>

            <div class="card-body">

                @if (count($coordinates) > 0)
                    <div id="mr-location-map" style="height: 600px; width: 100%; border-radius: 8px;">
                    </div>
                @else
                    <div class="alert alert-warning mb-0">
                        No valid location coordinates found for this date.
                    </div>
                @endif

            </div>
        </div>
    @elseif(request()->filled('user_id') && request()->filled('date'))
        <div class="card mt-24">
            <div class="card-body">

                <div class="alert alert-warning mb-0">
                    No location data found for the selected Marketing Representative
                    on {{ \Carbon\Carbon::parse(request('date'))->format('d M Y') }}.
                </div>

            </div>
        </div>
    @endif
@endsection


@section('script')
    {{-- Leaflet CSS --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    {{-- Leaflet JS --}}
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        (function initMrSelect2() {
            if (typeof jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') {
                setTimeout(initMrSelect2, 30);
                return;
            }

            jQuery(function($) {
                const $repSelect = $('#mrLocationUserSelect');
                if ($repSelect.length) {
                    if (window.S2 && typeof window.S2.init === 'function') {
                        window.S2.init($repSelect, {
                            placeholder: 'Select Marketing Representative',
                            allowClear: true,
                            width: '100%'
                        });
                    } else {
                        $repSelect.select2({
                            placeholder: 'Select Marketing Representative',
                            allowClear: true,
                            width: '100%'
                        });
                    }
                }
            });
        })();

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('globalDistanceForm');
            const input = document.getElementById('locationDistanceInput');
            const badge = document.getElementById('activeDistanceBadge');
            const saveBtn = document.getElementById('btnSaveDistance');

            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const errEl = form.querySelector('.location_distance-error');
                    if (errEl) {
                        errEl.style.display = 'none';
                        errEl.textContent = '';
                    }

                    const origHtml = saveBtn.innerHTML;
                    saveBtn.disabled = true;
                    saveBtn.textContent = 'Saving...';

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams(new FormData(form)).toString(),
                    })
                    .then(async res => {
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            throw { status: res.status, data };
                        }
                        return data;
                    })
                    .then(data => {
                        const val = data.location_distance ?? input.value;
                        if (badge) badge.textContent = 'Active: ' + val + ' m';
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Updated',
                                text: data.msg || 'Global tracking distance updated.',
                                timer: 1400,
                                showConfirmButton: false
                            });
                        }
                    })
                    .catch(err => {
                        const msg = err?.data?.errors?.location_distance?.[0]
                            || err?.data?.message
                            || err?.data?.msg
                            || 'Failed to update distance.';
                        if (errEl && err?.status === 422) {
                            errEl.textContent = msg;
                            errEl.style.display = 'block';
                        } else if (window.Swal) {
                            Swal.fire({
                                icon: err?.status === 403 ? 'warning' : 'error',
                                title: err?.status === 403 ? 'Forbidden' : 'Error',
                                text: msg
                            });
                        } else {
                            alert(msg);
                        }
                    })
                    .finally(() => {
                        saveBtn.disabled = false;
                        saveBtn.innerHTML = origHtml;
                    });
                });
            }
        });
    </script>


    @if ($location && isset($coordinates) && count($coordinates) > 0)
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const locations = @json($coordinates);
                if (!locations.length) {
                    return;
                }

                const map = L.map('mr-location-map');

                L.tileLayer(
                    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    }
                ).addTo(map);


                const routeCoordinates = locations.map(function(location) {
                    return [
                        location.lat,
                        location.lng
                    ];
                });


                // Draw route line

                const polyline = L.polyline(routeCoordinates, {
                    weight: 5
                }).addTo(map);


                //Add markers

                locations.forEach(function(location, index) {

                    const marker = L.marker([
                        location.lat,
                        location.lng
                    ]).addTo(map);


                    let title = 'Location #' + (index + 1);

                    if (index === 0) {
                        title += ' - Start Location';
                    }

                    if (index === locations.length - 1) {
                        title += ' - Last Location';
                    }


                    marker.bindPopup(`
                        <div style="min-width: 180px;">
                            <strong>${title}</strong>
                            <hr style="margin: 6px 0;">
                            <div>
                                <strong>Latitude:</strong>
                                ${location.lat}
                            </div>
                            <div>
                                <strong>Longitude:</strong>
                                ${location.lng}
                            </div>
                        </div>
                    `);

                });


                map.fitBounds(polyline.getBounds(), {
                    padding: [30, 30]
                });
            });
        </script>
    @endif
@endsection
