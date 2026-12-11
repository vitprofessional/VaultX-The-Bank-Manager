<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BankCapital;
use App\Models\BankEmployee;
use App\Models\DayClosing;
use App\Models\DebitCredit;
use App\Support\CurrentEmployee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * নিরাপত্তা ও হিসাবের মূল নিয়মগুলোর টেস্ট।
 * phpunit.xml-এ sqlite :memory: সেট করা — আসল MySQL ডাটাবেসে হাত দেয় না।
 * চালাতে: php artisan test
 */
class BankManagerSecurityTest extends TestCase
{
    use RefreshDatabase;

    private BankEmployee $super;
    private BankEmployee $cashier1;
    private BankEmployee $cashier2;
    private BankEmployee $manager;

    protected function setUp(): void
    {
        parent::setUp();
        CurrentEmployee::forget();

        $this->super = $this->makeEmployee('super', 1);
        $this->cashier1 = $this->makeEmployee('cash1', 4, $this->super->id);
        $this->cashier2 = $this->makeEmployee('cash2', 4, $this->super->id);
        $this->manager = $this->makeEmployee('mgr', 3, $this->super->id);
    }

    private function makeEmployee(string $loginId, int $type, $creator = null): BankEmployee
    {
        $e = new BankEmployee();
        $e->name = ucfirst($loginId);
        $e->email = $loginId . '@example.com';
        $e->employeeId = $loginId;
        $e->password = Hash::make('secret123');
        $e->profileType = $type;
        $e->creator = $creator;
        $e->save();

        return $e;
    }

    private function as(BankEmployee $e): self
    {
        CurrentEmployee::forget();
        $this->flushSession();
        $key = CurrentEmployee::SESSION_KEYS[(int) $e->profileType];

        return $this->withSession([$key => $e->id]);
    }

    public function test_public_registration_is_closed_when_users_exist(): void
    {
        $this->post('/register/calculas', [
            'employeeName' => 'Hacker', 'employeeMail' => 'h@x.com', 'loginId' => 'hacker', 'loginPass' => 'hacker123',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('bank_employees', ['employeeId' => 'hacker']);
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/confirm', ['loginId' => 'cash1', 'loginPass' => 'wrong']);
        }

        $this->post('/login/confirm', ['loginId' => 'cash1', 'loginPass' => 'secret123'])
            ->assertSessionHas('error');
        $this->assertFalse(session()->has('cashier'));
    }

    public function test_successful_login_sets_role_session(): void
    {
        $this->post('/login/confirm', ['loginId' => 'cash1', 'loginPass' => 'secret123'])
            ->assertRedirect(route('home'));
        $this->assertEquals($this->cashier1->id, session('cashier'));
    }

    public function test_manager_cannot_create_super_admin_or_escalate(): void
    {
        $this->as($this->manager)->post('/server/employee/create', [
            'employeeName' => 'X', 'employeeMail' => 'x@x.com', 'loginId' => 'xx', 'loginPass' => 'secret123', 'profileType' => 1,
        ])->assertSessionHasErrors('profileType');

        $this->as($this->manager)->post('/server/employee/create', [
            'profileId' => $this->manager->id, 'employeeName' => 'Mgr', 'employeeMail' => 'm@x.com', 'loginId' => 'mgr', 'profileType' => 4,
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('bank_employees', ['employeeId' => 'xx']);
        $this->assertEquals(3, (int) $this->manager->fresh()->profileType);
    }

    public function test_manager_can_create_cashier(): void
    {
        $this->as($this->manager)->post('/server/employee/create', [
            'employeeName' => 'New Cash', 'employeeMail' => 'n@x.com', 'loginId' => 'newcash', 'loginPass' => 'secret123', 'profileType' => 4,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('bank_employees', ['employeeId' => 'newcash', 'creator' => $this->manager->id]);
    }

    public function test_manager_cannot_deactivate_super_admin(): void
    {
        $this->as($this->manager)->post('/employee/toggle/' . $this->super->id)->assertSessionHas('error');
        $this->assertTrue($this->super->fresh()->isActive());
    }

    public function test_deletes_no_longer_work_with_get(): void
    {
        $dc = DebitCredit::create(['amount' => 100, 'txnType' => 'Debit', 'employee_id' => $this->cashier1->id]);
        $this->as($this->cashier1)->get('/delDCdata/' . $dc->id)->assertStatus(405);
        $this->assertNotNull($dc->fresh());
    }

    public function test_cashier_cannot_touch_other_cashiers_records(): void
    {
        $dc = DebitCredit::create(['amount' => 100, 'txnType' => 'Debit', 'employee_id' => $this->cashier2->id]);

        $this->as($this->cashier1)->post('/delDCdata/' . $dc->id)->assertSessionHas('error');
        $this->as($this->cashier1)->post('/saveDebitCredit', ['dcId' => $dc->id, 'amount' => 999, 'txnType' => 'Credit'])
            ->assertSessionHas('error');

        $this->assertEquals(100, (float) $dc->fresh()->amount);
    }

    public function test_cashier_cannot_post_entry_in_another_cashiers_name(): void
    {
        $this->as($this->cashier1)->post('/saveDebitCredit', [
            'amount' => 500, 'txnType' => 'Credit', 'note' => 'test', 'employeeId' => $this->cashier2->id,
        ]);

        $this->assertDatabaseHas('debit_credits', ['employee_id' => $this->cashier1->id, 'details' => 'test']);
        $this->assertDatabaseMissing('debit_credits', ['employee_id' => $this->cashier2->id]);
    }

    public function test_amount_validation(): void
    {
        $this->as($this->cashier1)->post('/saveDebitCredit', ['amount' => -50, 'txnType' => 'Credit'])
            ->assertSessionHasErrors('amount');
        $this->as($this->cashier1)->post('/saveDebitCredit', ['amount' => 50, 'txnType' => 'Hack'])
            ->assertSessionHasErrors('txnType');
    }

    public function test_only_one_opening_record_per_day(): void
    {
        $this->as($this->cashier1)->post('/home/saveCalculas', ['liquid' => 1000, 'handCash' => 500]);
        $this->as($this->cashier1)->post('/home/saveCalculas', ['liquid' => 2000, 'handCash' => 500])
            ->assertSessionHas('error');

        $this->assertEquals(1, BankCapital::where('employee_id', $this->cashier1->id)->count());
    }

    public function test_cashier_cannot_edit_previous_day(): void
    {
        $dc = DebitCredit::create(['amount' => 100, 'txnType' => 'Debit', 'employee_id' => $this->cashier1->id]);
        $dc->created_at = now()->subDay();
        $dc->save();

        $this->as($this->cashier1)->post('/delDCdata/' . $dc->id)->assertSessionHas('error');
        $this->assertNotNull($dc->fresh());
    }

    public function test_day_close_locks_entries_and_super_admin_can_reopen(): void
    {
        $capital = BankCapital::create(['ob' => 100000, 'cb' => 50000, 'lastBalance' => 120000, 'employee_id' => $this->cashier1->id]);
        DebitCredit::create(['amount' => 20000, 'txnType' => 'Credit', 'employee_id' => $this->cashier1->id]);
        $dc = DebitCredit::create(['amount' => 5000, 'txnType' => 'Debit', 'employee_id' => $this->cashier1->id]);
        $today = now()->toDateString();

        // ক্যাশ গোনা ছাড়া ক্লোজ হবে না
        $this->as($this->cashier1)->post('/day-close', ['employeeId' => $this->cashier1->id, 'closeDate' => $today])
            ->assertSessionHasErrors('countedCash');
        $this->assertEquals(0, DayClosing::count());

        $this->as($this->cashier1)->post('/day-close', ['employeeId' => $this->cashier1->id, 'closeDate' => $today, 'countedCash' => 45000])
            ->assertSessionHas('success');

        $closing = DayClosing::first();
        $this->assertEquals(165000, (float) $closing->final_amount);  // 100000+50000+20000-5000
        $this->assertEquals(45000, (float) $closing->eod_cash);       // 165000-120000
        $this->assertEquals(45000, (float) $closing->counted_cash);
        $this->assertEquals(0, (float) $closing->cash_difference);

        // লক: নতুন এন্ট্রি, এডিট, ডিলিট — সব বন্ধ
        $this->as($this->cashier1)->post('/saveDebitCredit', ['amount' => 10, 'txnType' => 'Credit'])->assertSessionHas('error');
        $this->as($this->cashier1)->post('/delDCdata/' . $dc->id)->assertSessionHas('error');
        $this->as($this->super)->post('/home/updateCalculas', ['capitalId' => $capital->id, 'liquid' => 1, 'handCash' => 1, 'lastBalance' => 1])
            ->assertSessionHas('error');

        // ক্যাশিয়ার রিওপেন করতে পারে না
        $this->as($this->cashier1)->post('/day-close/reopen', ['employeeId' => $this->cashier1->id, 'closeDate' => $today, 'reason' => 'x'])
            ->assertSessionHas('error');
        $this->assertEquals(1, DayClosing::count());

        // সুপার অ্যাডমিন রিওপেন করতে পারে
        $this->as($this->super)->post('/day-close/reopen', ['employeeId' => $this->cashier1->id, 'closeDate' => $today, 'reason' => 'ভুল সংশোধন'])
            ->assertSessionHas('success');
        $this->assertEquals(0, DayClosing::count());

        $this->as($this->cashier1)->post('/delDCdata/' . $dc->id)->assertSessionHas('success');
        $this->assertNull($dc->fresh());

        $this->assertTrue(AuditLog::where('action', 'day.reopen')->where('description', 'ভুল সংশোধন')->exists());
        $this->assertTrue(AuditLog::where('action', 'debit_credit.delete')->exists());
    }

    public function test_cash_shortage_needs_reason_and_is_recorded(): void
    {
        BankCapital::create(['ob' => 100000, 'cb' => 50000, 'lastBalance' => 120000, 'employee_id' => $this->cashier1->id]);
        $today = now()->toDateString();

        // হিসাব অনুযায়ী ক্যাশ 30000; গোনা 29500 → 500 শর্ট, কারণ ছাড়া হবে না
        $this->as($this->cashier1)->post('/day-close', ['employeeId' => $this->cashier1->id, 'closeDate' => $today, 'countedCash' => 29500])
            ->assertSessionHasErrors('differenceNote');
        $this->assertEquals(0, DayClosing::count());

        $this->as($this->cashier1)->post('/day-close', [
            'employeeId' => $this->cashier1->id, 'closeDate' => $today, 'countedCash' => 29500, 'differenceNote' => 'খুচরা কম',
        ])->assertSessionHas('success');

        $closing = DayClosing::first();
        $this->assertEquals(-500, (float) $closing->cash_difference);
        $this->assertEquals('খুচরা কম', $closing->difference_note);

        $this->as($this->cashier1)->get('/generateReport')->assertOk()->assertSee('শর্ট');

        // পরের দিনের ওপেনিং ক্যাশ গোনা টাকা থেকে আসবে
        $this->travel(1)->days();
        $this->as($this->cashier1)->get('/cash')->assertOk()->assertSee('value="29500"', false);
    }

    public function test_day_close_requires_eod_balance(): void
    {
        BankCapital::create(['ob' => 1000, 'cb' => 500, 'employee_id' => $this->cashier1->id]);

        $this->as($this->cashier1)->post('/day-close', ['employeeId' => $this->cashier1->id, 'closeDate' => now()->toDateString(), 'countedCash' => 0])
            ->assertSessionHas('error');
        $this->assertEquals(0, DayClosing::count());
    }

    public function test_pages_render(): void
    {
        BankCapital::create(['ob' => 1000, 'cb' => 500, 'lastBalance' => 900, 'employee_id' => $this->cashier1->id]);
        DebitCredit::create(['amount' => 100, 'txnType' => 'Debit', 'details' => 'x', 'employee_id' => $this->cashier1->id]);

        $this->as($this->cashier1)->get('/home')->assertOk()->assertSee('দ্রুত যান')->assertSee('৳ 1,000', false);
        $this->as($this->super)->get('/home')->assertOk()->assertSee('অডিট লগ');
        $this->as($this->manager)->get('/home')->assertOk()->assertDontSee('অডিট লগ');
        $this->as($this->cashier1)->get('/cash')->assertOk();
        $this->as($this->super)->get('/cash?cashierId=' . $this->cashier1->id)->assertOk();
        $this->as($this->cashier1)->get('/module/cash')->assertOk()->assertSee('জমা ও উত্তোলন');
        $this->as($this->cashier1)->get('/module/staff')->assertRedirect(route('home'));
        $this->as($this->super)->get('/module/admin')->assertOk();
        $this->as($this->cashier1)->get('/debit-credit')->assertOk();
        $this->as($this->cashier1)->get('/generateReport')->assertOk()->assertSee('দিন ক্লোজ করুন');
        $this->as($this->cashier1)->post('/generateReport/getData', ['reportDate' => now()->toDateString()])
            ->assertOk()->assertSee('দিন ক্লোজ করুন');
        $this->as($this->super)->get('/generateReport?cashierId=' . $this->cashier1->id . '&date=' . now()->toDateString())
            ->assertOk()->assertSee('দিন ক্লোজ করুন');
        $this->as($this->super)->get('/audit-log')->assertOk();
        $this->as($this->cashier1)->get('/audit-log')->assertRedirect(route('home'));
        $this->as($this->super)->get('/employee/list')->assertOk();
        $this->as($this->super)->get('/server/employee')->assertOk();
        $this->as($this->super)->get('/server/configuration')->assertOk();
        $this->as($this->super)->get('/account/list')->assertOk();
        $this->as($this->super)->get('/account-create')->assertOk();
        $this->as($this->cashier1)->get('/server/user/profile')->assertOk();
        $this->flushSession();
        CurrentEmployee::forget();
        $this->get('/')->assertOk();
    }

    public function test_opening_is_suggested_from_previous_day(): void
    {
        $prev = BankCapital::create(['ob' => 100000, 'cb' => 50000, 'lastBalance' => 120000, 'employee_id' => $this->cashier1->id]);
        $prev->created_at = now()->subDay();
        $prev->save();
        $c = DebitCredit::create(['amount' => 20000, 'txnType' => 'Credit', 'employee_id' => $this->cashier1->id]);
        $c->created_at = now()->subDay();
        $c->save();

        $this->as($this->cashier1)->get('/cash')
            ->assertOk()
            ->assertSee('value="120000"', false)
            ->assertSee('value="50000"', false);   // 100000+50000+20000-120000
    }

    public function test_account_update_keeps_original_owner(): void
    {
        $this->as($this->cashier1)->post('/save-account', [
            'acName' => 'Karim', 'acNo' => '12-34', 'acType' => 'Savings', 'acMobile' => '017', 'acFinger' => 'L1',
        ])->assertSessionHasErrors('acNo');

        $this->as($this->cashier1)->post('/save-account', [
            'acName' => 'Karim', 'acNo' => '1234567890', 'acType' => 'Savings', 'acMobile' => '017', 'acFinger' => 'L1',
        ])->assertSessionHas('success');

        $ac = \App\Models\AccountList::first();
        $this->as($this->cashier1)->get('/account/view/' . $ac->id)->assertOk()->assertSee('কার্ড প্রিন্ট');
        $this->as($this->cashier1)->get('/account/edit/' . $ac->id)->assertOk()->assertSee('পরিবর্তন সংরক্ষণ');
        $this->as($this->cashier2)->get('/account/list')->assertOk()->assertSee('Karim')->assertDontSee('/account/edit/' . $ac->id);
        $this->assertEquals($this->cashier1->id, (int) $ac->employee_id);

        $this->as($this->cashier2)->post('/update-account', [
            'acId' => $ac->id, 'acName' => 'Changed', 'acNo' => '1234567890', 'acType' => 'Savings',
        ])->assertSessionHas('error');

        $this->as($this->super)->post('/update-account', [
            'acId' => $ac->id, 'acName' => 'Karim Uddin', 'acNo' => '1234567890', 'acType' => 'Savings', 'employeeId' => $this->cashier2->id,
        ])->assertSessionHas('success');

        $this->assertEquals('Karim Uddin', $ac->fresh()->acName);
        $this->assertEquals($this->cashier1->id, (int) $ac->fresh()->employee_id);
    }

    private function dpsPayload(array $over = []): array
    {
        return array_merge([
            'customerName' => 'রোকেয়া খাতুন', 'customerMobile' => '01712345678', 'savingsAcNo' => '1471100099911',
            'dpsNumber' => '1471600012345', 'monthlyAmount' => '1,000', 'termMonths' => 60,
            'openDate' => now()->subMonths(2)->toDateString(), 'firstMonth' => '2025-03', 'installmentDay' => 10,
            'finger' => 'R1',
        ], $over);
    }

    public function test_dps_open_list_card_and_edit_permissions(): void
    {
        $this->as($this->cashier1)->post('/dps/save', $this->dpsPayload(['dpsNumber' => '1471-60']))
            ->assertSessionHasErrors('dpsNumber');

        $this->as($this->cashier1)->post('/dps/save', $this->dpsPayload())->assertRedirect();
        $dps = \App\Models\DpsAccount::first();
        $this->assertNotNull($dps);
        $this->assertSame('2030-03-10', $dps->maturity_date->toDateString());
        $this->assertEquals(1000, (float) $dps->monthly_amount);

        // একই নম্বর দুবার নয়
        $this->as($this->cashier2)->post('/dps/save', $this->dpsPayload())->assertSessionHasErrors('dpsNumber');

        $this->as($this->cashier1)->get('/dps')->assertOk()->assertSee('রোকেয়া খাতুন')->assertSee('147 160 0012345');
        $this->as($this->cashier1)->get('/dps/' . $dps->id)->assertOk()->assertSee('DPS DETAILS CARD')->assertSee('ডিপিএস বন্ধ করা');
        $this->as($this->cashier1)->get('/dps/create')->assertOk();
        $this->as($this->cashier1)->get('/dps/maturity')->assertOk();
        $this->as($this->cashier1)->get('/dps/maturity?tab=closed')->assertOk();

        // অন্য ক্যাশিয়ার পরিবর্তন করতে পারবেন না
        $this->as($this->cashier2)->get('/dps/' . $dps->id . '/edit')->assertRedirect('/dps/' . $dps->id);
        $this->as($this->cashier2)->post('/dps/update', $this->dpsPayload(['dpsId' => $dps->id, 'customerName' => 'X']))->assertSessionHas('error');
        $this->assertSame('রোকেয়া খাতুন', $dps->fresh()->customer_name);

        $this->as($this->cashier1)->post('/dps/update', $this->dpsPayload(['dpsId' => $dps->id, 'termMonths' => 36]))->assertRedirect('/dps/' . $dps->id);
        $this->assertSame('2028-03-10', $dps->fresh()->maturity_date->toDateString());
    }

    public function test_dps_close_with_cash_payout_hits_cash_book_and_reopen_reverts(): void
    {
        $this->as($this->cashier1)->post('/dps/save', $this->dpsPayload());
        $dps = \App\Models\DpsAccount::first();

        // নগদে দিলে টাকার অঙ্ক আবশ্যক
        $this->as($this->cashier1)->post('/dps/' . $dps->id . '/close', ['closeStatus' => 'matured', 'closedOn' => now()->toDateString(), 'paidInCash' => 1])
            ->assertSessionHasErrors('payoutAmount');

        $this->as($this->cashier1)->post('/dps/' . $dps->id . '/close', [
            'closeStatus' => 'matured', 'closedOn' => now()->toDateString(), 'paidInCash' => 1, 'payoutAmount' => 65000,
        ])->assertSessionHas('success');

        $dps->refresh();
        $this->assertSame('matured', $dps->status);
        $entry = DebitCredit::find($dps->cash_entry_id);
        $this->assertNotNull($entry);
        $this->assertSame('Debit', $entry->txnType);
        $this->assertEquals(65000, (float) $entry->amount);
        $this->assertSame((int) $this->cashier1->id, (int) $entry->employee_id);

        // বন্ধ ডিপিএস ক্যাশিয়ার আর বদলাতে বা মুছতে পারবেন না
        $this->as($this->cashier1)->get('/dps/' . $dps->id . '/edit')->assertRedirect();
        $this->as($this->cashier1)->post('/dps/' . $dps->id . '/delete')->assertSessionHas('error');
        $this->as($this->cashier1)->post('/dps/' . $dps->id . '/reopen')->assertSessionHas('error');

        $this->as($this->super)->post('/dps/' . $dps->id . '/reopen')->assertSessionHas('success');
        $this->assertSame('running', $dps->fresh()->status);
        $this->assertNull(DebitCredit::find($entry->id));
    }

    public function test_dps_close_without_cash_and_other_reason_needs_note(): void
    {
        $this->as($this->cashier1)->post('/dps/save', $this->dpsPayload());
        $dps = \App\Models\DpsAccount::first();

        $this->as($this->manager)->post('/dps/' . $dps->id . '/close', ['closeStatus' => 'closed', 'closedOn' => now()->toDateString()])
            ->assertSessionHasErrors('closeNote');

        // ম্যানেজার নগদ এন্ট্রি দিতে পারবেন না
        $this->as($this->manager)->post('/dps/' . $dps->id . '/close', ['closeStatus' => 'encashed', 'closedOn' => now()->toDateString(), 'paidInCash' => 1, 'payoutAmount' => 5000])
            ->assertSessionHas('error');
        $this->assertSame('running', $dps->fresh()->status);

        $this->as($this->manager)->post('/dps/' . $dps->id . '/close', ['closeStatus' => 'encashed', 'closedOn' => now()->toDateString(), 'payoutAmount' => 5000])
            ->assertSessionHas('success');
        $this->assertSame('encashed', $dps->fresh()->status);
        $this->assertNull($dps->fresh()->cash_entry_id);
        $this->assertSame(0, DebitCredit::count());
        $this->as($this->manager)->get('/dps/maturity?tab=closed')->assertOk()->assertSee('রোকেয়া খাতুন');
    }

    private function makeAccount(string $name = 'Rozina Akter'): \App\Models\AccountList
    {
        $a = new \App\Models\AccountList();
        $a->acName = $name;
        $a->acNumber = '7017344237261';
        $a->acType = 'Savings';
        $a->acMobile = '01799944205';
        $a->acFinger = 'R1';
        $a->employee_id = $this->cashier1->id;
        $a->save();

        return $a;
    }

    public function test_settings_save_form_and_office_defaults(): void
    {
        $this->as($this->super)->post('/server/configuration/save', [
            'businessName' => 'Virtual IT Professional', 'businessLocation' => 'Burichong Bazar, Cumilla',
            'outletAccountNo' => '7017 7400 59930', 'atmReceivingBranch' => 'I94', 'chequeDefaultLeaves' => 50,
            'officeStart' => '09:30', 'lateAfterMinutes' => 15, 'officeEnd' => '18:00', 'weeklyOff' => ['fri'],
            'contactHours' => '10AM–6PM', 'linkedBranch' => 'Jhawtala SME', 'branchDistrict' => 'Cumilla',
        ])->assertSessionHas('success');

        $c = \App\Models\ServerConfig::first();
        $this->assertSame('7017740059930', $c->outlet_account_no);
        $this->assertSame('fri', $c->weekly_off);
        $this->assertSame(50, (int) $c->cheque_default_leaves);

        $this->as($this->super)->post('/server/configuration/save', ['officeStart' => '10:00', 'officeEnd' => '09:00'])
            ->assertSessionHasErrors('officeEnd');
        $this->as($this->super)->get('/server/configuration')->assertOk()->assertSee('অফিস সময়');

        // কার্ডে যোগাযোগের সময় সেটিংস থেকে
        $ac = $this->makeAccount();
        $this->as($this->cashier1)->get('/account/view/' . $ac->id)->assertOk()->assertSee('10AM–6PM');
    }

    public function test_atm_form_fill_print_and_register_flow(): void
    {
        $ac = $this->makeAccount();
        $this->as($this->cashier1)->get('/account/' . $ac->id . '/forms')->assertOk()->assertSee('এটিএম কার্ড — নতুন');
        $this->as($this->cashier1)->get('/account/' . $ac->id . '/forms/atm_new')->assertOk()->assertSee('I94')->assertSee('RECEIVING BRANCH');

        $this->as($this->cashier1)->post('/account/' . $ac->id . '/forms/atm_new', ['formDate' => now()->toDateString(), 'branch' => 'I94', 'cardName' => 'রোজিনা'])
            ->assertSessionHasErrors('cardName');

        $res = $this->as($this->cashier1)->post('/account/' . $ac->id . '/forms/atm_new', ['formDate' => now()->toDateString(), 'branch' => 'I94', 'cardName' => 'rozina  akter']);
        $form = \App\Models\AccountForm::first();
        $res->assertRedirect('/forms/' . $form->id . '/print?auto=1');
        $this->assertSame('ROZINA AKTER', $form->data['cardName']);
        $this->assertSame('printed', $form->status);
        $this->as($this->cashier1)->get('/forms/' . $form->id . '/print')->assertOk()->assertSee('ATM/Debit Card Requisition Form')->assertSee('PROPRIETOR');

        // ধাপ এগোনো: পাঠানো → এসেছে → নিয়েছেন
        foreach (['sent', 'arrived', 'done'] as $st) {
            $this->as($this->cashier1)->post('/forms/' . $form->id . '/status', ['action' => 'next'])->assertSessionHas('success');
            $this->assertSame($st, $form->fresh()->status);
        }
        $this->as($this->cashier1)->post('/forms/' . $form->id . '/status', ['action' => 'next'])->assertSessionHas('error');
        $this->as($this->cashier1)->post('/forms/' . $form->id . '/status', ['action' => 'cancel'])->assertSessionHas('error');

        $this->as($this->cashier1)->get('/forms/register?state=done')->assertOk()->assertSee('Rozina Akter');
        $this->as($this->cashier1)->get('/forms/register')->assertOk();
    }

    public function test_replace_cheque_and_dormant_forms(): void
    {
        $ac = $this->makeAccount();
        $this->as($this->cashier1)->post('/account/' . $ac->id . '/forms/atm_replace', [
            'formDate' => now()->toDateString(), 'branch' => 'I94', 'cardName' => 'ROZINA AKTER', 'oldCard' => '5234 5678 9012 4214', 'reason' => 'Card damaged', 'branch' => 'B12',
        ])->assertRedirect();
        $rep = \App\Models\AccountForm::where('form_type', 'atm_replace')->first();
        $this->assertSame('5234567890124214', $rep->data['oldCard']);
        $this->assertSame('replace', $rep->data['kind']);
        $this->assertSame('B12', $rep->data['branch']);

        $this->as($this->cashier1)->post('/account/' . $ac->id . '/forms/cheque', ['formDate' => now()->toDateString(), 'leaves' => 25, 'base' => 'Burichong Sub', 'collection' => 'Burichong Sub (I94)'])->assertRedirect();
        $chq = \App\Models\AccountForm::where('form_type', 'cheque')->first();
        $this->assertSame(25, $chq->data['leaves']);
        $this->as($this->cashier1)->get('/forms/' . $chq->id . '/print')->assertOk()->assertSee('CHEQUE BOOK REQUISITION')->assertSee('কপি ২');
        $this->as($this->cashier1)->post('/forms/' . $chq->id . '/status', ['action' => 'next']);
        $this->as($this->cashier1)->post('/forms/' . $chq->id . '/status', ['action' => 'next']);
        $days = $chq->fresh()->chequeDaysLeft();
        $this->assertTrue($days >= 89 && $days <= 92);

        $this->as($this->cashier1)->post('/account/' . $ac->id . '/forms/dormant', ['formDate' => now()->toDateString()])->assertRedirect();
        $dor = \App\Models\AccountForm::where('form_type', 'dormant')->first();
        $this->as($this->cashier1)->get('/forms/' . $dor->id . '/print')->assertOk()->assertSee('Dormant একাউন্ট চালু প্রসঙ্গে');
        $this->assertSame(['printed', 'sent', 'done'], $dor->steps());
        $this->as($this->cashier1)->post('/forms/' . $dor->id . '/status', ['action' => 'cancel'])->assertSessionHas('success');
        $this->assertSame('cancelled', $dor->fresh()->status);
        $this->as($this->cashier1)->get('/account/' . $ac->id . '/forms')->assertOk()->assertSee('চেক বই রিকুইজিশন');
    }
}
