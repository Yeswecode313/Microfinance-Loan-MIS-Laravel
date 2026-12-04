<?php

declare(strict_types=1);

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchTargetController;
use App\Http\Controllers\CentreController;
use App\Http\Controllers\CollectionSheetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\HeadOfficeController;
use App\Http\Controllers\KycDocumentController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanProductController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\RepaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsAccountController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Authentication (manual session auth; no public registration).
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.store');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('branches', BranchController::class);
    Route::resource('centres', CentreController::class);
    Route::resource('groups', GroupController::class);

    // Members: search and profile must be registered before the
    // resource routes so "search" is not captured as a member id.
    Route::get('members/search', [MemberController::class, 'search'])->name('members.search');
    Route::get('members/{member}/profile', [MemberController::class, 'profile'])->name('members.profile');
    Route::resource('members', MemberController::class);
    Route::post('members/{member}/kyc-documents', [KycDocumentController::class, 'store'])->name('members.kyc-documents.store');
    Route::delete('members/{member}/kyc-documents/{kycDocument}', [KycDocumentController::class, 'destroy'])->name('members.kyc-documents.destroy');

    Route::resource('loan-products', LoanProductController::class);

    // Loans are financial records: they are never deleted. A bad loan
    // is written off (loans.write-off); the destroy route is excluded.
    Route::resource('loans', LoanController::class)->except(['destroy']);
    Route::post('loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');
    Route::post('loans/{loan}/disburse', [LoanController::class, 'disburse'])->name('loans.disburse');
    Route::post('loans/{loan}/write-off', [LoanController::class, 'writeOff'])->name('loans.write-off');

    Route::resource('collection-sheets', CollectionSheetController::class)
        ->only(['index', 'show', 'create', 'store'])
        ->parameters(['collection-sheets' => 'sheet']);
    Route::post('collection-sheets/{sheet}/finalize', [CollectionSheetController::class, 'finalize'])->name('collection-sheets.finalize');
    Route::post('collection-sheets/{sheet}/post', [CollectionSheetController::class, 'post'])->name('collection-sheets.post');
    Route::post('collection-sheets/{sheet}/repayments', [RepaymentController::class, 'store'])->name('collection-sheets.repayments.store');
    Route::post('repayments/{repayment}/reverse', [RepaymentController::class, 'reverse'])->name('repayments.reverse');

    Route::resource('savings-accounts', SavingsAccountController::class)
        ->only(['index', 'show', 'create', 'store'])
        ->parameters(['savings-accounts' => 'account']);
    Route::post('savings-accounts/{account}/deposit', [SavingsAccountController::class, 'deposit'])->name('savings-accounts.deposit');
    Route::post('savings-accounts/{account}/withdraw', [SavingsAccountController::class, 'withdraw'])->name('savings-accounts.withdraw');

    // Head office and branch targets (admin + branch manager).
    // Head-office views consolidate every branch, so they are
    // restricted to head-office roles at the route level; the
    // controller additionally authorises each action (see
    // HeadOfficePolicy) so a direct URL cannot bypass the gate.
    Route::middleware('role:admin,branch_manager')->group(function (): void {
        Route::get('head-office', [HeadOfficeController::class, 'dashboard'])->name('head-office.dashboard');
        Route::get('head-office/branch/{branch}', [HeadOfficeController::class, 'branchReport'])->name('head-office.branch');
        Route::get('head-office/consolidated', [HeadOfficeController::class, 'consolidated'])->name('head-office.consolidated');
    });
    Route::resource('branch-targets', BranchTargetController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('role:admin,branch_manager');

    // Reports (each accepts ?format=csv|xlsx|pdf).
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/outstanding', [ReportController::class, 'outstanding'])->name('reports.outstanding');
    Route::get('reports/par30', [ReportController::class, 'par30'])->name('reports.par30');
    Route::get('reports/otr', [ReportController::class, 'otr'])->name('reports.otr');
    Route::get('reports/disbursements', [ReportController::class, 'disbursements'])->name('reports.disbursements');
    Route::get('reports/collections', [ReportController::class, 'collections'])->name('reports.collections');

    Route::get('ledger', [LedgerController::class, 'index'])->name('ledger.index');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Users (admin only).
    Route::resource('users', UserController::class)->middleware('role:admin');
});
