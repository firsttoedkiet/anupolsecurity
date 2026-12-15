<?php

namespace App\Http\Controllers;

use App\Models\WebsiteQuoteRequest;
use App\Repositories\WebsiteQuoteRequestRepository;
use App\Services\WebsiteQuoteRequestService;
use App\Exports\WebsiteQuoteRequestExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WebsiteQuoteRequestController extends Controller
{
    public function __construct(
        protected WebsiteQuoteRequestService $websiteQuoteRequestService,
        protected WebsiteQuoteRequestRepository $websiteQuoteRequestRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $requests = $this->websiteQuoteRequestRepository->paginateLatest(25);

        return view('website-quote-requests.index', compact('requests'));
    }

    public function exportExcel(): BinaryFileResponse|RedirectResponse
    {
        if (! \Auth::user()->can('manage website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rows = $this->websiteQuoteRequestService->buildExportRows();
        $filename = 'website_quote_requests_'.now(config('app.timezone'))->format('Ymd_His').'.xlsx';

        return Excel::download(
            new WebsiteQuoteRequestExport($rows),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('website-quote-requests.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->websiteQuoteRequestService->validateAndCreate($request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('website-quote-request.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('website-quote-request.index')->with('success', __('บันทึกข้อมูลแล้ว'));
    }

    public function show(int $website_quote_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('show website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $quoteRequest = $this->websiteQuoteRequestRepository->findOrFail($website_quote_request);

        return view('website-quote-requests.show', ['quoteRequest' => $quoteRequest]);
    }

    public function edit(int $website_quote_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $quoteRequest = $this->websiteQuoteRequestRepository->findOrFail($website_quote_request);

        return view('website-quote-requests.edit', ['quoteRequest' => $quoteRequest]);
    }

    public function update(Request $request, int $website_quote_request): RedirectResponse
    {
        if (! \Auth::user()->can('edit website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $quoteRequest = $this->websiteQuoteRequestRepository->findOrFail($website_quote_request);

        try {
            $this->websiteQuoteRequestService->validateAndUpdate($quoteRequest, $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('website-quote-request.edit', $website_quote_request)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('website-quote-request.index')->with('success', __('อัปเดตข้อมูลแล้ว'));
    }

    public function destroy(int $website_quote_request): RedirectResponse
    {
        if (! \Auth::user()->can('delete website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $quoteRequest = $this->websiteQuoteRequestRepository->findOrFail($website_quote_request);
        $this->websiteQuoteRequestRepository->delete($quoteRequest);

        return redirect()->route('website-quote-request.index')->with('success', __('ลบข้อมูลแล้ว'));
    }
}
