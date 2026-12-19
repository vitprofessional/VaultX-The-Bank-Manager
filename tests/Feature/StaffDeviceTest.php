<?php

namespace Tests\Feature;

use App\Models\StaffEmployee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffDeviceTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0 Safari/537.36';
    private const T1 = 'dv_0123456789abcdef0123456789abcdef';
    private const T2 = 'dv_fedcba9876543210fedcba9876543210';

    private function staff(string $code = 'S1', ?string $bound = null): StaffEmployee
    {
        $s = new StaffEmployee();
        $s->full_name = 'Staff ' . $code; $s->employee_code = $code; $s->status = 'active';
        $s->can_login = true; $s->login_password = Hash::make('pass12345'); $s->device_fingerprint = $bound;
        $s->device_bound_at = $bound ? now() : null;
        $s->save();

        return $s;
    }

    private function login(string $code, ?string $token, ?string $legacy = 'pc_abc', array $cookies = [])
    {
        $c = $this->withHeader('User-Agent', self::UA);
        foreach ($cookies as $k => $v) {
            $c = $c->withCookie($k, $v);
        }

        return $c->post('/staff/login', ['employee_code' => $code, 'password' => 'pass12345', 'device_token' => $token, 'device_fingerprint' => $legacy]);
    }

    public function test_first_login_binds_token_and_survives_browser_changes(): void
    {
        $s = $this->staff();
        $this->login('S1', self::T1, 'pc_before')->assertRedirect(route('staffDashboard'));
        $this->assertSame(self::T1, $s->fresh()->device_fingerprint);
        // ব্রাউজার আপডেট/জুমে পুরনো হ্যাশ বদলে গেলেও লগইন চলে
        $this->flushSession();
        $this->login('S1', self::T1, 'pc_after_update')->assertRedirect(route('staffDashboard'));
    }

    public function test_other_computer_is_rejected(): void
    {
        $this->staff('S1', self::T1);
        $this->login('S1', self::T2)->assertSessionHas('error');
        $this->assertNull(session('staffEmployee'));
    }

    public function test_cleared_storage_still_works_with_cookie(): void
    {
        $this->staff('S1', self::T1);
        // localStorage মুছে গেছে (নতুন টোকেন), কিন্তু কুকি আছে
        $this->login('S1', self::T2, 'pc_x', ['bm_device' => self::T1])->assertRedirect(route('staffDashboard'));
    }

    public function test_one_computer_one_person(): void
    {
        $this->staff('S1', self::T1);
        $this->staff('S2');
        $this->login('S2', self::T1)->assertSessionHas('error');
    }

    public function test_legacy_binding_upgrades_when_hash_matches(): void
    {
        $s = $this->staff('S1', 'pc_abc');
        $this->login('S1', self::T1, 'pc_abc')->assertRedirect(route('staffDashboard'));
        $this->assertSame(self::T1, $s->fresh()->device_fingerprint);
    }

    public function test_legacy_binding_with_changed_hash_needs_admin_reset(): void
    {
        $s = $this->staff('S1', 'pc_abc');
        $this->login('S1', self::T1, 'pc_changed')->assertSessionHas('error');
        $this->assertSame('pc_abc', $s->fresh()->device_fingerprint);
    }

    public function test_garbage_token_is_not_bound(): void
    {
        $s = $this->staff();
        $this->login('S1', 'hacker')->assertSessionHas('error');
        $this->assertNull($s->fresh()->device_fingerprint);
    }

    public function test_login_page_renders_with_token_field(): void
    {
        $this->get('/staff/login')->assertOk()->assertSee('device_token', false)->assertSee('bm_device_token', false);
        $this->withCookie('bm_device', self::T1)->get('/staff/login')->assertOk()->assertSee(self::T1, false);
    }
}
