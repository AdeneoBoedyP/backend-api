<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MerchantIssueReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MerchantComplaintController extends Controller
{
    public function __construct(private readonly MerchantIssueReportService $reports) {}

    public function index(Request $request): View
    {
        return view('admin.merchant-complaints.index', [
            'reports' => $this->reports->paginateForAdmin([
                'service_type' => $request->query('service_type'),
                'status' => $request->query('status'),
                'search' => $request->query('search'),
            ]),
            'stats' => $this->reports->stats(),
            'serviceType' => $request->query('service_type', ''),
            'status' => $request->query('status', ''),
            'search' => $request->query('search', ''),
        ]);
    }
}
