<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\BookRequestController;
use App\Http\Controllers\api\BookReturnController;
use App\Http\Controllers\api\CategoryController;
use App\Http\Controllers\api\SubcategoryController;
use App\Http\Controllers\api\CouponController;
use App\Http\Controllers\api\DailyVisitController;
use App\Http\Controllers\api\DashboardController;
use App\Http\Controllers\api\ExpenseCategoryController;
use App\Http\Controllers\api\ExpenseController;
use App\Http\Controllers\api\FundDistributionController;
use App\Http\Controllers\api\FundRequestController;
use App\Http\Controllers\api\InventoryController;
use App\Http\Controllers\api\OfferController;
use App\Http\Controllers\api\WebsiteSettingController;
use App\Http\Controllers\api\OrderController;
use App\Http\Controllers\api\ProductController;
use App\Http\Controllers\api\AssignSpecimenController;
use App\Http\Controllers\api\AssignSpecimenReportController;
use App\Http\Controllers\api\ExpenseReportController;
use App\Http\Controllers\api\LeaderboardReportController;
use App\Http\Controllers\api\MrPerformanceLeaderboardController;
use App\Http\Controllers\api\SaleAmountReportController;
use App\Http\Controllers\api\CourierMarketingController;
use App\Http\Controllers\api\CourseClassController;
use App\Http\Controllers\api\DepartmentController;
use App\Http\Controllers\api\DivisionController;
use App\Http\Controllers\api\ProfileController;
use App\Http\Controllers\api\SaleAmountDepositController;
use App\Http\Controllers\api\TeacherController;
use App\Http\Controllers\api\LibraryController;
use App\Http\Controllers\api\InstitutionController;
use App\Http\Controllers\api\MrAuthController;
use App\Http\Controllers\api\MrLocationController;
use App\Http\Controllers\api\MrRatingController;
use App\Http\Controllers\api\NotificationController;
use App\Http\Controllers\api\SpotSaleController;
use App\Http\Controllers\api\StudentGiftController;
use App\Http\Controllers\api\SubjectController;
use App\Http\Controllers\api\TerritoryLookupController;
use App\Http\Controllers\api\UpazilaController;
use Illuminate\Http\Request;


Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
// Route::put('users', [AuthController::class, 'updateProfile'])->middleware('auth:sanctum');

// Profile
Route::get('/profile', [ProfileController::class, 'show'])->middleware('auth:sanctum');
Route::put('/profile', [ProfileController::class, 'update'])->middleware('auth:sanctum');

// Categories & Subcategories
Route::get('categories', [CategoryController::class, 'index']);
Route::get('subcategories', [SubcategoryController::class, 'index'])->name('subcategories.index');
Route::get('subcategories/category/{category}', [SubcategoryController::class, 'byCategory'])->name('subcategories.category');
Route::get('subcategories/{subcategory}', [SubcategoryController::class, 'show'])->name('subcategories.show');


Route::get('/swagger-test', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Swagger is working perfectly!'
    ]);
});


//products
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/search', [ProductController::class, 'search'])->name('products.search');
Route::get('/products/category/{category}', [ProductController::class, 'byCategory'])->name('products.category');
Route::get('/products/subcategory/{subcategory}', [ProductController::class, 'bySubcategory'])->name('products.subcategory');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');


// Marketing-Representative
Route::prefix('mr')->name('api.mr.')->group(function () {

    // MR Login
    Route::post('/login', [MrAuthController::class, 'login'])->name('login');
    // MR Authenticated APIs
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [MrAuthController::class, 'me'])->name('me');
        Route::get('/profile', [MrAuthController::class, 'profile'])->name('profile');
        Route::put('/credentials', [MrAuthController::class, 'updateCredentials'])->name('credentials.update');

        Route::post('/logout', [MrAuthController::class, 'logout'])->name('logout');

        //Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/{id}', [NotificationController::class, 'show'])->whereNumber('id')->name('notifications.show');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->whereNumber('id')->name('notifications.read');

        // Daily Visit for MR
        Route::get('/daily-visits', [DailyVisitController::class, 'index'])->name('daily-visits.index');
        Route::post('/daily-visits', [DailyVisitController::class, 'store'])->name('daily-visits.store');
        Route::get('/daily-visits/{id}', [DailyVisitController::class, 'show'])->name('daily-visits.show');

        // Expense Category
        Route::get('/expense-categories', [ExpenseCategoryController::class, 'index'])->name('expense-categories.index');
        Route::post('/expense-categories', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
        Route::put('/expense-categories/{id}', [ExpenseCategoryController::class, 'update'])->name('expense-categories.update');
        Route::delete('/expense-categories/{id}', [ExpenseCategoryController::class, 'destroy'])->name('expense-categories.destroy');

        //Expense
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('/expenses/{id}', [ExpenseController::class, 'show'])->name('expenses.show');
        Route::put('/expenses/{id}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('/expenses/{id}/post', [ExpenseController::class, 'postExpense'])->name('expenses.post');

        //MR Inventory (Available books summary + stock list descending + <=5 low-stock red alert)
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

        //Book_request
        Route::get('/book-requests', [BookRequestController::class, 'index'])->name('book-requests.index');
        Route::post('/book-requests', [BookRequestController::class, 'store'])->name('book-requests.store');
        Route::get('/book-requests/{id}', [BookRequestController::class, 'show'])->name('book-requests.show');
        Route::put('/book-requests/{id}', [BookRequestController::class, 'update'])->name('book-requests.update');
        Route::delete('/book-requests/{id}', [BookRequestController::class, 'destroy'])->name('book-requests.destroy');
        Route::post('/book-requests/{id}/confirm-receipt', [BookRequestController::class, 'confirmReceipt'])->name('book-requests.confirm-receipt');

        //Book_return
        Route::get('/book-returns', [BookReturnController::class, 'index'])->name('book-returns.index');
        Route::post('/book-returns', [BookReturnController::class, 'store'])->name('book-returns.store');
        Route::get('/book-returns/{id}', [BookReturnController::class, 'show'])->name('book-returns.show');
        Route::put('/book-returns/{id}', [BookReturnController::class, 'update'])->name('book-returns.update');
        Route::delete('/book-returns/{id}', [BookReturnController::class, 'destroy'])->name('book-returns.destroy');


        //Assign specimen (product delivery against teacher / library)
        Route::get('/assign-specimens', [AssignSpecimenController::class, 'index'])->name('assign-specimens.index');
        Route::post('/assign-specimens', [AssignSpecimenController::class, 'store'])->name('assign-specimens.store');
        Route::get('/assign-specimens/{id}', [AssignSpecimenController::class, 'show'])->name('assign-specimens.show');
        Route::put('/assign-specimens/{id}', [AssignSpecimenController::class, 'update'])->name('assign-specimens.update');
        Route::delete('/assign-specimens/{id}', [AssignSpecimenController::class, 'destroy'])->name('assign-specimens.destroy');
        Route::get('/reports/specimen-visits', [AssignSpecimenReportController::class, 'report'])->name('reports.specimen-visits');
        Route::get('/reports/sale-amounts', [SaleAmountReportController::class, 'report'])->name('reports.sale-amounts');
        Route::get('/reports/expenses', [ExpenseReportController::class, 'report'])->name('reports.expenses');
        Route::get('/reports/leaderboard', [LeaderboardReportController::class, 'index'])->name('reports.leaderboard');
        Route::get('/reports/mr-performance-leaderboard', [MrPerformanceLeaderboardController::class, 'index'])->name('reports.mr-performance-leaderboard');

        //Courier Marketing
        Route::get('/courier-marketings', [CourierMarketingController::class, 'index'])->name('courier-marketings.index');
        Route::get('/courier-marketings/statuses', [CourierMarketingController::class, 'statuses'])->name('courier-marketings.statuses');
        Route::post('/courier-marketings', [CourierMarketingController::class, 'store'])->name('courier-marketings.store');
        Route::get('/courier-marketings/{id}', [CourierMarketingController::class, 'show'])->whereNumber('id')->name('courier-marketings.show');
        Route::put('/courier-marketings/{id}', [CourierMarketingController::class, 'update'])->whereNumber('id')->name('courier-marketings.update');
        Route::post('/courier-marketings/{id}/status', [CourierMarketingController::class, 'updateStatus'])->whereNumber('id')->name('courier-marketings.status');
        Route::delete('/courier-marketings/{id}', [CourierMarketingController::class, 'destroy'])->whereNumber('id')->name('courier-marketings.destroy');

        //Dropdowns for delivery entry
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');

        Route::get('/libraries', [LibraryController::class, 'index'])->name('libraries.index');
        Route::post('/libraries', [LibraryController::class, 'store'])->name('libraries.store');

        Route::get('/institutions', [InstitutionController::class, 'index'])->name('institutions.index');
        Route::post('/institutions', [InstitutionController::class, 'store'])->name('institutions.store');
        Route::get('/delivery-products', [ProductController::class, 'dropdown'])->name('delivery-products.index');


        //Fund_request
        Route::get('/fund-requests', [FundRequestController::class, 'index'])->name('fund-requests.index');
        Route::post('/fund-requests', [FundRequestController::class, 'store'])->name('fund-requests.store');
        Route::get('/fund-requests/{id}', [FundRequestController::class, 'show'])->name('fund-requests.show');
        Route::put('/fund-requests/{id}', [FundRequestController::class, 'update'])->name('fund-requests.update');
        Route::delete('/fund-requests/{id}', [FundRequestController::class, 'destroy'])->name('fund-requests.destroy');
        Route::post('/fund-requests/{id}/confirm-receipt', [FundRequestController::class, 'confirmReceipt'])->name('fund-requests.confirm-receipt');

        //Fund_distribution
        Route::get('/fund-collection-types', [FundDistributionController::class, 'collectionTypes'])->name('fund-collection-types');
        Route::get('/fund-distributions', [FundDistributionController::class, 'index'])->name('fund-distributions.index');
        Route::get('/fund-distributions/{id}', [FundDistributionController::class, 'show'])->name('fund-distributions.show');
        Route::post('/fund-distributions/{id}/confirm-receipt', [FundDistributionController::class, 'confirmReceipt'])->name('fund-distributions.confirm-receipt');

        //spot sale
        Route::get('/spot-sales', [SpotSaleController::class, 'index'])->name('spot-sales.index');
        Route::get('/spot-sales/{id}', [SpotSaleController::class, 'show'])->name('spot-sales.show');
        Route::post('/spot-sales', [SpotSaleController::class, 'create'])->name('spot-sales.create');
        Route::put('/spot-sales/{id}', [SpotSaleController::class, 'update'])->name('spot-sales.update');
        Route::delete('/spot-sales/{id}', [SpotSaleController::class, 'destroy'])->name('spot-sales.destroy');

        // Student Gifts (Weak Students - From Specimen Stock)
        Route::get('/student-gifts', [StudentGiftController::class, 'index'])->name('student-gifts.index');
        Route::get('/student-gifts/{id}', [StudentGiftController::class, 'show'])->whereNumber('id')->name('student-gifts.show');
        Route::post('/student-gifts', [StudentGiftController::class, 'store'])->name('student-gifts.store');

        // Sale Amount Deposits (Spot sale cash deposit to admin)
        Route::get('/sale-deposits', [SaleAmountDepositController::class, 'index'])->name('sale-deposits.index');
        Route::post('/sale-deposits', [SaleAmountDepositController::class, 'store'])->name('sale-deposits.store');

        //mr_location
        Route::get('/locations', [MrLocationController::class, 'index'])->name('mr.locations.index');
        Route::post('/locations', [MrLocationController::class, 'store'])->name('mr.locations.store');
        Route::get('/locations/{id}', [MrLocationController::class, 'show'])->name('mr.locations.show');

        //student courseClass
        Route::get('/course-classes', [CourseClassController::class, 'index'])->name('course-classes.index');
        Route::get('/course-classes/{id}', [CourseClassController::class, 'show'])->name('course-classes.show');

        //Department
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::get('/departments/{id}', [DepartmentController::class, 'show'])->name('departments.show');

        // Subject
        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::get('/subjects/{id}', [SubjectController::class, 'show'])->name('subjects.show');

        // Upazila
        Route::get('/upazilas', [UpazilaController::class, 'index'])->name('upazilas.index');
        Route::get('/upazilas/{id}', [UpazilaController::class, 'show'])->name('upazilas.show');

        //Division
        Route::get('/divisions', [DivisionController::class, 'index'])->name('divisions.index');
        Route::get('/divisions/{id}', [DivisionController::class, 'show'])->name('divisions.show');

        // Territory-scoped lookup APIs (MR assigned upazilas -> institutions -> teachers / libraries)
        Route::prefix('territory')->name('territory.')->group(function () {
            Route::get('/upazilas', [TerritoryLookupController::class, 'upazilas'])->name('upazilas');
            Route::get('/institutions', [TerritoryLookupController::class, 'institutions'])->name('institutions');
            Route::get('/teachers', [TerritoryLookupController::class, 'teachers'])->name('teachers');
            Route::get('/libraries', [TerritoryLookupController::class, 'libraries'])->name('libraries');
        });

        // MR Star Ratings (1-5 stars for Library, Institution, Teacher inside assigned territory)
        Route::get('/ratings', [MrRatingController::class, 'index'])->name('ratings.index');
        Route::post('/ratings', [MrRatingController::class, 'store'])->name('ratings.store');
    });
});
