@extends('backend.layouts.master')

@section('meta')
    <title>Field Marketing Reports</title>
    <style>
        .fm-report-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .fm-report-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08) !important;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Field Marketing Reports</h6>
            <p class="text-muted m-0">Select a report card to view detailed analytics and printable sheets.</p>
        </div>
        <ul class="d-flex align-items-center gap-2 mb-0">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Field Marketing Reports</li>
        </ul>
    </div>

    <div class="row g-4">
        {{-- 1. Monthly Report --}}
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('report.field-marketing.monthly') }}" class="text-decoration-none d-block h-100">
                <div class="card radius-12 h-100 border bg-gradient-start-1 hover-border-primary shadow-none fm-report-card">
                    <div class="card-body p-24 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-16">
                                <span
                                    class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-primary-50 text-primary-600">
                                    <iconify-icon icon="solar:calendar-date-bold-duotone" class="text-2xl"></iconify-icon>
                                </span>
                                <span class="badge bg-success-100 text-success-600 px-10 py-4 radius-6 text-xs">Active</span>
                            </div>
                            <h6 class="fw-semibold text-dark mb-8">Monthly Report</h6>
                            <p class="text-secondary-light text-sm mb-0">
                                MR-wise monthly expense breakdown (D.A, H.R, Total D.A, T.A, M.A, TOB, O.Exp & Total) with
                                printable sheet.
                            </p>
                        </div>
                        <div class="mt-20 d-flex align-items-center text-primary-600 fw-semibold text-sm gap-1">
                            <span>Open Report</span>
                            <iconify-icon icon="solar:arrow-right-outline" class="text-base"></iconify-icon>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 2. Quarterly Team Performance --}}
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('report.field-marketing.quarterly') }}" class="text-decoration-none d-block h-100">
                <div class="card radius-12 h-100 border bg-gradient-start-2 hover-border-primary shadow-none fm-report-card">
                    <div class="card-body p-24 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-16">
                                <span
                                    class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-info-focus text-info-main">
                                    <iconify-icon icon="solar:chart-square-bold-duotone" class="text-2xl"></iconify-icon>
                                </span>
                                <span class="badge bg-success-100 text-success-600 px-10 py-4 radius-6 text-xs">Active</span>
                            </div>
                            <h6 class="fw-semibold text-dark mb-8">Quarterly Team Performance</h6>
                            <p class="text-secondary-light text-sm mb-0">
                                Present Quarter vs Previous Quarter comparison for School-College, Coaching-Batch,
                                Teachers, CPV &amp; CPTV.
                            </p>
                        </div>
                        <div class="mt-20 d-flex align-items-center text-primary-600 fw-semibold text-sm gap-1">
                            <span>Open Report</span>
                            <iconify-icon icon="solar:arrow-right-outline" class="text-base"></iconify-icon>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 3. Marketing Representatives Performance --}}
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('report.field-marketing.mr-performance') }}" class="text-decoration-none d-block h-100">
                <div class="card radius-12 h-100 border bg-gradient-start-4 hover-border-primary shadow-none fm-report-card">
                    <div class="card-body p-24 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-16">
                                <span
                                    class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-success-100 text-success-600">
                                    <iconify-icon icon="solar:users-group-rounded-bold-duotone"
                                        class="text-2xl"></iconify-icon>
                                </span>
                                <span class="badge bg-success-100 text-success-600 px-10 py-4 radius-6 text-xs">Active</span>
                            </div>
                            <h6 class="fw-semibold text-dark mb-8">MR Performance List</h6>
                            <p class="text-secondary-light text-sm mb-0">
                                Individual MR breakdown: School, College, Coaching, Batch, Teacher, Raw Teacher, CPV, CPTV &amp;
                                Feedback.
                            </p>
                        </div>
                        <div class="mt-20 d-flex align-items-center text-primary-600 fw-semibold text-sm gap-1">
                            <span>Open Report</span>
                            <iconify-icon icon="solar:arrow-right-outline" class="text-base"></iconify-icon>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 4. Category Wise Average Visiting Performance --}}
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('report.field-marketing.category-average') }}" class="text-decoration-none d-block h-100">
                <div class="card radius-12 h-100 border bg-gradient-start-3 hover-border-primary shadow-none fm-report-card">
                    <div class="card-body p-24 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-16">
                                <span
                                    class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-warning-focus text-warning-main">
                                    <iconify-icon icon="solar:ranking-bold-duotone" class="text-2xl"></iconify-icon>
                                </span>
                                <span class="badge bg-success-100 text-success-600 px-10 py-4 radius-6 text-xs">Active</span>
                            </div>
                            <h6 class="fw-semibold text-dark mb-8">Category Wise Average Visiting</h6>
                            <p class="text-secondary-light text-sm mb-0">
                                Single or custom category selection sorted Top to Low with Top-10 average calculation.
                            </p>
                        </div>
                        <div class="mt-20 d-flex align-items-center text-primary-600 fw-semibold text-sm gap-1">
                            <span>Open Report</span>
                            <iconify-icon icon="solar:arrow-right-outline" class="text-base"></iconify-icon>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 5. Average Cost Per Visit --}}
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('report.field-marketing.average-cpv') }}" class="text-decoration-none d-block h-100">
                <div class="card radius-12 h-100 border bg-gradient-start-5 hover-border-primary shadow-none fm-report-card">
                    <div class="card-body p-24 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-16">
                                <span
                                    class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-lilac-100 text-lilac-600">
                                    <iconify-icon icon="solar:wallet-money-bold-duotone" class="text-2xl"></iconify-icon>
                                </span>
                                <span class="badge bg-success-100 text-success-600 px-10 py-4 radius-6 text-xs">Active</span>
                            </div>
                            <h6 class="fw-semibold text-dark mb-8">Average Cost Per Visit</h6>
                            <p class="text-secondary-light text-sm mb-0">
                                All MRs sorted Low to High by Min. CPV with average calculated from the 1st 10 MRs.
                            </p>
                        </div>
                        <div class="mt-20 d-flex align-items-center text-primary-600 fw-semibold text-sm gap-1">
                            <span>Open Report</span>
                            <iconify-icon icon="solar:arrow-right-outline" class="text-base"></iconify-icon>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 6. Division-Wise Representatives Performance --}}
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('report.field-marketing.division-performance') }}" class="text-decoration-none d-block h-100">
                <div class="card radius-12 h-100 border bg-gradient-start-1 hover-border-primary shadow-none fm-report-card">
                    <div class="card-body p-24 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-16">
                                <span
                                    class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-primary-50 text-primary-600">
                                    <iconify-icon icon="solar:map-bold-duotone" class="text-2xl"></iconify-icon>
                                </span>
                                <span class="badge bg-success-100 text-success-600 px-10 py-4 radius-6 text-xs">Active</span>
                            </div>
                            <h6 class="fw-semibold text-dark mb-8">Division-Wise Performance</h6>
                            <p class="text-secondary-light text-sm mb-0">
                                Division-by-division Previous vs This Quarter MR comparison &amp; Divisionally Progress %.
                            </p>
                        </div>
                        <div class="mt-20 d-flex align-items-center text-primary-600 fw-semibold text-sm gap-1">
                            <span>Open Report</span>
                            <iconify-icon icon="solar:arrow-right-outline" class="text-base"></iconify-icon>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 7. Quarterly Cost --}}
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('report.field-marketing.quarterly-cost') }}" class="text-decoration-none d-block h-100">
                <div class="card radius-12 h-100 border bg-gradient-start-3 hover-border-primary shadow-none fm-report-card">
                    <div class="card-body p-24 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-16">
                                <span
                                    class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-danger-100 text-danger-600">
                                    <iconify-icon icon="solar:calculator-bold-duotone" class="text-2xl"></iconify-icon>
                                </span>
                                <span class="badge bg-success-100 text-success-600 px-10 py-4 radius-6 text-xs">Active</span>
                            </div>
                            <h6 class="fw-semibold text-dark mb-8">Quarterly Cost</h6>
                            <p class="text-secondary-light text-sm mb-0">
                                3-month Quarter cost sheet: Salary, T.A, D.A, House Rent, M.A, Others (incl. H.A), TOB &amp; Specimen Copy.
                            </p>
                        </div>
                        <div class="mt-20 d-flex align-items-center text-primary-600 fw-semibold text-sm gap-1">
                            <span>Open Report</span>
                            <iconify-icon icon="solar:arrow-right-outline" class="text-base"></iconify-icon>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>
@endsection
