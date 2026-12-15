<?php

namespace App\Services;

use App\Models\ContractUser;
use App\Models\Scheduling;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockRequisitionImportService
{
    private const ERR_CAP = 30;

    /**
     * @return array{
     *     error?: string,
     *     created?: int,
     *     skipped_rows?: int,
     *     failed_groups?: int,
     *     messages?: array<int, string>,
     * }
     */
    public function importFromUploadedFile(UploadedFile $file, int $parentId, Authenticatable $authUser): array
    {
        $path = $file->getRealPath();
        if ($path === false) {
            return ['error' => __('Invalid upload.')];
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $rows = $this->loadRows($path, $extension);

        if ($rows === [] || count($rows) < 2) {
            return ['error' => __('File is empty.')];
        }

        $header = $this->normalizeHeaderRow($rows[0]);
        $cols = $this->resolveColumns($header);
        if (
            $cols['group_key'] === false || $cols['warehouse'] === false || $cols['purpose'] === false
            || $cols['item_code'] === false || $cols['quantity'] === false
        ) {
            return ['error' => __('stock requisition import missing required columns')];
        }

        $actor = User::find($authUser->getAuthIdentifier());
        if (! $actor instanceof User) {
            return ['error' => __('Permission Denied.')];
        }

        $isGuard = ($actor->type === 'security guard');
        if (! $isGuard && $cols['requester'] === false) {
            return ['error' => __('stock requisition import missing requester column')];
        }

        $parsedRows = [];
        for ($i = 1; $i < count($rows); $i++) {
            $dataRow = $rows[$i];
            if (! is_array($dataRow)) {
                continue;
            }
            $parsedRows[] = $this->extractDataRow($dataRow, $cols, $i + 1, $isGuard);
        }

        foreach ($parsedRows as $r) {
            if (($r['blank'] ?? false) === true) {
                continue;
            }
            $inv = trim((string) ($r['invalid_reason'] ?? ''));
            if ($inv !== '') {
                return ['error' => __('stock requisition import row prefix', ['row' => $r['row']]) . ' ' . $inv];
            }
            $pe = trim((string) ($r['purpose_parse_error'] ?? ''));
            if ($pe !== '') {
                return ['error' => __('stock requisition import row prefix', ['row' => $r['row']]) . ' ' . $pe];
            }
        }

        $byGroup = Collection::make($parsedRows)->groupBy(static fn (array $row): string => (string) $row['group_slug']);

        $created = 0;
        $skippedRows = 0;
        $failedGroups = 0;
        /** @var list<string> $messages */
        $messages = [];

        foreach ($byGroup as $slug => $groupRows) {
            if ($slug === '__skip__') {
                $skippedRows += $groupRows->count();

                continue;
            }

            if ($groupRows->every(static fn (array $rw): bool => ($rw['blank'] ?? false) === true)) {
                $skippedRows += $groupRows->count();

                continue;
            }

            $members = $groupRows->reject(static fn (array $rw): bool => ($rw['blank'] ?? false) === true)->values();

            /** @phpstan-ignore-next-line */
            $grpLabel = trim((string) ($members->first()['group_original'] ?? ''));
            $displayBatch = '(' . __('stock requisition import col batch') . ': ' . ($grpLabel !== '' ? $grpLabel : $slug) . ')';

            $outcome = $this->persistBatch($members, $parentId, $actor, $isGuard);

            if (! empty($outcome['ok'])) {
                $created++;
            } elseif (! empty($outcome['message'])) {
                $failedGroups++;
                $this->pushMessage($messages, $displayBatch . ' ' . $outcome['message']);
            }
        }

        return [
            'created' => $created,
            'skipped_rows' => $skippedRows,
            'failed_groups' => $failedGroups,
            'messages' => $messages,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $members
     * @return array{ok?: true, message?: string}
     */
    private function persistBatch(Collection $members, int $parentId, User $actor, bool $isGuard): array
    {
        $first = $members->first();
        if ($first === null || ! is_array($first)) {
            return ['message' => __('stock requisition import empty rows')];
        }

        $warehouseNorm = $this->normalizeSpaces((string) $first['warehouse_raw']);
        $requesterTrim = trim((string) $first['requester_raw']);

        foreach ($members as $m) {
            if ($this->normalizeSpaces((string) $m['warehouse_raw']) !== $warehouseNorm) {
                return ['message' => __('stock requisition import warehouse inconsistent batch')];
            }
            if (! $isGuard && trim((string) $m['requester_raw']) !== $requesterTrim) {
                return ['message' => __('stock requisition import requester inconsistent batch')];
            }
            if ((string) ($m['purpose_key'] ?? '') !== (string) ($first['purpose_key'] ?? '')) {
                return ['message' => __('stock requisition import purpose inconsistent batch')];
            }
        }

        $requesterSolve = $this->resolveRequesterRow((string) $first['requester_raw'], $parentId, $actor, $isGuard);
        if (isset($requesterSolve['error'])) {
            return ['message' => (string) $requesterSolve['error']];
        }

        /** @var User $requestUser */
        $requestUser = $requesterSolve['user'];

        $warehouse = $this->findWarehouse((string) $first['warehouse_raw'], $parentId);
        if ($warehouse === null) {
            return ['message' => __('stock requisition import warehouse not found', ['name' => trim((string) $first['warehouse_raw'])])];
        }

        $purposeKey = (string) $first['purpose_key'];
        $purposeOther = '';
        foreach ($members as $m) {
            if (trim((string) $m['purpose_other_raw']) !== '') {
                $purposeOther = trim((string) $m['purpose_other_raw']);

                break;
            }
        }
        if ($purposeKey === 'other' && $purposeOther === '') {
            return ['message' => __('stock requisition import purpose other required batch')];
        }

        $posOverride = '';
        $affOverride = '';
        foreach ($members as $m) {
            if (trim((string) $m['position_raw']) !== '' || trim((string) $m['affiliation_raw']) !== '') {
                $posOverride = trim((string) $m['position_raw']);
                $affOverride = trim((string) $m['affiliation_raw']);

                break;
            }
        }

        $derived = $this->derivedPositionAffiliation((int) $requestUser->id);
        $finalPosition = $posOverride !== '' ? $posOverride : $derived['position'];
        $finalAffiliation = $affOverride !== '' ? $affOverride : $derived['affiliation'];

        $lines = [];
        foreach ($members as $m) {
            $code = trim((string) $m['item_code_raw']);
            if ($code === '') {
                return ['message' => __('stock requisition import item code blank row', ['row' => $m['row']])];
            }

            $qty = $this->parseQuantity($m['quantity_cell']);
            if ($qty === null || $qty < 1) {
                return ['message' => __('stock requisition import bad qty row', ['row' => $m['row']])];
            }

            $unit = trim((string) $m['unit_raw']) !== '' ? trim((string) $m['unit_raw']) : 'ชิ้น';
            $remark = trim((string) $m['remark_raw']);

            $item = StockItem::query()
                ->where('parent_id', $parentId)
                ->where('warehouse_id', $warehouse->id)
                ->whereRaw('LOWER(TRIM(COALESCE(equipment_code, \'\'))) = ?', [mb_strtolower($code)])
                ->first();
            if ($item === null) {
                return ['message' => __('stock requisition import stock unknown', ['code' => $code])];
            }

            $lines[] = [
                'stock_item_id' => (int) $item->id,
                'quantity' => $qty,
                'unit' => $unit,
                'remark' => $remark !== '' ? $remark : null,
            ];
        }

        $stockIssue = $this->validateAvailability($lines, $warehouse->id, $parentId);
        if ($stockIssue !== null) {
            return ['message' => $stockIssue];
        }

        try {
            DB::transaction(function () use (
                $lines,
                $requestUser,
                $purposeKey,
                $purposeOther,
                $finalPosition,
                $finalAffiliation,
                $warehouse,
                $parentId,
                $actor
            ): void {
                $req = new StockRequisition();
                $req->requisition_no = StockRequisition::generateRequisitionNo($parentId);
                $req->requester_id = (int) $requestUser->id;
                $req->requester_name = $requestUser->name ?? null;
                $req->requester_position = $finalPosition !== '' ? $finalPosition : null;
                $req->requester_affiliation = $finalAffiliation !== '' ? $finalAffiliation : null;
                $req->purpose = $purposeKey;
                $req->purpose_other = $purposeKey === 'other' ? $purposeOther : null;
                $req->warehouse_id = $warehouse->id;
                $req->status = 'draft';
                $req->parent_id = $parentId;
                $req->created_by = $actor->id;
                $req->save();

                foreach ($lines as $row) {
                    $stock = StockItem::findOrFail($row['stock_item_id']);
                    $line = new StockRequisitionItem();
                    $line->stock_requisition_id = $req->id;
                    $line->stock_item_id = $row['stock_item_id'];
                    $line->quantity = $row['quantity'];
                    $line->unit = $row['unit'];
                    $line->unit_price = $stock->selling_price ?? 0;
                    $line->remark = $row['remark'];
                    $line->save();
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return ['message' => __('stock requisition import persistence error')];
        }

        return ['ok' => true];
    }

    /**
     * @param  array<string, int|false>  $cols
     * @return array<string, mixed>
     */
    private function extractDataRow(array $src, array $cols, int $excelRow, bool $isGuard): array
    {
        $groupOriginal = '';
        if ($cols['group_key'] !== false) {
            $groupOriginal = trim((string) ($this->getCell($src, (int) $cols['group_key']) ?? ''));
        }

        $requesterRaw = $cols['requester'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['requester']) ?? ''))
            : '';

        $warehouseRaw = $cols['warehouse'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['warehouse']) ?? ''))
            : '';

        $purposeRaw = $cols['purpose'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['purpose']) ?? ''))
            : '';

        $purposeOtherRaw = $cols['purpose_detail'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['purpose_detail']) ?? ''))
            : '';

        $positionRaw = $cols['position'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['position']) ?? ''))
            : '';

        $affiliationRaw = $cols['affiliation'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['affiliation']) ?? ''))
            : '';

        $itemCodeRaw = $cols['item_code'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['item_code']) ?? ''))
            : '';

        $quantityCell = $cols['quantity'] !== false
            ? ($this->getCell($src, (int) $cols['quantity']) ?? '')
            : '';

        $unitRaw = $cols['unit'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['unit']) ?? ''))
            : '';

        $remarkRaw = $cols['remark'] !== false
            ? trim((string) ($this->getCell($src, (int) $cols['remark']) ?? ''))
            : '';

        $blankRow = (
            $warehouseRaw === ''
            && $purposeRaw === ''
            && $itemCodeRaw === ''
            && ($quantityCell === '' || $quantityCell === null)
            && $requesterRaw === ''
            && $groupOriginal === ''
        );

        $invalidReason = '';
        $groupSlug = '__skip__';
        $purposeKey = '';
        $purposeParseError = '';

        if ($blankRow) {
            //
        } else {
            if (! $isGuard && $groupOriginal === '') {
                $invalidReason = __('stock requisition import missing batch cell');
            } elseif ($groupOriginal === '' && $isGuard) {
                $groupSlug = 'sg_row_' . $excelRow;
            } else {
                $groupSlug = 'b_' . $this->asciiBatchKey($groupOriginal);
            }

            $pr = $this->normalizePurposeRaw($purposeRaw);
            if (isset($pr['error'])) {
                $purposeParseError = (string) $pr['error'];
            } elseif (isset($pr['key'])) {
                $purposeKey = (string) $pr['key'];
            }
        }

        return [
            'row' => $excelRow,
            'group_slug' => $groupSlug,
            'group_original' => $groupOriginal,
            'requester_raw' => $requesterRaw,
            'warehouse_raw' => $warehouseRaw,
            'purpose_key' => $purposeKey,
            'purpose_other_raw' => $purposeOtherRaw,
            'position_raw' => $positionRaw,
            'affiliation_raw' => $affiliationRaw,
            'item_code_raw' => $itemCodeRaw,
            'quantity_cell' => $quantityCell,
            'unit_raw' => $unitRaw,
            'remark_raw' => $remarkRaw,
            'blank' => $blankRow,
            'invalid_reason' => $invalidReason,
            'purpose_parse_error' => $purposeParseError,
        ];
    }

    /**
     * @return array{key?: string, error?: string}
     */
    private function normalizePurposeRaw(string $raw): array
    {
        $t = trim($raw);
        if ($t === '' || mb_strtolower($t) === '-') {
            return ['error' => __('stock requisition import purpose blank')];
        }

        $lower = mb_strtolower($t);

        foreach (['operational', 'new_unit', 'replacement', 'other'] as $k) {
            if ($lower === $k || $lower === str_replace('_', ' ', $k)) {
                return ['key' => $k];
            }
        }

        foreach (array_values(array_unique(['english', 'thai', app()->getLocale()])) as $locale) {
            foreach (['operational', 'new_unit', 'replacement', 'other'] as $k) {
                $label = trans('stock requisition purpose ' . $k, [], $locale);
                if (! is_string($label) || $label === '') {
                    continue;
                }
                if (mb_strtolower(trim((string) $label)) === $lower) {
                    return ['key' => $k];
                }
            }
        }

        foreach (StockRequisition::$purposes as $key => $label) {
            if (mb_strtolower(trim((string) $label)) === $lower) {
                return ['key' => $key];
            }
        }

        return ['error' => __('stock requisition import purpose unknown')];
    }

    private function asciiBatchKey(string $s): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}_\-\.]+/u', '_', trim($s));
    }

    private function parseQuantity(mixed $v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        $f = filter_var((string) $v, FILTER_VALIDATE_FLOAT);
        if ($f === false) {
            return null;
        }

        return (int) round((float) $f);
    }

    /**
     * @return array{user?: User, error?: string}
     */
    private function resolveRequesterRow(string $raw, int $parentId, User $actor, bool $isGuard): array
    {
        if ($isGuard) {
            if ($raw !== '') {
                $matchesSelf = trim((string) $actor->id) === trim($raw)
                    || (trim((string) ($actor->email ?? '')) !== ''
                        && strtolower(trim($raw)) === strtolower(trim((string) $actor->email)));
                if (! $matchesSelf) {
                    return ['error' => __('stock requisition import guard only self')];
                }
            }
            $u = User::query()->where('parent_id', $parentId)->whereKey($actor->id)->first();

            return $u ? ['user' => $u] : ['error' => __('ไม่พบผู้ใช้')];
        }

        $t = trim($raw);
        if ($t === '') {
            return ['error' => __('stock requisition import requester blank')];
        }

        if (preg_match('/^\d+$/', $t) === 1) {
            $u = User::query()->where('parent_id', $parentId)->whereKey((int) $t)->first();

            return $u ? ['user' => $u] : ['error' => __('stock requisition import user id not found', ['ref' => $t])];
        }

        if (strpos($t, '@') !== false) {
            $norm = strtolower($t);

            /** @var User|null $found */
            $found = User::query()
                ->where('parent_id', $parentId)
                ->whereRaw('LOWER(TRIM(email)) = ?', [$norm])
                ->first();

            return $found ? ['user' => $found] : ['error' => __('stock requisition import email not found', ['email' => $t])];
        }

        $byName = User::query()
            ->where('parent_id', $parentId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($t)])
            ->get();

        if ($byName->count() === 1) {
            return ['user' => $byName->first()];
        }
        if ($byName->isEmpty()) {
            return ['error' => __('stock requisition import name not found', ['name' => $t])];
        }

        return ['error' => __('stock requisition import name ambiguous', ['name' => $t])];
    }

    private function findWarehouse(string $raw, int $parentId): ?Warehouse
    {
        if (trim($raw) === '') {
            return null;
        }

        $norm = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $raw)));

        return Warehouse::query()
            ->where('parent_id', $parentId)
            ->where('is_active', true)
            ->whereRaw('LOWER(TRIM(name)) = ?', [$norm])
            ->first();
    }

    /**
     * @param  list<array{stock_item_id: int, quantity: int, unit?: string, remark?: string|null}>  $items
     */
    private function validateAvailability(array $items, int $warehouseId, int $parentId): ?string
    {
        $grouped = collect($items)->groupBy('stock_item_id')->map(
            fn ($g) => $g->sum(fn ($r) => (int) ($r['quantity'] ?? 0))
        );

        foreach ($grouped as $stockItemId => $totalQty) {
            $stockItem = StockItem::query()
                ->with('category')
                ->where('id', $stockItemId)
                ->where('parent_id', $parentId)
                ->where('warehouse_id', $warehouseId)
                ->first();

            if (! $stockItem) {
                return __('ไม่พบอุปกรณ์ในคลังที่เลือก');
            }

            if ($stockItem->quantity < $totalQty) {
                $unit = $stockItem->category?->name ?? 'ชิ้น';

                return __('จำนวน :item ในคลังไม่เพียงพอ (มี :avail :unit ขอเบิก :req)', [
                    'item' => $stockItem->name . ($stockItem->size ? ' (' . $stockItem->size . ')' : ''),
                    'avail' => $stockItem->quantity,
                    'unit' => $unit,
                    'req' => $totalQty,
                ]);
            }
        }

        return null;
    }

    /**
     * @return array{position: string, affiliation: string}
     */
    private function derivedPositionAffiliation(int $userId): array
    {
        $typeLabels = ['security guard' => 'พนักงานรักษาความปลอดภัย', 'manager' => 'ผู้จัดการ', 'owner' => 'เจ้าของ'];

        /** @var User|null $user */
        $user = User::with('guards.types')->find($userId);
        if (! $user instanceof User) {
            return ['position' => '-', 'affiliation' => '-'];
        }

        $cu = ContractUser::query()->where('user_id', $userId)->orderByDesc('id')->first();
        $position = $user->guards?->types?->name ?? $cu?->position_label ?? ($typeLabels[$user->type] ?? $user->type ?? '-');
        $affiliation = $cu?->unit_name ?? '-';

        if (($affiliation === '-' || $affiliation === '') && $user->type === 'security guard') {
            $sched = Scheduling::query()->where('guard_id', $user->id)->where('end_date', '>=', now())->latest()->first();
            $affiliation = $sched?->clients?->name ?? '-';
        }

        return [
            'position' => ($position ?: '-') ?: '-',
            'affiliation' => ($affiliation ?: '-') ?: '-',
        ];
    }

    /**
     * @param  array<int|string, mixed>  $row
     */
    private function getCell(array $row, int $idx): mixed
    {
        return $row[$idx] ?? '';
    }

    /**
     * @param  array<int, string>  $messages
     */
    private function pushMessage(array &$messages, string $msg): void
    {
        if (count($messages) >= self::ERR_CAP) {
            return;
        }
        $messages[] = $msg;
    }

    /**
     * @return array<string, int|false>
     */
    private function resolveColumns(array $header): array
    {
        /** @phpstan-ignore-next-line */
        $pick = static function (array $cells, array $candidates): int|false {
            foreach ($candidates as $n) {
                $i = array_search($n, $cells, true);
                if ($i !== false) {
                    return (int) $i;
                }
            }

            return false;
        };

        return [
            'group_key' => $pick($header, array_merge(
                [__('stock requisition import col batch')],
                ['batch_id', 'group_key', 'Batch', __('stock requisition import col group')]
            )),
            'requester' => $pick($header, array_merge(
                [
                    __('stock requisition import col requester'),
                ],
                ['requester_email_or_id', 'email', 'Email', 'user_id', 'ผู้เบิก']
            )),
            'warehouse' => $pick($header, array_merge([__('stock requisition import col warehouse')], ['warehouse', 'Warehouse', 'ชื่อคลัง'])),
            'purpose' => $pick($header, array_merge([__('stock requisition import col purpose')], ['purpose', 'Purpose'])),
            'purpose_detail' => $pick($header, array_merge([__('stock requisition import col purpose detail')], ['purpose_other', 'อื่นๆระบุ'])),
            'position' => $pick($header, array_merge([__('stock requisition import col position')], ['position', 'ตำแหน่ง'])),
            'affiliation' => $pick($header, array_merge([__('stock requisition import col affiliation')], ['affiliation', 'สังกัด'])),
            'item_code' => $pick($header, array_merge([__('stock requisition import col item code')], ['รหัสวัสดุ', 'equipment_code', 'code'])),
            'quantity' => $pick($header, array_merge([__('stock requisition import col quantity')], ['quantity', 'จำนวน', 'qty'])),
            'unit' => $pick($header, array_merge([__('stock requisition import col unit')], ['unit', 'หน่วย'])),
            'remark' => $pick($header, array_merge([__('stock requisition import col remark')], ['remark', 'หมายเหตุ', 'note'])),
        ];
    }

    private function normalizeSpaces(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', trim($value)));
    }

    /**
     * @param  array<int, mixed>  $rowOne
     * @return array<int, mixed>
     */
    private function normalizeHeaderRow(array $rowOne): array
    {
        return array_map(static function ($h): string {
            $v = is_scalar($h) ? (string) $h : '';

            return trim(preg_replace('/^\xEF\xBB\xBF/', '', $v));
        }, $rowOne);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function loadRows(string $path, string $extension): array
    {
        if (in_array($extension, ['xlsx', 'xls'], true)) {
            $spreadsheet = IOFactory::load($path);
            $sheet = null;
            foreach ($spreadsheet->getAllSheets() as $s) {
                if ($s->getSheetState() === Worksheet::SHEETSTATE_HIDDEN) {
                    continue;
                }
                $sheet = $s;

                break;
            }
            $sheet ??= $spreadsheet->getActiveSheet();

            /** @var array<int, array<int, mixed>> $rows */
            $rows = $sheet->toArray();

            return $rows;
        }

        return [];
    }
}
