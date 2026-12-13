<?php

namespace Tests\Feature;

use App\Models\AccountList;
use App\Models\AuditLog;
use App\Models\BankEmployee;
use App\Models\DpsAccount;
use App\Models\Remittance;
use App\Models\ServiceRequest;
use App\Support\CurrentEmployee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeskTest extends TestCase
{
    use RefreshDatabase;

    private BankEmployee $super;
    private BankEmployee $manager;
    private BankEmployee $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        CurrentEmployee::forget();
        $this->super = $this->emp('super', 1);
        $this->manager = $this->emp('mgr', 3);
        $this->cashier = $this->emp('cash', 4);
    }

    private function emp(string $id, int $type): BankEmployee
    {
        $e = new BankEmployee();
        $e->name = ucfirst($id); $e->email = ''; $e->employeeId = $id; $e->password = Hash::make('secret123'); $e->profileType = $type;
        $e->save();

        return $e;
    }

    private function as(BankEmployee $e): self
    {
        CurrentEmployee::forget();
        $this->flushSession();

        return $this->withSession([CurrentEmployee::SESSION_KEYS[(int) $e->profileType] => $e->id]);
    }

    private function account(string $name = 'Rozina Akter', string $no = '1234567890123'): AccountList
    {
        $a = new AccountList();
        $a->acName = $name; $a->acNumber = $no; $a->acMobile = '01711000000'; $a->acType = 'savings'; $a->acStatus = 'active';
        $a->save();

        return $a;
    }

    private function dps(AccountList $a, string $no = 'DPS-1', string $status = 'running'): DpsAccount
    {
        return DpsAccount::forceCreate([
            'account_list_id' => $a->id, 'customer_name' => $a->acName, 'savings_ac_no' => $a->acNumber, 'dps_number' => $no,
            'monthly_amount' => 1000, 'term_months' => 60, 'open_date' => '2026-01-01', 'first_installment_month' => '2026-01-01',
            'maturity_date' => '2031-01-01', 'status' => $status,
        ]);
    }

    private function remitData(array $o = []): array
    {
        return array_merge(['receiver_name' => 'Md Karim', 'receiver_mobile' => '01800000000', 'id_type' => 'nid', 'id_number' => '1990123456789', 'reference_no' => 'PIN998877', 'amount' => '73,000', 'form_date' => now()->toDateString(), 'status' => 'printed'], $o);
    }

    public function test_pages_render_for_admin_and_cashier_forms_open(): void
    {
        $a = $this->account();
        foreach (['/service-desk', '/service-desk/service/new', '/service-desk/service/new?account=' . $a->id, '/service-desk/remittance/new', '/service-desk/register', '/service-desk/register?tab=service'] as $u) {
            $this->as($this->manager)->get($u)->assertOk();
        }
        foreach (['/service-desk', '/service-desk/service/new', '/service-desk/remittance/new'] as $u) {
            $this->as($this->cashier)->get($u)->assertOk();
        }
    }

    public function test_cashier_can_view_register_but_not_change_or_export(): void
    {
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData())->assertRedirect();
        $r = Remittance::first();
        $this->as($this->cashier)->get('/service-desk/register')->assertOk()->assertSee('Md Karim')->assertDontSee('1990123456789')->assertDontSee('PIN998877')->assertDontSee('/status');
        $this->as($this->cashier)->get('/service-desk/register?tab=service')->assertOk();
        $this->as($this->cashier)->get('/service-desk/register?q=1990123456789')->assertOk()->assertDontSee('Md Karim');
        $this->as($this->manager)->get('/service-desk/register')->assertSee('1990123456789');
        $this->as($this->cashier)->get('/service-desk/register/csv')->assertRedirect();
        $this->as($this->cashier)->post('/service-desk/remittance/' . $r->id . '/status', ['action' => 'paid'])->assertRedirect();
        $this->assertSame('printed', $r->fresh()->status);
    }

    public function test_cashier_can_create_and_print(): void
    {
        $this->as($this->cashier)->post('/service-desk/remittance', $this->remitData())->assertRedirect();
        $r = Remittance::firstOrFail();
        $this->as($this->cashier)->get('/service-desk/remittance/' . $r->id . '/print')->assertOk()->assertSee('Customer Payment Request Form')->assertSee('Seventy Three Thousand Taka Only');
    }

    public function test_remittance_validation_and_amount_commas(): void
    {
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData(['amount' => '0']))->assertSessionHasErrors('amount');
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData(['receiver_name' => '']))->assertSessionHasErrors('receiver_name');
        $this->assertSame(0, Remittance::count());
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData(['status' => 'paid']))->assertRedirect();
        $r = Remittance::first();
        $this->assertEquals(73000, (float) $r->amount);
        $this->assertNotNull($r->paid_at);
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData(['status' => 'hold']))->assertRedirect();
        $this->assertNotNull(Remittance::where('status', 'hold')->first()->hold_at);
    }

    public function test_remittance_status_transitions_and_audit_masking(): void
    {
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData())->assertRedirect();
        $r = Remittance::first();
        $log = AuditLog::where('action', 'remittance.create')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('1990123456789', json_encode($log->getAttributes()));
        $this->assertStringNotContainsString('PIN998877', json_encode($log->getAttributes()));

        $this->as($this->manager)->post("/service-desk/remittance/{$r->id}/status", ['action' => 'hold'])->assertRedirect();
        $this->assertSame('hold', $r->fresh()->status);
        $this->as($this->manager)->post("/service-desk/remittance/{$r->id}/status", ['action' => 'paid'])->assertRedirect();
        $this->assertSame('paid', $r->fresh()->status);
        $this->as($this->manager)->post("/service-desk/remittance/{$r->id}/status", ['action' => 'cancel'])->assertRedirect();
        $this->assertSame('paid', $r->fresh()->status, 'পরিশোধিত বাতিল হয় না');
        $this->assertSame(2, AuditLog::where('action', 'remittance.status')->count());
    }

    public function test_service_request_requires_account_and_service(): void
    {
        $a = $this->account();
        $d = ['account_list_id' => $a->id, 'services' => ['finger'], 'attachments' => ['customer_copy'], 'form_date' => now()->toDateString()];
        $this->as($this->manager)->post('/service-desk/service', array_merge($d, ['services' => []]))->assertSessionHasErrors('services');
        $this->as($this->manager)->post('/service-desk/service', array_merge($d, ['account_list_id' => 9999]))->assertSessionHasErrors('account_list_id');
        $this->as($this->manager)->post('/service-desk/service', array_merge($d, ['services' => ['bogus']]))->assertSessionHasErrors();
        $this->assertSame(0, ServiceRequest::count());
        $this->as($this->cashier)->post('/service-desk/service', $d)->assertRedirect();
        $s = ServiceRequest::firstOrFail();
        $this->assertSame('Rozina Akter', $s->customer_name);
        $this->assertSame('printed', $s->status);
        $this->assertSame(['customer_copy'], $s->attachments);
        $this->as($this->cashier)->get('/service-desk/service/' . $s->id . '/print')->assertOk()->assertSee('Rozina Akter')->assertSee('টিপি পরিবর্তন/সংযোজন');
    }

    public function test_dps_close_rules(): void
    {
        $a = $this->account(); $b = $this->account('Other Person', '9999999999999');
        $mine = $this->dps($a, 'DPS-1'); $foreign = $this->dps($b, 'DPS-2');
        $d = ['account_list_id' => $a->id, 'services' => ['dps_close'], 'form_date' => now()->toDateString()];
        $this->as($this->manager)->post('/service-desk/service', $d)->assertSessionHasErrors();
        $this->as($this->manager)->post('/service-desk/service', array_merge($d, ['dps_account_id' => $foreign->id]))->assertSessionHasErrors();
        $this->assertSame(0, ServiceRequest::count());
        $this->as($this->manager)->post('/service-desk/service', array_merge($d, ['dps_account_id' => $mine->id]))->assertRedirect();
        $this->as($this->manager)->post('/service-desk/service', array_merge($d, ['dps_text' => 'পুরনো ডিপিএস ৫০০/-']))->assertRedirect();
        $this->assertSame(2, ServiceRequest::count());
        $this->assertSame('running', $mine->fresh()->status, 'ডিপিএস রেকর্ড বদলায় না');
    }

    public function test_service_status_flow(): void
    {
        $a = $this->account();
        $this->as($this->manager)->post('/service-desk/service', ['account_list_id' => $a->id, 'services' => ['tp'], 'form_date' => now()->toDateString()]);
        $s = ServiceRequest::first();
        $this->as($this->manager)->post("/service-desk/service/{$s->id}/status", ['action' => 'next']);
        $this->assertSame('sent', $s->fresh()->status);
        $this->as($this->manager)->post("/service-desk/service/{$s->id}/status", ['action' => 'next']);
        $this->assertSame('done', $s->fresh()->status);
        $this->assertNotNull($s->fresh()->done_at);
        $this->as($this->manager)->post("/service-desk/service/{$s->id}/status", ['action' => 'cancel']);
        $this->assertSame('done', $s->fresh()->status);
    }

    public function test_account_search_json(): void
    {
        $a = $this->account(); $this->dps($a, 'DPS-7');
        $this->as($this->cashier)->getJson('/service-desk/accounts?q=Rozina')->assertOk()->assertJsonFragment(['name' => 'Rozina Akter']);
        $this->as($this->cashier)->getJson('/service-desk/accounts?q=R')->assertOk()->assertExactJson([]);
        $this->as($this->cashier)->getJson('/service-desk/accounts?q=Rozina')->assertJsonPath('0.dps.0.id', DpsAccount::first()->id);
    }

    public function test_register_filters_and_csv_injection_safe(): void
    {
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData(['receiver_name' => '=HYPERLINK("x")', 'amount' => '500']));
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData(['receiver_name' => 'Nasir', 'amount' => '1500', 'status' => 'hold']));
        $this->assertSame(2, Remittance::count());
        $this->assertSame('hold', Remittance::where('receiver_name', 'Nasir')->value('status'));
        $this->as($this->manager)->get('/service-desk/register?status=hold')->assertOk()->assertSee('Nasir')->assertDontSee('HYPERLINK');
        $this->as($this->manager)->get('/service-desk/register?q=Nasir')->assertOk()->assertSee('Nasir');
        $res = $this->as($this->manager)->get('/service-desk/register/csv');
        $res->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_no_effect_on_cash_book(): void
    {
        $tables = collect(DB::select("select name from sqlite_master where type='table'"))->pluck('name');
        $before = $tables->contains('cash_entries') ? DB::table('cash_entries')->count() : 0;
        $this->as($this->manager)->post('/service-desk/remittance', $this->remitData(['status' => 'paid']));
        $after = $tables->contains('cash_entries') ? DB::table('cash_entries')->count() : 0;
        $this->assertSame($before, $after);
    }
}
