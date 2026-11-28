<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\TopProductsReportRequest;
use App\Http\Resources\TopProductResource;
use App\Services\ReportService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService)
    {
    }

    public function topProducts(TopProductsReportRequest $request): AnonymousResourceCollection
    {
        $products = $this->reportService->topProducts(
            $request->validated('from'),
            $request->validated('to'),
        );

        return TopProductResource::collection($products);
    }
}
