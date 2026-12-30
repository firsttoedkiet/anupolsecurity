<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuotationNumberSequenceTest extends TestCase
{
    use DatabaseTransactions;

    private int $parentId;

    private string $year;

    protected function setUp(): void
    {
        parent::setUp();
        $owner = User::where('type', 'owner')->firstOrFail()->replicate();
        $owner->email = 'quotation-sequence@example.test';
        $owner->save();
        $owner->assignRole(User::where('type', 'owner')->firstOrFail()->roles->first());
        $this->actingAs($owner);
        $this->parentId = (int) parentId();
        $this->year = (string) ((int) date('Y') + 543);
    }

    public function test_first_number_starts_at_one_and_continues(): void
    {
        $this->assertSame($this->year . '/00001', getQuotationPrefix());
        $this->assertSame($this->year . '/00002', getQuotationPrefix());
    }

    public function test_lagging_counter_continues_after_the_highest_existing_number(): void
    {
        $this->counterAt(18);
        $this->quotation($this->year . '/00019');
        $this->quotation($this->year . '/00066');

        $this->assertSame($this->year . '/00067', getQuotationPrefix());
        $this->assertSame($this->year . '/00068', getQuotationPrefix());
    }

    public function test_counter_ahead_of_existing_numbers_is_kept(): void
    {
        $this->counterAt(30);
        $this->quotation($this->year . '/00005');

        $this->assertSame($this->year . '/00031', getQuotationPrefix());
    }

    public function test_deleted_and_suffixed_numbers_count_but_other_years_and_companies_do_not(): void
    {
        $this->quotation($this->year . '/00007', ['deleted_at' => now()]);
        $this->quotation($this->year . '/00009-DUP');
        $this->quotation(((int) $this->year - 1) . '/00500');
        $this->quotation($this->year . '/00800', ['parent_id' => $this->parentId + 1]);

        $this->assertSame($this->year . '/00010', getQuotationPrefix());
    }

    public function test_opening_the_form_shows_the_next_number_without_using_it(): void
    {
        $this->counterAt(18);
        $this->quotation($this->year . '/00066');

        $this->assertSame($this->year . '/00067', previewQuotationPrefix());
        $this->assertSame($this->year . '/00067', previewQuotationPrefix());
        $this->assertSame($this->year . '/00067', getQuotationPrefix());
        $this->assertSame($this->year . '/00068', previewQuotationPrefix());
    }

    public function test_filled_row_without_position_is_rejected_and_the_form_still_opens(): void
    {
        $this->from(route('quotation.create'))
            ->followingRedirects()
            ->post(route('quotation.store'), $this->form(['เลือกตำแหน่ง', '']))
            ->assertOk()
            ->assertSee('กรุณาเลือกตำแหน่งในอัตราค่าบริการ แถวที่ 1');

        $this->assertSame(0, DB::table('quotations')->where('parent_id', $this->parentId)->count());
        $this->assertSame($this->year . '/00001', previewQuotationPrefix());
    }

    public function test_empty_row_without_position_is_ignored_and_filled_row_is_saved(): void
    {
        $guardType = DB::table('guard_types')->insertGetId(['name' => 'Sequence Guard', 'parent_id' => $this->parentId]);

        $this->get(route('quotation.create'))->assertOk()->assertSee($this->year . '/00001');
        $this->post(route('quotation.store'), $this->form([$guardType, '']))->assertSessionHas('success');

        $quotation = DB::table('quotations')->where('parent_id', $this->parentId)->first();
        $this->assertSame($this->year . '/00001', $quotation->quotation_prefix_id);
        $items = DB::table('quotation_items')->where('quotation_id', $quotation->id)->get();
        $this->assertCount(1, $items);
        $this->assertEquals(1250000.50, $items[0]->price_per_person);
    }

    private function form(array $positions): array
    {
        return [
            'quotation_date' => date('Y-m-d'), 'customer_name' => 'Test', 'vat_included' => 1,
            'position' => $positions, 'day_shift_count' => [2, 0], 'night_shift_count' => [1, 0],
            'total_count' => [3, 0], 'price_per_person' => ['1250000.50', '0'],
            'price_per_month' => ['3750001.50', '0'], 'cost_per_month' => ['', ''],
        ];
    }

    private function counterAt(int $number): void
    {
        DB::table('document_sequences')->insert([
            'parent_id' => $this->parentId, 'doc_type' => 'quotation', 'prefix' => 'QT',
            'period_key' => $this->year, 'last_number' => $number,
        ]);
    }

    private function quotation(string $number, array $extra = []): void
    {
        DB::table('quotations')->insert(array_merge([
            'parent_id' => $this->parentId, 'quotation_prefix_id' => $number, 'client_id' => 0,
            'quotation_date' => date('Y-m-d'), 'customer_name' => 'Test',
        ], $extra));
    }
}
