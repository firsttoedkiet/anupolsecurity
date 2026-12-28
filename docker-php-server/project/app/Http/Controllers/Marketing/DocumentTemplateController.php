<?php

namespace App\Http\Controllers\Marketing;

use App\Contracts\DocumentRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Models\ContractSetting;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentTemplateController extends Controller
{
    public function __construct(private DocumentRepositoryInterface $repository)
    {
    }

    public function index(Request $request)
    {
        if (!$this->canView()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $docType = $request->query('doc_type');
        $query = DocumentTemplate::with(['currentVersion', 'legacyContractSetting'])
            ->withCount('versions')
            ->where('parent_id', parentId());

        if (is_string($docType) && in_array($docType, DocumentTemplate::DOC_TYPES, true)) {
            $query->where('doc_type', $docType);
        }

        $templates = $query->orderByDesc('id')
            ->paginate(datatableListPerPage())
            ->withQueryString();

        $docTypes = DocumentTemplate::docTypeLabels();

        return view('marketing.templates.index', compact('templates', 'docTypes', 'docType'));
    }

    public function create()
    {
        if (!$this->canManage('create')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $docTypes = DocumentTemplate::docTypeLabels();

        return view('marketing.templates.create', compact('docTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$this->canManage('create')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'doc_type' => ['required', 'string', Rule::in(DocumentTemplate::DOC_TYPES)],
            'is_active' => ['nullable', 'boolean'],
            'body_html' => ['nullable', 'string'],
            'change_note' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg', 'max:' . fileMaxKb('large')],
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $this->repository->storeFile(
                $request->file('file'),
                'tenant-' . parentId() . '/' . $validated['doc_type']
            );
        }

        $template = DB::transaction(function () use ($validated, $filePath) {
            $tpl = DocumentTemplate::create([
                'parent_id' => parentId(),
                'doc_type' => $validated['doc_type'],
                'name' => $validated['name'],
                'is_active' => (bool) ($validated['is_active'] ?? true),
                'created_by' => Auth::id(),
            ]);

            $version = DocumentTemplateVersion::create([
                'document_template_id' => $tpl->id,
                'version_no' => 1,
                'file_path' => $filePath,
                'body_html' => $validated['body_html'] ?? null,
                'change_note' => $validated['change_note'] ?? __('Initial version'),
                'created_by' => Auth::id(),
            ]);

            $tpl->update(['current_version_id' => $version->id]);

            return $tpl;
        });

        return redirect()
            ->route('marketing.templates.show', $template->id)
            ->with('success', __('Document template saved.'));
    }

    public function show($id)
    {
        if (!$this->canView()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $template = DocumentTemplate::with([
            'currentVersion',
            'versions.creator',
            'legacyContractSetting',
        ])
            ->where('parent_id', parentId())
            ->findOrFail($id);

        $docTypes = DocumentTemplate::docTypeLabels();

        return view('marketing.templates.show', compact('template', 'docTypes'));
    }

    public function storeVersion(Request $request, $id): RedirectResponse
    {
        if (!$this->canManage('edit')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $template = DocumentTemplate::where('parent_id', parentId())->findOrFail($id);

        $validated = $request->validate([
            'body_html' => ['nullable', 'string'],
            'change_note' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg', 'max:' . fileMaxKb('large')],
        ]);

        if (empty($validated['body_html']) && !$request->hasFile('file')) {
            return redirect()->back()
                ->withInput()
                ->with('error', __('Please provide either a file or HTML content for the new version.'));
        }

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $this->repository->storeFile(
                $request->file('file'),
                'tenant-' . parentId() . '/' . $template->doc_type
            );
        }

        DB::transaction(function () use ($template, $validated, $filePath) {
            $nextVersionNo = ((int) DocumentTemplateVersion::where('document_template_id', $template->id)->max('version_no')) + 1;

            $version = DocumentTemplateVersion::create([
                'document_template_id' => $template->id,
                'version_no' => $nextVersionNo,
                'file_path' => $filePath,
                'body_html' => $validated['body_html'] ?? null,
                'change_note' => $validated['change_note'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $template->update(['current_version_id' => $version->id]);
        });

        return redirect()
            ->route('marketing.templates.show', $template->id)
            ->with('success', __('New template version saved.'));
    }

    public function downloadVersion(DocumentTemplateVersion $version): StreamedResponse|RedirectResponse
    {
        if (!$this->canView()) {
            abort(403, __('Permission Denied.'));
        }

        $template = $version->template;
        if (!$template || (int) $template->parent_id !== (int) parentId()) {
            abort(404);
        }

        if (empty($version->file_path) || !$this->repository->exists($version->file_path)) {
            abort(404, __('Template file not found.'));
        }

        $absolutePath = $this->repository->getPath($version->file_path);
        $downloadName = basename($version->file_path);

        return response()->streamDownload(function () use ($absolutePath): void {
            $stream = fopen($absolutePath, 'rb');
            if ($stream !== false) {
                fpassthru($stream);
                fclose($stream);
            }
        }, $downloadName);
    }

    public function syncContractSettings(): RedirectResponse
    {
        if (!$this->canManage('edit')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $tenantId = (int) parentId();
        $settings = ContractSetting::with('clauseItems')
            ->where('parent_id', $tenantId)
            ->orderBy('id')
            ->get();

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($settings, $tenantId, &$createdCount, &$updatedCount) {
            foreach ($settings as $setting) {
                $existing = DocumentTemplate::where('parent_id', $tenantId)
                    ->where('legacy_contract_setting_id', $setting->id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'name' => $setting->name ?: __('Contract Template #:id', ['id' => $setting->id]),
                    ]);
                    $updatedCount++;
                    continue;
                }

                $tpl = DocumentTemplate::create([
                    'parent_id' => $tenantId,
                    'doc_type' => DocumentTemplate::DOC_TYPE_CONTRACT,
                    'name' => $setting->name ?: __('Contract Template #:id', ['id' => $setting->id]),
                    'legacy_contract_setting_id' => $setting->id,
                    'is_active' => true,
                    'created_by' => Auth::id(),
                ]);

                $version = DocumentTemplateVersion::create([
                    'document_template_id' => $tpl->id,
                    'version_no' => 1,
                    'body_html' => $this->buildContractSettingHtml($setting),
                    'change_note' => __('Copied from old contract settings #:id', ['id' => $setting->id]),
                    'created_by' => Auth::id(),
                ]);

                $tpl->update(['current_version_id' => $version->id]);
                $createdCount++;
            }
        });

        return redirect()
            ->route('marketing.templates.index')
            ->with('success', __('Copied old contract templates: :created added, :updated already in the system.', [
                'created' => $createdCount,
                'updated' => $updatedCount,
            ]));
    }

    public function latestCompanyProfilesJson(): JsonResponse
    {
        if (!$this->canView()) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $profiles = DocumentTemplate::with('currentVersion')
            ->where('parent_id', parentId())
            ->where('doc_type', DocumentTemplate::DOC_TYPE_COMPANY_PROFILE)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get()
            ->map(static function (DocumentTemplate $tpl): array {
                $ver = $tpl->currentVersion;

                return [
                    'template_id' => $tpl->id,
                    'name' => $tpl->name,
                    'version_id' => $ver?->id,
                    'version_no' => $ver?->version_no,
                    'file_path' => $ver?->file_path,
                    'updated_at' => $ver?->updated_at?->toIso8601String() ?? $tpl->updated_at?->toIso8601String(),
                ];
            })
            ->values();

        return response()->json([
            'data' => $profiles,
        ]);
    }

    private function canView(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return $user->can('manage document template')
            || $user->can('manage contract template')
            || $user->can('show document template')
            || $user->can('show contract template');
    }

    private function canManage(string $action): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return $user->can('manage document template')
            || $user->can('manage contract template')
            || $user->can($action . ' document template')
            || $user->can($action . ' contract template');
    }

    private function buildContractSettingHtml(ContractSetting $setting): string
    {
        $parts = [];
        if ($setting->name) {
            $parts[] = '<h4>' . e($setting->name) . '</h4>';
        }
        foreach ([
            '2.1' => $setting->contract_clause_2_1,
            '2.2' => $setting->contract_clause_2_2,
            '2.3' => $setting->contract_clause_2_3,
            '2.4' => $setting->contract_clause_2_4,
            '2.5' => $setting->contract_clause_2_5,
        ] as $label => $text) {
            if (!empty($text)) {
                $parts[] = '<p>' . $label . ' ' . nl2br(e($text)) . '</p>';
            }
        }
        if (!empty($setting->contract_clause3_transfer)) {
            $parts[] = '<p>' . nl2br(e($setting->contract_clause3_transfer)) . '</p>';
        }
        foreach ($setting->clauseItems as $clause) {
            if (!empty($clause->content)) {
                if (!empty($clause->title)) {
                    $parts[] = '<h6>' . e($clause->title) . '</h6>';
                }
                $parts[] = '<p>' . nl2br(e($clause->content)) . '</p>';
            }
        }
        if (!empty($setting->contract_clause_closing)) {
            $parts[] = '<p>' . nl2br(e($setting->contract_clause_closing)) . '</p>';
        }
        if (!empty($setting->contract)) {
            $parts[] = $setting->contract;
        }

        return implode("\n", $parts);
    }
}
