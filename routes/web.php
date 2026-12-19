<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CalculasViewController;
use App\Http\Controllers\CalculasReportController;
use App\Http\Controllers\DebitCreditController;
use App\Http\Controllers\CalculasController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\DpsController;
use App\Http\Controllers\OfferLetterController;
use App\Http\Controllers\AccountFormController;
use App\Http\Controllers\ServerConfiguration;
use App\Http\Controllers\EmployeePayrollController;
use App\Http\Controllers\HrAttendanceController;
use App\Http\Controllers\HrPayrollController;
use App\Http\Controllers\HrPrintController;
use App\Http\Controllers\HrStaffController;
use App\Http\Controllers\StaffEmployeePanelController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ServiceDeskController;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/',[
    CalculasViewController::class,
    'index'
])->name('calculasLogin'); 

Route::get('/logout',[
    CalculasViewController::class,
    'logoutCalculas'
])->name('logoutCalculas');

Route::post('/register/calculas',[
    CalculasViewController::class,
    'registerCalculas'
])->name('registerCalculas');

Route::post('/login/confirm',[
    CalculasViewController::class,
    'loginCalculas'
])->name('loginCalculas');

Route::get('/staff/login', [
    StaffEmployeePanelController::class,
    'loginView'
])->name('staffLogin');

Route::post('/staff/login', [
    StaffEmployeePanelController::class,
    'login'
])->name('staffLoginSubmit');

Route::middleware(['staffEmployee'])->group(function () {
    Route::get('/staff/panel', [
        StaffEmployeePanelController::class,
        'dashboard'
    ])->name('staffDashboard');

    Route::post('/staff/profile/save', [
        StaffEmployeePanelController::class,
        'updateProfile'
    ])->name('staffProfileSave');

    Route::post('/staff/attendance/check-in', [StaffEmployeePanelController::class, 'checkIn'])->name('staffCheckIn');
    Route::post('/staff/attendance/check-out', [StaffEmployeePanelController::class, 'checkOut'])->name('staffCheckOut');
    Route::post('/staff/attendance/leave', [StaffEmployeePanelController::class, 'leaveToday'])->name('staffLeaveToday');

    Route::get('/staff/logout', [
        StaffEmployeePanelController::class,
        'logout'
    ])->name('staffLogout');
});


Route::middleware(['employeeAuth'])->group(function(){
    // সেবা আবেদন ও রেমিট্যান্স — ফর্ম ভরা ও প্রিন্ট সব রোল
    Route::get('/service-desk', [ServiceDeskController::class, 'hub'])->name('serviceDesk');
    Route::get('/service-desk/accounts', [ServiceDeskController::class, 'accountSearch'])->name('serviceDeskAccounts');
    Route::get('/service-desk/register', [ServiceDeskController::class, 'register'])->name('serviceDeskRegister');
    Route::get('/service-desk/words', [ServiceDeskController::class, 'words'])->name('serviceDeskWords');
    Route::get('/service-desk/service/new', [ServiceDeskController::class, 'serviceForm'])->name('serviceRequestForm');
    Route::post('/service-desk/service', [ServiceDeskController::class, 'serviceStore'])->name('serviceRequestStore');
    Route::get('/service-desk/service/{id}/print', [ServiceDeskController::class, 'servicePrint'])->whereNumber('id')->name('serviceRequestPrint');
    Route::get('/service-desk/remittance/new', [ServiceDeskController::class, 'remitForm'])->name('remittanceForm');
    Route::post('/service-desk/remittance', [ServiceDeskController::class, 'remitStore'])->name('remittanceStore');
    Route::get('/service-desk/remittance/{id}/print', [ServiceDeskController::class, 'remitPrint'])->whereNumber('id')->name('remittancePrint');

    // আইকন-ভিত্তিক হোম ড্যাশবোর্ড ও মডিউল পেজ
    Route::get('/home',[
        DashboardController::class,
        'index'
    ])->name('home');

    Route::get('/module/{slug}',[
        DashboardController::class,
        'module'
    ])->name('module');

    // দৈনিক ওপেনিং হিসাব (আগে /home-এ ছিল)
    Route::get('/cash',[
        CalculasController::class,
        'index'
    ])->name('cashBook');

    Route::post('/home/saveCalculas',[
        CalculasController::class,
        'saveCalculas'
    ])->name('saveCalculas');

    Route::get('/home/{id}',[
        CalculasController::class,
        'editCalculas'
    ])->name('editCalculas');

    Route::post('/home/updateCalculas',[
        CalculasController::class,
        'updateCalculas'
    ])->name('updateCalculas');

    Route::get('/generateReport',[
        CalculasReportController::class,
        'generateReport'
    ])->name('generateReport');

    Route::get('/project/brochure', function () {
        return view('adminPanel.brochure');
    })->name('projectBrochure');

    Route::post('/generateReport/getData',[
        CalculasReportController::class,
        'getData'
    ])->name('getData');

    // দিন ক্লোজ ও রিওপেন
    Route::post('/day-close',[
        CalculasReportController::class,
        'closeDay'
    ])->name('dayClose');

    Route::post('/day-close/reopen',[
        CalculasReportController::class,
        'reopenDay'
    ])->name('dayReopen');

    Route::get('/debit-credit',[
        CalculasController::class,
        'debitCredit'
    ])->name('debitCredit');

    Route::post('/saveDebitCredit',[
        DebitCreditController::class,
        'saveDebitCredit'
    ])->name('saveDebitCredit');

    Route::get('/editDCdata/{id}',[
        DebitCreditController::class,
        'editDCdata'
    ])->name('editDCdata');

    Route::post('/delDCdata/{id}',[
        DebitCreditController::class,
        'delDCdata'
    ])->name('delDCdata');


    Route::get('/account-create',[
        FrontController::class,
        'accountCreation'
    ])->name('accountCreation');

    Route::post('/save-account',[
        FrontController::class,
        'saveAccount'
    ])->name('saveAccount');

    Route::get('/account/list',[
        FrontController::class,
        'acList'
    ])->name('acList');

    Route::get('/account/view/{id}',[
        FrontController::class,
        'acView'
    ])->name('acView');

    Route::get('/account/edit/{id}',[
        FrontController::class,
        'acEdit'
    ])->name('acEdit');

    Route::post('/update-account',[
        FrontController::class,
        'acUpdate'
    ])->name('acUpdate');

    Route::post('/account/{id}/legacy', [FrontController::class, 'acLegacy'])->whereNumber('id')->name('acLegacy');

    Route::post('/account/del/{id}',[
        FrontController::class,
        'acDelete'
    ])->name('acDelete');

    // অ্যাকাউন্টের ফর্ম ও ফর্ম রেজিস্টার
    Route::get('/account/{id}/forms', [AccountFormController::class, 'hub'])->whereNumber('id')->name('accountForms');
    Route::get('/account/{id}/forms/{type}', [AccountFormController::class, 'fill'])->whereNumber('id')->whereIn('type', ['atm_new', 'atm_replace', 'cheque', 'dormant'])->name('accountFormFill');
    Route::post('/account/{id}/forms/{type}', [AccountFormController::class, 'store'])->whereNumber('id')->whereIn('type', ['atm_new', 'atm_replace', 'cheque', 'dormant'])->name('accountFormStore');
    Route::get('/forms/register', [AccountFormController::class, 'register'])->name('accountFormRegister');
    Route::get('/forms/{form}/print', [AccountFormController::class, 'print'])->whereNumber('form')->name('accountFormPrint');
    Route::post('/forms/{form}/status', [AccountFormController::class, 'status'])->whereNumber('form')->name('accountFormStatus');

    // ডিপিএস
    Route::get('/offer-letter', [OfferLetterController::class, 'show'])->name('offerLetter');
    Route::get('/dps', [DpsController::class, 'index'])->name('dpsList');
    Route::get('/dps/create', [DpsController::class, 'create'])->name('dpsCreate');
    Route::post('/dps/save', [DpsController::class, 'store'])->name('dpsStore');
    Route::post('/dps/update', [DpsController::class, 'update'])->name('dpsUpdate');
    Route::get('/dps/maturity', [DpsController::class, 'maturity'])->name('dpsMaturity');
    Route::get('/dps/{id}', [DpsController::class, 'show'])->whereNumber('id')->name('dpsShow');
    Route::get('/dps/{id}/edit', [DpsController::class, 'edit'])->whereNumber('id')->name('dpsEdit');
    Route::post('/dps/{id}/close', [DpsController::class, 'close'])->whereNumber('id')->name('dpsClose');
    Route::post('/dps/{id}/reopen', [DpsController::class, 'reopen'])->whereNumber('id')->name('dpsReopen');
    Route::post('/dps/{id}/delete', [DpsController::class, 'destroy'])->whereNumber('id')->name('dpsDelete');

    Route::get('/server/user/profile/',[
        ProfileController::class,
        'show'
    ])->name('userProfile');

    Route::get('/server/user/password/change/',[
        ProfileController::class,
        'passwordForm'
    ])->name('changeUserPass');

    Route::post('/server/user/profile/save/',[
        ProfileController::class,
        'save'
    ])->name('updateEmployeeProfile');

    Route::post('/server/user/password/save/',[
        ProfileController::class,
        'savePassword'
    ])->name('updatePassword');
});

Route::middleware(['employeeAdmin'])->group(function(){
    // অফার লেটারের রেট সেটিংস
    Route::get('/offer-letter/rates', [OfferLetterController::class, 'edit'])->name('offerLetterRates');
    Route::post('/offer-letter/rates', [OfferLetterController::class, 'update'])->name('offerLetterRatesSave');
    // সেবা আবেদন ও রেমিট্যান্স — রেজিস্টার ও অবস্থা বদল
    Route::get('/service-desk/register/csv', [ServiceDeskController::class, 'csv'])->name('serviceDeskCsv');
    Route::post('/service-desk/service/{id}/status', [ServiceDeskController::class, 'serviceStatus'])->whereNumber('id')->name('serviceRequestStatus');
    Route::post('/service-desk/remittance/{id}/status', [ServiceDeskController::class, 'remitStatus'])->whereNumber('id')->name('remittanceStatus');

    // অ্যাডমিন ইউজার
    Route::get('/employee/list', [AdminUserController::class, 'index'])->name('bankEmployee');
    Route::get('/employee/create', [AdminUserController::class, 'create'])->name('employeeCreateForm');
    Route::post('/register/employee', [AdminUserController::class, 'save'])->name('employeeRegister');
    Route::get('/employee/edit/{id}', [AdminUserController::class, 'edit'])->whereNumber('id')->name('editEmployee');
    Route::post('/employee/toggle/{id}', [AdminUserController::class, 'toggle'])->whereNumber('id')->name('employeeToggle');
    Route::post('/employee/reset-password/{id}', [AdminUserController::class, 'resetPassword'])->whereNumber('id')->name('employeeResetPass');

    // server configuration routes
    Route::get('/server/configuration/',[
        ServerConfiguration::class,
        'serverConfig'
    ])->name('serverConfig');

    Route::post('/server/bankLogo/del/{id}',[
        ServerConfiguration::class,
        'delBankLogo'
    ])->name('delBankLogo');

    Route::post('/server/secondLogo/del/{id}',[
        ServerConfiguration::class,
        'delSecondLogo'
    ])->name('delSecondLogo');

    Route::post('/server/thirdLogo/del/{id}',[
        ServerConfiguration::class,
        'delThirdLogo'
    ])->name('delThirdLogo');

    Route::post('/server/configuration/save',[
        ServerConfiguration::class,
        'saveServerConfig'
    ])->name('saveServerConfig');

    Route::post('/server/configuration/bankLogo/update',[
        ServerConfiguration::class,
        'saveBankLogo'
    ])->name('saveBankLogo');

    Route::post('/server/configuration/secondLogo/update',[
        ServerConfiguration::class,
        'saveSecondLogo'
    ])->name('saveSecondLogo');

    Route::post('/server/configuration/thirdLogo/update',[
        ServerConfiguration::class,
        'saveThirdLogo'
    ])->name('saveThirdLogo');

    Route::get('/server/employee', [AdminUserController::class, 'index'])->name('employeeList');
    Route::post('/server/employee/create', [AdminUserController::class, 'save'])->name('createEmployee');

    // দৈনিক খরচ (আলাদা খাতা)
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenseList');
    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenseCreate');
    Route::get('/expenses/edit/{id}', [ExpenseController::class, 'edit'])->whereNumber('id')->name('expenseEdit');
    Route::post('/expenses/save', [ExpenseController::class, 'save'])->name('expenseSave');
    Route::post('/expenses/delete/{id}', [ExpenseController::class, 'destroy'])->whereNumber('id')->name('expenseDelete');
    Route::get('/expenses/categories', [ExpenseController::class, 'categories'])->name('expenseCategories');
    Route::post('/expenses/categories/save', [ExpenseController::class, 'saveCategory'])->name('expenseCategorySave');
    Route::post('/expenses/categories/toggle/{id}', [ExpenseController::class, 'toggleCategory'])->whereNumber('id')->name('expenseCategoryToggle');
    Route::get('/expenses/report', [ExpenseController::class, 'report'])->name('expenseReport');
    Route::get('/expenses/csv', [ExpenseController::class, 'csv'])->name('expenseCsv');

    // কর্মী, হাজিরা ও বেতন
    Route::get('/hr/employees', [HrStaffController::class, 'index'])->name('hrEmployeeIndex');
    Route::get('/hr/employees/create', [HrStaffController::class, 'create'])->name('hrEmployeeCreate');
    Route::get('/hr/employees/edit/{id}', [HrStaffController::class, 'edit'])->name('hrEmployeeEdit');
    Route::post('/hr/employees/save', [HrStaffController::class, 'save'])->name('hrEmployeeSave');
    Route::post('/hr/employees/delete/{id}', [EmployeePayrollController::class, 'deleteEmployee'])->name('hrEmployeeDelete');
    Route::post('/hr/employees/device-reset/{id}', [EmployeePayrollController::class, 'resetEmployeeDeviceBinding'])->name('hrEmployeeDeviceReset');
    Route::get('/hr/employees/id-card/{id}', [HrPrintController::class, 'idCard'])->name('hrEmployeeIdCardPreview');

    Route::get('/hr/attendance', [HrAttendanceController::class, 'day'])->name('hrAttendanceDay');
    Route::post('/hr/attendance/day', [HrAttendanceController::class, 'saveDay'])->name('hrAttendanceDaySave');
    Route::get('/hr/attendance/month', [HrAttendanceController::class, 'month'])->name('hrAttendanceMonth');

    Route::get('/hr/payroll', [HrPayrollController::class, 'index'])->name('hrPayroll');
    Route::get('/hr/payroll/print', [HrPayrollController::class, 'print'])->name('hrPayrollPrint');
    Route::post('/hr/payroll/generate', [HrPayrollController::class, 'generate'])->name('hrPayrollGenerate');
    Route::post('/hr/payroll/save', [HrPayrollController::class, 'save'])->name('hrPayrollSave');
    Route::post('/hr/payroll/reopen/{id}', [HrPayrollController::class, 'reopen'])->name('hrPayrollReopen');
    Route::post('/hr/payroll/delete/{id}', [EmployeePayrollController::class, 'deletePayroll'])->name('hrPayrollDelete');

    Route::get('/hr/payroll/slip/{id}', [HrPrintController::class, 'slip'])->name('hrPayrollSlip');
});

// অডিট লগ — শুধু সুপার অ্যাডমিন
Route::middleware(['superAdmin'])->group(function () {
    Route::get('/audit-log', [
        AuditLogController::class,
        'index'
    ])->name('auditLog');
    Route::get('/audit-log/csv', [AuditLogController::class, 'csv'])->name('auditLogCsv');
});
