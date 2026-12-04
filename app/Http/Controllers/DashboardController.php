<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Services\BranchReportService;
use App\Services\ReportService;
use App\Support\BranchScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected ReportService $reports,
        protected BranchReportService $branchReports,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $dashboard = $this->reports->dashboard();

        $recentLoans = BranchScope::scopeLoans(
            Loan::query()->with(['member', 'product'])->latest(),
            $user
        )->limit(10)->get();

        $branchSummary = $this->branchReports->dailyConsolidation(Carbon::today());

        return view('dashboard', [
            'figures' => $dashboard,
            'dashboard' => $dashboard,
            'recentLoans' => $recentLoans,
            'branchSummary' => $branchSummary,
        ]);
    }
}
