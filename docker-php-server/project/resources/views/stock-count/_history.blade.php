<div class="card">
    <div class="card-header">
        <h5 class="mb-0">{{ __('ประวัติการตรวจนับทุกรอบ') }}</h5>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('วันเวลา') }}</th>
                        <th>{{ __('นับครั้งที่') }}</th>
                        <th>{{ __('เหตุการณ์') }}</th>
                        <th>{{ __('ผู้ดำเนินการ') }}</th>
                        <th>{{ __('ผู้ร่วมตรวจนับ') }}</th>
                        <th>{{ __('หมายเหตุ') }}</th>
                        <th>{{ __('ผลนับ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stockCount->histories as $history)
                        <tr>
                            <td class="wh-num text-nowrap">{{ btDate($history->occurred_at, 'd/m/Y H:i') }}</td>
                            <td class="wh-num">{{ $history->round_no }}</td>
                            <td>{{ $history->actionLabel() }}</td>
                            <td>{{ $history->actor?->name ?? '-' }}</td>
                            <td>{{ implode(', ', $history->co_counter_names ?? []) ?: '-' }}</td>
                            <td style="white-space: pre-line;">{{ $history->notes ?: '-' }}</td>
                            <td>
                                @if ($history->items_snapshot === null)
                                    -
                                @elseif (!$stockCount->showsCountResult())
                                    <span class="text-muted small">{{ __('ดูได้หลังส่งผลนับรอบใหม่') }}</span>
                                @else
                                    <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" data-bs-toggle="collapse" data-bs-target="#count-history-{{ $history->id }}" aria-expanded="false" aria-controls="count-history-{{ $history->id }}">
                                        {{ __('ดูผลนับ') }} ({{ __('ต่าง') }} {{ $history->varianceCount() }})
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @if ($history->items_snapshot !== null && $stockCount->showsCountResult())
                            <tr class="collapse" id="count-history-{{ $history->id }}">
                                <td colspan="7">
                                    <div style="max-height: 320px; overflow-y: auto;">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead>
                                                <tr>
                                                    <th>{{ __('รหัสสินค้า') }}</th>
                                                    <th>{{ __('ชื่อสินค้า') }}</th>
                                                    <th>{{ __('สภาพสินค้า') }}</th>
                                                    <th class="text-end">{{ __('ยอดระบบ') }}</th>
                                                    <th class="text-end">{{ __('ยอดนับจริง') }}</th>
                                                    <th class="text-end">{{ __('ผลต่าง') }}</th>
                                                    <th>{{ __('เหตุผลปรับยอด / คำอธิบายผลต่าง') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($history->items_snapshot as $row)
                                                    <tr class="{{ $row['counted_qty'] !== null && (int) $row['diff_qty'] !== 0 ? 'table-warning' : '' }}">
                                                        <td>{{ $row['equipment_code'] ?? '-' }}</td>
                                                        <td>{{ $row['item_name'] ?? '-' }}</td>
                                                        <td>{{ __(['new' => 'สินค้าใหม่', 'second_hand' => 'สินค้ามือสอง', 'repair' => 'รอซ่อม'][$row['item_condition'] ?? ''] ?? '-') }}</td>
                                                        <td class="text-end wh-num">{{ number_format($row['system_qty']) }}</td>
                                                        <td class="text-end wh-num">{{ $row['counted_qty'] === null ? '-' : number_format($row['counted_qty']) }}</td>
                                                        <td class="text-end wh-num">{{ $row['counted_qty'] === null ? '-' : sprintf('%+d', $row['diff_qty']) }}</td>
                                                        <td>{{ $row['adjustment_reason'] ?? '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('ยังไม่มีประวัติ') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
