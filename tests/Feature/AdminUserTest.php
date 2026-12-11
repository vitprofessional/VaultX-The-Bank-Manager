<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BankEmployee;
use App\Support\CurrentEmployee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private BankEmployee $super;
    private BankEmployee $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        CurrentEmployee::forget();
        $this->super = $this->emp('super', 1);
        $this->cashier = $this->emp('cash', 4, $this->super->id);
    }

    private function emp(string $id, int $type, $creator = null): BankEmployee
    {
        $e = new BankEmployee();
        $e->name = ucfirst($id);
        $e->email = $id . '@example.com';
        $e->employeeId = $id;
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

        return $this->withSession([CurrentEmployee::SESSION_KEYS[(int) $e->profileType] => $e->id, 'session_version' => (int) $e->session_version]);
    }

    public function test_pages_render(): void
    {
        $this->as($this->super)->get('/employee/list')->assertOk()->assertSee('অ্যাডমিন ইউজার');
        $this->as($this->super)->get('/employee/create')->assertOk();
        $this->as($this->super)->get('/employee/edit/' . $this->cashier->id)->assertOk()->assertSee('cash');
        $this->as($this->super)->get('/audit-log')->assertOk()->assertSee('অডিট লগ');
        $this->as($this->super)->get('/server/user/profile/')->assertOk();
        $this->as($this->super)->get('/server/user/password/change/')->assertOk();
    }

    public function test_create_user_with_short_password_fails_and_valid_works(): void
    {
        $base = ['employeeName' => 'নতুন', 'loginId' => 'newone', 'profileType' => 4, 'employeeMobile' => '01711111111'];
        $this->as($this->super)->post('/register/employee', $base + ['loginPass' => 'short'])->assertSessionHasErrors('loginPass');
        $this->as($this->super)->post('/register/employee', $base + ['loginPass' => 'longenough1'])->assertRedirect('/employee/list');
        $this->assertDatabaseHas('bank_employees', ['employeeId' => 'newone', 'mobile' => '01711111111', 'is_active' => 1]);
    }

    public function test_login_id_cannot_change_on_edit(): void
    {
        $this->as($this->super)->post('/register/employee', [
            'profileId' => $this->cashier->id, 'employeeName' => 'Renamed', 'loginId' => 'hacked', 'profileType' => 4,
        ])->assertRedirect('/employee/list');
        $this->assertSame('cash', $this->cashier->fresh()->employeeId);
        $this->assertSame('Renamed', $this->cashier->fresh()->name);
    }

    public function test_deactivated_user_cannot_login_and_open_session_is_killed(): void
    {
        $this->as($this->super)->post('/employee/toggle/' . $this->cashier->id)->assertSessionHas('success');
        $this->assertFalse($this->cashier->fresh()->isActive());

        $this->flushSession();
        $this->post('/login/confirm', ['loginId' => 'cash', 'loginPass' => 'secret123'])->assertSessionHas('error');
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_blocked']);

        // পুরোনো খোলা সেশনও আর চলে না
        $this->as($this->cashier)->get('/server/user/profile/')->assertRedirect(route('calculasLogin'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'employee.deactivate']);

        $this->as($this->super)->post('/employee/toggle/' . $this->cashier->id);
        $this->assertTrue($this->cashier->fresh()->isActive());
    }

    public function test_last_super_admin_and_self_are_protected(): void
    {
        $this->as($this->super)->post('/employee/toggle/' . $this->super->id)->assertSessionHas('error');
        $this->assertTrue($this->super->fresh()->isActive());

        $admin2 = $this->emp('super2', 1, $this->super->id);
        $this->as($admin2)->post('/employee/toggle/' . $this->super->id)->assertSessionHas('success');
        // এখন super নিষ্ক্রিয়; admin2 শেষ সক্রিয় সুপার
        $this->as($this->super->fresh())->get('/employee/list')->assertRedirect(route('calculasLogin'));
        $this->as($admin2)->post('/register/employee', ['profileId' => $this->super->id, 'employeeName' => 'X', 'profileType' => 4])->assertSessionHas('success');
    }

    public function test_password_reset_shows_new_password_once_and_logs_without_it(): void
    {
        $res = $this->as($this->super)->post('/employee/reset-password/' . $this->cashier->id);
        $res->assertSessionHas('new_password');
        $pw = session('new_password.password');
        $this->assertTrue(Hash::check($pw, $this->cashier->fresh()->password));
        $this->assertStringNotContainsString($pw, json_encode(AuditLog::all()->toArray()));
        $this->assertSame(1, (int) $this->cashier->fresh()->session_version);
    }

    public function test_cashier_cannot_open_user_admin(): void
    {
        $this->as($this->cashier)->get('/employee/list')->assertRedirect(route('home'));
        $this->as($this->cashier)->post('/employee/toggle/' . $this->super->id)->assertRedirect(route('home'));
    }

    public function test_password_change_rules_and_other_sessions_end(): void
    {
        $url = '/server/user/password/save/';
        $this->as($this->cashier)->post($url, ['loginPass' => 'wrong', 'newPass' => 'newpass123', 'confirmPass' => 'newpass123'])->assertSessionHas('error');
        $this->as($this->cashier)->post($url, ['loginPass' => 'secret123', 'newPass' => 'secret123', 'confirmPass' => 'secret123'])->assertSessionHas('error');
        $this->as($this->cashier)->post($url, ['loginPass' => 'secret123', 'newPass' => 'short', 'confirmPass' => 'short'])->assertSessionHasErrors('newPass');
        $this->as($this->cashier)->post($url, ['loginPass' => 'secret123', 'newPass' => 'newpass123', 'confirmPass' => 'newpass123'])->assertRedirect('/server/user/profile/');
        $this->assertTrue(Hash::check('newpass123', $this->cashier->fresh()->password));
        // আগের সেশন-সংস্করণ নিয়ে অন্য ব্রাউজার আর ঢুকতে পারে না
        CurrentEmployee::forget();
        $this->flushSession();
        $this->withSession(['cashier' => $this->cashier->id, 'session_version' => 0])->get('/server/user/profile/')->assertRedirect(route('calculasLogin'));
    }

    public function test_audit_filters_and_csv(): void
    {
        AuditLog::create(['employee_id' => $this->super->id, 'employee_name' => 'Super', 'employee_role' => 1, 'action' => 'dps.create', 'description' => 'ডিপিএস #১৮ খোলা']);
        AuditLog::create(['employee_id' => $this->cashier->id, 'employee_name' => 'Cash', 'employee_role' => 4, 'action' => 'debit_credit.delete', 'description' => '=HYPERLINK("x")']);
        AuditLog::create(['action' => 'auth.login_failed', 'new_values' => ['loginId' => 'admin']]);

        $this->as($this->super)->get('/audit-log?module=dps')->assertOk()->assertSee('ডিপিএস #১৮')->assertDontSee('HYPERLINK');
        $this->as($this->super)->get('/audit-log?kind=failed')->assertOk()->assertSee('আইডি: admin')->assertDontSee('ডিপিএস #১৮');
        $this->as($this->super)->get('/audit-log?kind=danger')->assertOk()->assertSee('লেনদেন মোছা');
        $this->as($this->super)->get('/audit-log?q=১৮')->assertOk()->assertSee('ডিপিএস #১৮');

        $csv = $this->as($this->super)->get('/audit-log/csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->as($this->cashier)->get('/audit-log/csv')->assertRedirect();
    }
}
