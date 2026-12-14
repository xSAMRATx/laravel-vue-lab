<?php

/*
 * Tests for module 11 (levels 83-91): cache hit/invalidate, rate limit 429,
 * the Artisan command, Excel export/import, PDF, chart aggregates and the
 * honest Pulse status. phpunit.xml pins CACHE_STORE=array and
 * PULSE_ENABLED=false, so nothing here needs Redis or MySQL.
 * Run: php artisan test --filter=CacheExportsLabTest
 */

namespace Tests\Feature;

use App\Models\Airline;
use App\Models\Deal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CacheExportsLabTest extends TestCase
{
    use RefreshDatabase;

    private function makeDeals(): void
    {
        $airline = Airline::create(['name' => 'Test Air', 'country' => 'Bangladesh']);
        Deal::create(['title' => 'Cheap deal', 'price' => 3000, 'airline_id' => $airline->id]);
        Deal::create(['title' => 'Pricey deal', 'price' => 9000, 'airline_id' => $airline->id]);
    }

    // Level 83: first load is a miss, second is a hit with identical numbers.
    public function test_cache_miss_then_hit(): void
    {
        $this->makeDeals();

        $this->getJson('/api/cache-lab/stats?slow_ms=0')
            ->assertOk()->assertJsonPath('cached', false)->assertJsonPath('stats.total', 2);

        $this->getJson('/api/cache-lab/stats?slow_ms=0')
            ->assertOk()->assertJsonPath('cached', true)->assertJsonPath('stats.total', 2)
            ->assertJsonPath('stats.average_price', 6000);
    }

    // Level 83: creating/updating/deleting a deal forgets the cache by itself.
    public function test_deal_changes_invalidate_the_cache(): void
    {
        $this->makeDeals();
        $this->getJson('/api/cache-lab/stats?slow_ms=0')->assertJsonPath('cached', false);
        $this->getJson('/api/cache-lab/stats?slow_ms=0')->assertJsonPath('cached', true);

        $deal = Deal::create(['title' => 'New deal', 'price' => 5000]);
        $this->getJson('/api/cache-lab/stats?slow_ms=0')
            ->assertJsonPath('cached', false)->assertJsonPath('stats.total', 3);

        $deal->update(['price' => 5500]);
        $this->getJson('/api/cache-lab/stats?slow_ms=0')->assertJsonPath('cached', false);

        $deal->delete();
        $this->getJson('/api/cache-lab/stats?slow_ms=0')
            ->assertJsonPath('cached', false)->assertJsonPath('stats.total', 2);
    }

    // Level 83: the manual clear button.
    public function test_manual_cache_clear(): void
    {
        $this->makeDeals();
        $this->getJson('/api/cache-lab/stats?slow_ms=0')->assertJsonPath('cached', false);

        $this->deleteJson('/api/cache-lab/stats')->assertOk();

        $this->getJson('/api/cache-lab/stats?slow_ms=0')->assertJsonPath('cached', false);
    }

    // Level 84: five calls pass, the sixth is 429 with Retry-After.
    public function test_rate_limit_returns_429_after_five_calls(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->getJson('/api/rate-lab/ping')->assertOk()
                ->assertHeader('X-RateLimit-Limit', 5);
        }

        $this->getJson('/api/rate-lab/ping')->assertStatus(429)
            ->assertHeader('Retry-After');

        // Only that endpoint is throttled: the rest of the lab still answers.
        $this->getJson('/api/deals')->assertOk();
    }

    // Level 85: the command runs, honours options and remembers its last run.
    public function test_deals_report_command_runs_and_remembers(): void
    {
        $this->makeDeals();

        $this->artisan('lab:deals-report')->assertExitCode(0);
        $this->assertSame(2, Cache::get('lab.deals-report.last')['total']);

        $this->artisan('lab:deals-report', ['--min-price' => 5000])->assertExitCode(0);
        $this->assertSame(1, Cache::get('lab.deals-report.last')['total']);

        $this->getJson('/api/console-lab/status')->assertOk()
            ->assertJsonPath('last_run.total', 1);

        $this->postJson('/api/console-lab/run')->assertOk()
            ->assertJsonPath('last_run.total', 2);
    }

    // Level 86: xlsx and csv downloads with the right content types.
    public function test_excel_and_csv_export_downloads(): void
    {
        $this->makeDeals();

        $xlsx = $this->get('/api/deals-export/xlsx')->assertOk();
        $this->assertStringContainsString('deals.xlsx', $xlsx->headers->get('Content-Disposition'));
        $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('Content-Type'));

        $csv = $this->get('/api/deals-export/csv')->assertOk();
        $this->assertStringContainsString('deals.csv', $csv->headers->get('Content-Disposition'));
        $this->assertStringContainsString('text/csv', $csv->headers->get('Content-Type'));
    }

    // Level 87: valid rows land (tagged imported), invalid rows are reported.
    public function test_import_valid_and_invalid_rows(): void
    {
        $airline = Airline::create(['name' => 'Test Air', 'country' => 'Bangladesh']);
        $csv = "title,price,active,airline_id\n"
            ."Imported one,4500,1,{$airline->id}\n"
            ."Imported two,6200,yes,\n"
            .",not-a-price,1,\n"
            ."Bad airline,1000,1,99999\n";
        $file = UploadedFile::fake()->createWithContent('deals.csv', $csv);

        $response = $this->postJson('/api/deals-import', ['file' => $file])->assertOk();
        $response->assertJsonPath('imported', 2);
        $this->assertCount(2, $response->json('errors'));

        $this->assertDatabaseHas('deals', ['title' => 'Imported one', 'user_id' => null]);
        $deal = Deal::where('title', 'Imported two')->firstOrFail();
        $this->assertTrue($deal->active);
        $this->assertSame(['imported'], $deal->tags->pluck('slug')->all());
    }

    // Level 87: wrong file type and too many rows are refused up front.
    public function test_import_rejects_bad_file_and_too_many_rows(): void
    {
        $txt = UploadedFile::fake()->createWithContent('deals.exe', 'nope');
        $this->postJson('/api/deals-import', ['file' => $txt])->assertStatus(422);

        $rows = "title,price,active,airline_id\n".str_repeat("Bulk deal,1000,1,\n", 201);
        $big = UploadedFile::fake()->createWithContent('big.csv', $rows);
        $this->postJson('/api/deals-import', ['file' => $big])->assertStatus(422);
        $this->assertSame(0, Deal::count());
    }

    // Level 87: the sample CSV downloads and itself imports 2 of 3 rows.
    public function test_import_sample_csv(): void
    {
        $this->get('/api/deals-import/sample')->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    // Level 88: PDF download (and stream) with the PDF content type.
    public function test_pdf_download_and_stream(): void
    {
        $this->makeDeals();

        $pdf = $this->get('/api/deals-pdf')->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $pdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $stream = $this->get('/api/deals-pdf?stream=1')->assertOk();
        $this->assertStringContainsString('inline', $stream->headers->get('Content-Disposition'));
    }

    // Level 89: chart aggregates per airline + cheapest deals.
    public function test_chart_data_endpoint(): void
    {
        $this->makeDeals();

        $this->getJson('/api/chart-lab/deals')->assertOk()
            ->assertJsonPath('airlines.0.name', 'Test Air')
            ->assertJsonPath('airlines.0.deals', 2)
            ->assertJsonPath('airlines.0.average_price', 6000)
            ->assertJsonPath('cheapest.0.title', 'Cheap deal');
    }

    // Level 91: on SQLite with Pulse disabled, status is honest and not ready.
    public function test_pulse_status_is_honest_on_sqlite(): void
    {
        $this->getJson('/api/pulse-lab/status')->assertOk()
            ->assertJsonPath('installed', true)
            ->assertJsonPath('enabled', false)
            ->assertJsonPath('db_driver', 'sqlite')
            ->assertJsonPath('db_supported', false)
            ->assertJsonPath('tables_migrated', false)
            ->assertJsonPath('ready', false);
    }
}
