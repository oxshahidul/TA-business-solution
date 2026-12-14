<?php

namespace Tests\Feature;

use App\Exceptions\FinancialException;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\JournalPoster;
use App\Services\TenantProvisioningService;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class JournalPosterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PlanSeeder::class);

        $owner = User::create([
            'name' => 'Owner',
            'email' => 'journal@test.com',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $tenant = app(TenantProvisioningService::class)->create([
            'name' => 'Journal Co',
            'slug' => 'journal-co',
        ], $owner);

        app(TenantContext::class)->set($tenant->id);
    }

    public function test_balanced_journal_is_posted(): void
    {
        $cash = Account::where('code', '1000')->firstOrFail();
        $sales = Account::where('code', '4000')->firstOrFail();

        $entry = app(JournalPoster::class)->post([
            'reference_type' => 'test',
            'reference_id' => 1,
            'description' => 'Test sale',
            'lines' => [
                ['account_id' => $cash->id, 'debit' => '100.0000'],
                ['account_id' => $sales->id, 'credit' => '100.0000'],
            ],
        ]);

        $this->assertEquals('100.0000', $entry->total_debit);
        $this->assertEquals('100.0000', $entry->total_credit);
        $this->assertEquals('posted', $entry->status);
        $this->assertCount(2, $entry->lines);
    }

    public function test_unbalanced_journal_is_rejected_and_rolled_back(): void
    {
        $cash = Account::where('code', '1000')->firstOrFail();
        $sales = Account::where('code', '4000')->firstOrFail();

        try {
            app(JournalPoster::class)->post([
                'description' => 'Bad sale',
                'lines' => [
                    ['account_id' => $cash->id, 'debit' => '100.0000'],
                    ['account_id' => $sales->id, 'credit' => '99.9900'],
                ],
            ]);
            $this->fail('Unbalanced journal should have been rejected.');
        } catch (FinancialException $e) {
            $this->assertStringContainsString('Unbalanced journal', $e->getMessage());
        }

        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_lines', 0);
    }

    public function test_same_idempotency_key_posts_only_once(): void
    {
        $cash = Account::where('code', '1000')->firstOrFail();
        $sales = Account::where('code', '4000')->firstOrFail();

        $payload = [
            'description' => 'Idempotent sale',
            'idempotency_key' => 'sale-123',
            'lines' => [
                ['account_id' => $cash->id, 'debit' => '50.0000'],
                ['account_id' => $sales->id, 'credit' => '50.0000'],
            ],
        ];

        $first = app(JournalPoster::class)->post($payload);
        $second = app(JournalPoster::class)->post($payload);

        $this->assertEquals($first->id, $second->id);
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_reversal_creates_opposite_entry(): void
    {
        $cash = Account::where('code', '1000')->firstOrFail();
        $sales = Account::where('code', '4000')->firstOrFail();

        $entry = app(JournalPoster::class)->post([
            'description' => 'Original',
            'lines' => [
                ['account_id' => $cash->id, 'debit' => '25.0000'],
                ['account_id' => $sales->id, 'credit' => '25.0000'],
            ],
        ]);

        $reversal = app(JournalPoster::class)->reverse($entry, 'Test reversal');

        $this->assertEquals('reversed', $entry->fresh()->status);
        $this->assertEquals('25.0000', $reversal->lines[0]->credit);
        $this->assertEquals('25.0000', $reversal->lines[1]->debit);
    }
}
