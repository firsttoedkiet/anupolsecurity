<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Symfony\Component\Finder\Finder;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** Feedback #9: เว็บหลังบ้านบนจอเล็ก */
class ResponsiveLayoutTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    public function test_shared_layout_loads_the_small_screen_rules_last(): void
    {
        $html = $this->actingAs($this->makeOwner('เจ้าของ ก'))->get(route('role-delegation.index'))->assertOk()
            ->assertSee('js/anupol-responsive.js')
            ->assertSee('modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down', false)->getContent();

        $this->assertGreaterThan(strpos($html, 'css/marketing-ui.css'), strpos($html, 'css/anupol-mobile-responsive.css'));
        $this->assertFileExists(public_path('css/anupol-mobile-responsive.css'));
        $this->assertFileExists(public_path('js/anupol-responsive.js'));
    }

    /** ตารางที่กว้างเกินจอต้องเลื่อนในกรอบของตัวเอง ไม่ดันทั้งหน้า */
    public function test_every_screen_table_has_a_scroll_container(): void
    {
        // บล็อกลายเซ็นใช้ร่วมกับหน้าพิมพ์ จึงให้สคริปต์ครอบเฉพาะตอนล้น
        $shared = ['partials/standard-signature-block.blade.php', 'document-settings/partials/standard-block-sample.blade.php'];
        $missing = [];
        foreach (Finder::create()->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());
            if (preg_match('#print|email/|/email|pdf#', $path) || in_array($path, $shared, true)) {
                continue;
            }
            $html = preg_replace('/\{\{--.*?--\}\}|<script.*?<\/script>/s', '', $file->getContents());
            preg_match_all('/<(\/?)(div|table)\b([^>]*)>/', $html, $tags, PREG_SET_ORDER);
            $stack = [];
            foreach ($tags as [, $close, $tag, $attributes]) {
                if ($close) {
                    array_pop($stack);
                    continue;
                }
                if ($tag === 'table' && ! in_array(true, $stack, true)) {
                    $missing[$path] = $path;
                }
                $stack[] = $tag === 'table' || str_contains($attributes, 'table-responsive') || str_contains($attributes, 'overflow');
            }
        }

        $this->assertSame([], array_values($missing));
    }
}
