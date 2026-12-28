@extends('backend.layouts.master')
@section('meta')
    <title>Dashboard </title>
@endsection
@section('content')
    <div class="dashboard-main-body">

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">

            <h6 class="fw-semibold mb-0 d-flex align-items-center gap-2">
                <span>
                    {{ optional($companySettings)->name ?? config('app.name') }}
                </span>

                <small class=" text-success fw-medium">
                    — Field Marketing &amp; Inventory
                </small>
                <span
                    class="badge border text-sm fw-semibold text-success-600 bg-success-100 px-20 py-9 radius-4">{{ ucwords(Auth::user()?->role->name ?? 'Guest user') }}</span>

            </h6>

            <ul class="d-flex align-items-center gap-2">
                <li class="fw-medium">
                    <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                        Dashboard
                    </a>
                </li>
                <li>-</li>
                <li class="fw-medium">Field Marketing &amp; Inventory</li>
            </ul>
        </div>

        <div class="row gy-4">
            {{-- <div class="col-12">
                <div class="card radius-12">
                    <div class="card-body p-16">
                        <div class="row gy-4">
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-1 left-line line-bg-primary position-relative overflow-hidden">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                                        <div>
                                            <span class="mb-2 fw-medium text-secondary-light text-md">Gross Sales</span>
                                            <h6 class="fw-semibold mb-1">$40,000</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl mb-12 bg-primary-100 text-primary-600">
                                            <i class="ri-shopping-cart-fill"></i>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0"><span
                                            class="bg-success-focus px-1 rounded-2 fw-medium text-success-main text-sm"><i
                                                class="ri-arrow-right-up-line"></i> 80%</span> From last month </p>
                                </div>
                            </div>
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-2 left-line line-bg-lilac position-relative overflow-hidden">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                                        <div>
                                            <span class="mb-2 fw-medium text-secondary-light text-md">Total Purchase</span>
                                            <h6 class="fw-semibold mb-1">$35,000</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl mb-12 bg-lilac-200 text-lilac-600">
                                            <i class="ri-handbag-fill"></i>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0"><span
                                            class="bg-success-focus px-1 rounded-2 fw-medium text-success-main text-sm"><i
                                                class="ri-arrow-right-up-line"></i> 95%</span> From last month </p>
                                </div>
                            </div>
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-3 left-line line-bg-success position-relative overflow-hidden">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                                        <div>
                                            <span class="mb-2 fw-medium text-secondary-light text-md">Total Income</span>
                                            <h6 class="fw-semibold mb-1">$30,000</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl mb-12 bg-success-200 text-success-600">
                                            <i class="ri-shopping-cart-fill"></i>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0"><span
                                            class="bg-danger-focus px-1 rounded-2 fw-medium text-danger-main text-sm"><i
                                                class="ri-arrow-right-down-line"></i> 30%</span> From last month </p>
                                </div>
                            </div>
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-4 left-line line-bg-warning position-relative overflow-hidden">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                                        <div>
                                            <span class="mb-2 fw-medium text-secondary-light text-md">Total Expense</span>
                                            <h6 class="fw-semibold mb-1">$7,000</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl mb-12 bg-warning-focus text-warning-600">
                                            <i class="ri-shopping-cart-fill"></i>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0"><span
                                            class="bg-success-focus px-1 rounded-2 fw-medium text-success-main text-sm"><i
                                                class="ri-arrow-right-up-line"></i> 60%</span> From last month </p>
                                </div>
                            </div>
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-4 left-line line-bg-warning position-relative overflow-hidden">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                                        <div>
                                            <span class="mb-2 fw-medium text-secondary-light text-md">Total Expense</span>
                                            <h6 class="fw-semibold mb-1">$7,000</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl mb-12 bg-warning-focus text-warning-600">
                                            <i class="ri-shopping-cart-fill"></i>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0"><span
                                            class="bg-success-focus px-1 rounded-2 fw-medium text-success-main text-sm"><i
                                                class="ri-arrow-right-up-line"></i> 60%</span> From last month </p>
                                </div>
                            </div>
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-4 left-line line-bg-warning position-relative overflow-hidden">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                                        <div>
                                            <span class="mb-2 fw-medium text-secondary-light text-md">Total Expense</span>
                                            <h6 class="fw-semibold mb-1">$7,000</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl mb-12 bg-warning-focus text-warning-600">
                                            <i class="ri-shopping-cart-fill"></i>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0"><span
                                            class="bg-success-focus px-1 rounded-2 fw-medium text-success-main text-sm"><i
                                                class="ri-arrow-right-up-line"></i> 60%</span> From last month </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div> --}}

            <div class="col-12">
                <div class="card radius-12">
                    <div class="card-body p-16">
                        <div class="row gy-4">

                            <!-- 1. Today Spot Sales -->
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-3 left-line line-bg-success position-relative overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-8">
                                        <div>
                                            <span class="fw-medium text-secondary-light text-md">Today Spot Sales</span>
                                            <h6 class="fw-semibold mb-1">৳ {{ number_format($todaySpotSales, 2) }}</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl bg-success-200 text-success-600">
                                            <iconify-icon icon="ri:money-dollar-circle-fill"></iconify-icon>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0">
                                        <span class="{{ $todaySalesChange['up'] ? 'bg-success-focus text-success-main' : 'bg-danger-focus text-danger-main' }} px-1 rounded-2 fw-medium text-sm">
                                            <i class="{{ $todaySalesChange['up'] ? 'ri-arrow-right-up-line' : 'ri-arrow-right-down-line' }}"></i> {{ $todaySalesChange['pct'] }}%
                                        </span> From yesterday
                                    </p>
                                </div>
                            </div>

                            <!-- 2. Total Spot Sales -->
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-1 left-line line-bg-primary position-relative overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-8">
                                        <div>
                                            <span class="fw-medium text-secondary-light text-md">Total Spot Sales</span>
                                            <h6 class="fw-semibold mb-1">৳ {{ number_format($totalSpotSales, 2) }}</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl bg-primary-100 text-primary-600">
                                            <iconify-icon icon="ri:shopping-cart-2-fill"></iconify-icon>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0">
                                        <span class="text-secondary-light">This Month:</span>
                                        <strong class="text-dark">৳ {{ number_format($monthlySpotSales, 2) }}</strong>
                                    </p>
                                </div>
                            </div>

                            <!-- 3. Sale Amount Deposited -->
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-2 left-line line-bg-lilac position-relative overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-8">
                                        <div>
                                            <span class="fw-medium text-secondary-light text-md">Sale Deposited</span>
                                            <h6 class="fw-semibold mb-1">৳ {{ number_format($totalDeposited, 2) }}</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl bg-lilac-200 text-lilac-600">
                                            <iconify-icon icon="ri:handbag-fill"></iconify-icon>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0">
                                        <span class="text-secondary-light">Pending:</span>
                                        <strong class="text-warning-main">{{ number_format($pendingDepositsCount) }}</strong>
                                        <span class="text-secondary-light ms-1">&bull; Month: ৳ {{ number_format($monthlyDeposited, 0) }}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- 4. Spot Cash in Hand -->
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-4 left-line line-bg-warning position-relative overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-8">
                                        <div>
                                            <span class="fw-medium text-secondary-light text-md">Spot Cash in Hand</span>
                                            <h6 class="fw-semibold mb-1">৳ {{ number_format($spotCashInHand, 2) }}</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl bg-warning-focus text-warning-600">
                                            <iconify-icon icon="solar:wallet-money-bold"></iconify-icon>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0">
                                        <span class="text-secondary-light">Pending Spot Sales:</span>
                                        <strong class="text-dark">{{ number_format($pendingSpotSalesCount) }}</strong>
                                    </p>
                                </div>
                            </div>

                            <!-- 5. Total Book Requests -->
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-1 left-line line-bg-primary position-relative overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-8">
                                        <div>
                                            <span class="fw-medium text-secondary-light text-md">Book Requests</span>
                                            <h6 class="fw-semibold mb-1">{{ number_format($totalBookRequests) }}</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl bg-primary-100 text-primary-600">
                                            <iconify-icon icon="ri:file-list-3-fill"></iconify-icon>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0">
                                        <span class="text-secondary-light">Pending:</span>
                                        <strong class="text-warning-main">{{ number_format($pendingBookRequests) }}</strong>
                                        <span class="text-secondary-light ms-1">&bull; Month: {{ number_format($monthlyBookRequests) }}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- 6. Total Expense -->
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-4 left-line line-bg-warning position-relative overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-8">
                                        <div>
                                            <span class="fw-medium text-secondary-light text-md">Total Expenses</span>
                                            <h6 class="fw-semibold mb-1">৳ {{ number_format($totalExpenses, 2) }}</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl bg-warning-focus text-warning-600">
                                            <iconify-icon icon="ri:money-dollar-circle-fill"></iconify-icon>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0">
                                        <span class="text-secondary-light">This Month:</span>
                                        <strong class="text-dark">৳ {{ number_format($monthlyExpenses, 2) }}</strong>
                                    </p>
                                </div>
                            </div>

                            <!-- 7. Fund Disbursed -->
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-3 left-line line-bg-success position-relative overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-8">
                                        <div>
                                            <span class="fw-medium text-secondary-light text-md">Fund Disbursed</span>
                                            <h6 class="fw-semibold mb-1">৳ {{ number_format($totalFundDisbursed, 2) }}</h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl bg-success-200 text-success-600">
                                            <iconify-icon icon="ri:line-chart-fill"></iconify-icon>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0">
                                        <span class="text-secondary-light">Pending Queue:</span>
                                        <strong class="text-warning-main">{{ number_format($pendingFundDistributions) }}</strong>
                                        <span class="text-secondary-light ms-1">&bull; Month: ৳ {{ number_format($monthlyFundDisbursed, 0) }}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- 8. Specimen & Field Team -->
                            <div class="col-xxl-3 col-xl-4 col-sm-6">
                                <div
                                    class="px-20 py-16 shadow-none radius-8 h-100 gradient-deep-2 left-line line-bg-lilac position-relative overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-8">
                                        <div>
                                            <span class="fw-medium text-secondary-light text-md">Specimen Assigned</span>
                                            <h6 class="fw-semibold mb-1">{{ number_format($totalSpecimenQty) }} <small class="text-xs fw-normal">pcs</small></h6>
                                        </div>
                                        <span
                                            class="w-44-px h-44-px radius-8 d-inline-flex justify-content-center align-items-center text-2xl bg-lilac-200 text-lilac-600">
                                            <iconify-icon icon="solar:book-2-bold"></iconify-icon>
                                        </span>
                                    </div>
                                    <p class="text-sm mb-0">
                                        <span class="text-secondary-light">Active MRs:</span>
                                        <strong class="text-dark">{{ number_format($activeMrCount) }}</strong>
                                    </p>
                                </div>
                            </div>



                        </div>
                    </div>
                </div>
            </div>

            {{--  Income vs Expense Chart --}}
            <div class="col-xxl-8">
                <div class="card h-100">
                    <div class="card-body p-24 mb-8">
                        <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                            <h6 class="mb-2 fw-bold text-lg mb-0">Spot Sale Vs Fund &amp; Expense</h6>
                            <select id="incomeExpenseFilter"
                                class="form-select form-select-sm w-auto bg-base border text-secondary-light radius-8">
                                <option value="monthly">Monthly</option>
                                <option value="weekly">Weekly</option>
                                <option value="daily">Daily</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </div>
                        <ul class="d-flex flex-wrap align-items-center justify-content-center my-3 gap-24">
                            <li class="d-flex flex-column gap-1">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="w-8-px h-8-px rounded-pill bg-primary-600"></span>
                                    <span class="text-secondary-light text-sm fw-semibold">Spot Sale</span>
                                </div>
                                <div class="d-flex align-items-center gap-8">
                                    <h6 class="mb-0" id="chartIncomeValue">৳ {{ number_format($chartData['monthly']['totalIncome'] ?? 0, 2) }}</h6>
                                </div>
                            </li>
                            <li class="d-flex flex-column gap-1">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="w-8-px h-8-px rounded-pill bg-warning-600"></span>
                                    <span class="text-secondary-light text-sm fw-semibold">Fund &amp; Expenses</span>
                                </div>
                                <div class="d-flex align-items-center gap-8">
                                    <h6 class="mb-0" id="chartExpenseValue">৳ {{ number_format($chartData['monthly']['totalExpense'] ?? 0, 2) }}</h6>
                                </div>
                            </li>
                        </ul>
                        <div id="incomeExpense" class="apexcharts-tooltip-style-1"></div>
                    </div>
                </div>
            </div>

            {{-- USERS SHOW --}}
            <div class="col-xxl-4 col-md-6">
                <div class="card h-100">
                    <div class="card-header border-bottom">
                        <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                            <h6 class="mb-2 fw-bold text-lg mb-0">Users</h6>
                            <a href="{{ route('usermanage.users.index') }}"
                                class="text-primary-600 hover-text-primary d-flex align-items-center gap-1">
                                View All
                                <iconify-icon icon="solar:alt-arrow-right-linear" class="icon"></iconify-icon>
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-20">
                        <div class="d-flex flex-column gap-20">
                            @forelse($recentUsers as $u)
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-12">
                                        <span class="w-40-px h-40-px rounded-circle bg-primary-50 text-primary-600 fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                            {{ strtoupper(mb_substr($u->name ?? 'U', 0, 1)) }}
                                        </span>
                                        <div>
                                            <h6 class="text-sm mb-0 fw-semibold">{{ $u->name }}</h6>
                                            <span class="text-xs text-secondary-light">
                                                {{ $u->marketingRepresentative?->employee_id ? $u->marketingRepresentative->employee_id . ' • ' : '' }}{{ $u->phone ?? $u->email ?? '—' }}
                                            </span>
                                        </div>
                                    </div>
                                    <span class="badge bg-primary-50 text-primary-600 text-xs px-8 py-4 radius-4 fw-medium">
                                        {{ ucwords($u->role?->name ?? 'User') }}
                                    </span>
                                </div>
                            @empty
                                <div class="text-center text-secondary-light py-4">
                                    <p class="mb-0">No users found</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- Top Representatives --}}
            <div class="col-xxl-4 col-md-6">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                            <h6 class="mb-2 fw-bold text-lg mb-0">Top Representatives</h6>
                            <a href="{{ route('report.sale-amounts.index') }}" class="text-primary-600 hover-text-primary d-flex align-items-center gap-1">
                                View All
                                <iconify-icon icon="solar:alt-arrow-right-linear" class="icon"></iconify-icon>
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-24">
                        <div class="table-responsive scroll-sm">
                            <table class="table bordered-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">SL</th>
                                        <th scope="col">Name</th>
                                        <th scope="col" class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topRepresentatives as $idx => $rep)
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td>
                                                <div class="fw-medium text-dark">{{ $rep->user?->name ?? ('MR #' . $rep->user_id) }}</div>
                                                <small class="text-xs text-secondary-light">{{ $rep->total_orders }} sales</small>
                                            </td>
                                            <td class="text-end fw-semibold text-success-main">৳ {{ number_format((float) $rep->total_amount, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-secondary-light">No representatives found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>


            {{-- Top Recipients --}}
            <div class="col-xxl-4 col-md-6">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                            <h6 class="mb-2 fw-bold text-lg mb-0">Top Recipients</h6>
                            <a href="{{ route('spot-sales.index') }}" class="text-primary-600 hover-text-primary d-flex align-items-center gap-1">
                                View All
                                <iconify-icon icon="solar:alt-arrow-right-linear" class="icon"></iconify-icon>
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-24">
                        <div class="table-responsive scroll-sm">
                            <table class="table bordered-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">SL</th>
                                        <th scope="col">Name</th>
                                        <th scope="col" class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topRecipients as $idx => $rec)
                                        @php
                                            $recName = $rec->customer?->name
                                                ?? $rec->library?->library_name
                                                ?? $rec->teacher?->teacher_name
                                                ?? $rec->student?->student_name
                                                ?? 'Walk-in Recipient';
                                            $recType = $rec->library_id ? 'Library' : ($rec->teacher_id ? 'Teacher' : ($rec->student_id ? 'Student' : ucfirst($rec->customer?->customer_type ?? 'Customer')));
                                        @endphp
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td>
                                                <div class="fw-medium text-dark">{{ $recName }}</div>
                                                <small class="text-xs text-secondary-light">{{ $recType }}</small>
                                            </td>
                                            <td class="text-end fw-semibold text-primary-600">৳ {{ number_format((float) $rec->total_amount, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-secondary-light">No recipients found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- overall report show --}}
            <div class="col-xxl-4 col-md-6">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                            <h6 class="mb-2 fw-bold text-lg">Overall Report</h6>
                            <select id="overallReportFilter"
                                class="form-select form-select-sm w-auto bg-base border text-secondary-light radius-8">
                                <option value="yearly">Yearly</option>
                                <option value="monthly" selected>Monthly</option>
                                <option value="weekly">Weekly</option>
                                <option value="today">Today</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body p-24">
                        <div class="mt-32">
                            <div id="userOverviewDonutChart" class="mx-auto apexcharts-tooltip-z-none"></div>
                        </div>
                        <div class="d-flex flex-wrap gap-20 justify-content-center mt-48">
                            <div class="d-flex align-items-center gap-8">
                                <span class="w-16-px h-16-px radius-2 bg-primary-600"></span>
                                <span class="text-secondary-light">Fund Disbursed</span>
                            </div>
                            <div class="d-flex align-items-center gap-8">
                                <span class="w-16-px h-16-px radius-2 bg-lilac-600"></span>
                                <span class="text-secondary-light">Spot Sales</span>
                            </div>
                            <div class="d-flex align-items-center gap-8">
                                <span class="w-16-px h-16-px radius-2 bg-warning-600"></span>
                                <span class="text-secondary-light">Expenses</span>
                            </div>
                            <div class="d-flex align-items-center gap-8">
                                <span class="w-16-px h-16-px radius-2 bg-success-600"></span>
                                <span class="text-secondary-light">Deposited</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            {{-- Deposits & Spot Sales summary chart --}}
            <div class="col-xxl-4 col-md-6">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                            <h6 class="mb-2 fw-bold text-lg mb-0">Deposits &amp; Spot Sales</h6>
                            <select id="purchaseSaleFilter"
                                class="form-select form-select-sm w-auto bg-base text-secondary-light">
                                <option value="this_month">This Month</option>
                                <option value="this_week" selected>This Week</option>
                                <option value="this_year">This Year</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body p-24">
                        <ul class="d-flex flex-wrap align-items-center justify-content-center my-3 gap-3">
                            <li class="d-flex align-items-center gap-2">
                                <span class="w-12-px h-8-px rounded-pill bg-warning-600"></span>
                                <span class="text-secondary-light text-sm fw-semibold">Deposits: ৳<span
                                        id="purchaseSummaryVal" class="text-primary-light fw-bold">{{ number_format($depositSalesMetrics['this_week']['purchase'] ?? 0, 2) }}</span>
                                </span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                                <span class="w-12-px h-8-px rounded-pill bg-success-600"></span>
                                <span class="text-secondary-light text-sm fw-semibold">Spot Sales: ৳<span id="salesSummaryVal"
                                        class="text-primary-light fw-bold">{{ number_format($depositSalesMetrics['this_week']['sales'] ?? 0, 2) }}</span>
                                </span>
                            </li>
                        </ul>
                        <div id="purchaseSaleChart" class="margin-16-minus y-value-left"></div>
                    </div>
                </div>
            </div>

            {{-- recent transactions show --}}
            <div class="col-xxl-8">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                            <h6 class="mb-2 fw-bold text-lg mb-0">Recent Transactions</h6>
                            <a href="{{ route('sale-deposits.index') }}"
                                class="text-primary-600 hover-text-primary d-flex align-items-center gap-1">
                                View All
                                <iconify-icon icon="solar:alt-arrow-right-linear" class="icon"></iconify-icon>
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-24">
                        <div class="table-responsive scroll-sm">
                            <table class="table bordered-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">SL</th>
                                        <th scope="col">Date</th>
                                        <th scope="col">Type</th>
                                        <th scope="col">Payment Mode / Source</th>
                                        <th scope="col">Paid Amount</th>
                                        <th scope="col">Due Amount</th>
                                        <th scope="col">Total Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentTransactions as $idx => $tx)
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td>{{ $tx['date'] }}</td>
                                            <td>
                                                <span class="badge {{ $tx['badge'] }} px-8 py-4 radius-4 text-xs fw-medium">{{ $tx['type'] }}</span>
                                            </td>
                                            <td>{{ $tx['mode'] }}</td>
                                            <td class="text-success-main fw-medium">৳ {{ number_format($tx['paid'], 2) }}</td>
                                            <td class="{{ $tx['due'] > 0 ? 'text-danger-main' : 'text-secondary-light' }}">৳ {{ number_format($tx['due'], 2) }}</td>
                                            <td class="fw-semibold text-dark">৳ {{ number_format($tx['total'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-secondary-light">No transactions found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection

@section('script')
    <script>
        // Income vs Expense chart (Spot Sale vs Fund & Expense)
        const chartData = @json($chartData);

        // Overall report donut chart
        const overallData = @json($overallData);

        // Deposits & Spot Sales chart
        const purchaseSaleChartFullData = @json($depositSalesChartData);
        const purchaseSalesMetrics = @json($depositSalesMetrics);

        // Income VS Expense Start
        function createChartTwo(chartId, color1, color2, incomeData, expenseData, monthLabels) {
            // Destroy existing chart if it exists
            if (window.incomeExpenseChart) {
                window.incomeExpenseChart.destroy();
            }

            var options = {
                series: [{
                    name: 'Spot Sale',
                    data: incomeData
                }, {
                    name: 'Fund & Expenses',
                    data: expenseData
                }],
                legend: {
                    show: false
                },
                chart: {
                    type: 'area',
                    width: '100%',
                    height: 270,
                    toolbar: {
                        show: false
                    },
                    padding: {
                        left: 0,
                        right: 0,
                        top: 0,
                        bottom: 0
                    }
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    curve: 'smooth',
                    width: 3,
                    colors: [color1, color2],
                    lineCap: 'round'
                },
                grid: {
                    show: true,
                    borderColor: '#D1D5DB',
                    strokeDashArray: 1,
                    position: 'back',
                    xaxis: {
                        lines: {
                            show: false
                        }
                    },
                    yaxis: {
                        lines: {
                            show: true
                        }
                    },
                    row: {
                        colors: undefined,
                        opacity: 0.5
                    },
                    column: {
                        colors: undefined,
                        opacity: 0.5
                    },
                    padding: {
                        top: -20,
                        right: 0,
                        bottom: -10,
                        left: 0
                    },
                },
                colors: [color1, color2],
                fill: {
                    type: 'gradient',
                    colors: [color1, color2],
                    gradient: {
                        shade: 'light',
                        type: 'vertical',
                        shadeIntensity: 0.5,
                        gradientToColors: [undefined, `${color2}00`],
                        inverseColors: false,
                        opacityFrom: [0.4, 0.6],
                        opacityTo: [0.3, 0.3],
                        stops: [0, 100],
                    },
                },
                markers: {
                    colors: [color1, color2],
                    strokeWidth: 3,
                    size: 0,
                    hover: {
                        size: 10
                    }
                },
                xaxis: {
                    categories: monthLabels,
                    tooltip: {
                        enabled: false
                    },
                    labels: {
                        formatter: function(value) {
                            return value;
                        },
                        style: {
                            fontSize: "14px"
                        }
                    }
                },
                yaxis: {
                    labels: {
                        formatter: function(value) {
                            return "৳" + (value >= 1000 ? (value / 1000).toFixed(0) + "k" : value.toFixed(0));
                        },
                        style: {
                            fontSize: "14px"
                        }
                    },
                },
                tooltip: {
                    x: {
                        format: 'MMM'
                    },
                    y: {
                        formatter: function(value) {
                            return "৳" + Number(value || 0).toFixed(2);
                        }
                    }
                }
            };

            window.incomeExpenseChart = new ApexCharts(document.querySelector(`#${chartId}`), options);
            window.incomeExpenseChart.render();
        }

        // Function to format currency
        function formatCurrency(value) {
            return '৳ ' + Number(value || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // Initialize with monthly
        createChartTwo('incomeExpense', '#487FFF', '#FF9F29',
            chartData.monthly.income, chartData.monthly.expense, chartData.monthly.labels);
        document.getElementById('chartIncomeValue').textContent = formatCurrency(chartData.monthly.totalIncome);
        document.getElementById('chartExpenseValue').textContent = formatCurrency(chartData.monthly.totalExpense);

        // Dropdown change event
        document.getElementById('incomeExpenseFilter').addEventListener('change', function(e) {
            var period = e.target.value;
            var data = chartData[period] || chartData.monthly;
            createChartTwo('incomeExpense', '#487FFF', '#FF9F29',
                data.income, data.expense, data.labels);

            // Update heading values
            document.getElementById('chartIncomeValue').textContent = formatCurrency(data.totalIncome);
            document.getElementById('chartExpenseValue').textContent = formatCurrency(data.totalExpense);
        });
        // Income VS Expense End

        // Users Overview Donut chart Start
        var donutOptions = {
            series: overallData.monthly,
            colors: ['#487FFF', '#9935FE', '#FF9F29', '#45B369'],
            labels: ['Fund Disbursed', 'Spot Sales', 'Expenses', 'Deposited'],
            legend: {
                show: false
            },
            chart: {
                type: 'donut',
                height: 270,
                sparkline: {
                    enabled: true // Remove whitespace
                },
                margin: {
                    top: 0,
                    right: 0,
                    bottom: 0,
                    left: 0
                },
                padding: {
                    top: 0,
                    right: 0,
                    bottom: 0,
                    left: 0
                }
            },
            stroke: {
                width: 0,
            },
            dataLabels: {
                enabled: true,
                formatter: function(val, opts) {
                    return Number(opts.w.globals.series[opts.seriesIndex] || 0).toLocaleString('en-US', {
                        minimumFractionDigits: 0
                    });
                }
            },
            tooltip: {
                y: {
                    formatter: function(val) {
                        return "৳" + Number(val || 0).toLocaleString('en-US', {
                            minimumFractionDigits: 2
                        });
                    }
                }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: {
                        width: 200
                    },
                    legend: {
                        position: 'bottom'
                    }
                }
            }],
        };

        var donutChart = new ApexCharts(document.querySelector("#userOverviewDonutChart"), donutOptions);
        donutChart.render();

        document.getElementById('overallReportFilter').addEventListener('change', function(e) {
            var period = e.target.value;
            donutChart.updateSeries(overallData[period] || overallData.monthly);
        });
        // Users Overview Donut chart End

        // Deposits & Spot Sales chart Start
        var purchaseSaleOptions = {
            series: [{
                name: 'Deposits',
                data: purchaseSaleChartFullData.this_week.purchase
            }, {
                name: 'Spot Sales',
                data: purchaseSaleChartFullData.this_week.sales
            }],
            colors: ['#FF9F29', '#45B369'],
            legend: {
                show: false
            },
            chart: {
                type: 'bar',
                height: 260,
                toolbar: {
                    show: false
                },
            },
            grid: {
                show: true,
                borderColor: '#D1D5DB',
                strokeDashArray: 4,
                position: 'back',
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: 8,
                },
            },
            dataLabels: {
                enabled: false
            },
            states: {
                hover: {
                    filter: {
                        type: 'none'
                    }
                }
            },
            stroke: {
                show: true,
                width: 0,
                colors: ['transparent']
            },
            xaxis: {
                categories: purchaseSaleChartFullData.this_week.labels,
            },
            fill: {
                opacity: 1,
                width: 18,
            },
            tooltip: {
                y: {
                    formatter: function(val) {
                        return "৳" + Number(val || 0).toLocaleString('en-US', {
                            minimumFractionDigits: 2
                        });
                    }
                }
            }
        };

        var purchaseSaleChart = new ApexCharts(document.querySelector("#purchaseSaleChart"), purchaseSaleOptions);
        purchaseSaleChart.render();

        document.getElementById('purchaseSaleFilter').addEventListener('change', function(e) {
            var period = e.target.value;
            var metrics = purchaseSalesMetrics[period] || purchaseSalesMetrics.this_week;
            var chartPeriodData = purchaseSaleChartFullData[period] || purchaseSaleChartFullData.this_week;

            // Update summary text values
            document.getElementById('purchaseSummaryVal').textContent = Number(metrics.purchase || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2
            });
            document.getElementById('salesSummaryVal').textContent = Number(metrics.sales || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2
            });

            // Update chart series and categories
            purchaseSaleChart.updateOptions({
                series: [{
                    name: 'Deposits',
                    data: chartPeriodData.purchase
                }, {
                    name: 'Spot Sales',
                    data: chartPeriodData.sales
                }],
                xaxis: {
                    categories: chartPeriodData.labels
                }
            });
        });
        // Deposits & Spot Sales chart End
    </script>


    <style>
        @import url('https://fonts.googleapis.com/css?family=Poppins');

        * {
            font-family: 'Poppins', sans-serif;
        }

        #chart {

            margin: 35px auto;
            opacity: 0.9;
        }

        #timeline-chart .apexcharts-toolbar {
            opacity: 1;
            border: 0;
        }
    </style>
@endsection
