<?php

namespace Tests\Feature;

use App\Models\AccountList;
use App\Models\BankEmployee;
use App\Support\CurrentEmployee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountLegacyTest extends TestCase
{
    use RefreshDatabase;

    private function login(int $type = 1, string $id = 'super'): BankEmployee
    {
        $e = new BankEmployee();
        $e->name = ucfirst($id); $e->email = ''; $e->employeeId = $id; $e->password = Hash::make('secret123'); $e->profileType = $type;
        $e->save();
        CurrentEmployee::forget();
        $this->flushSession();
        $this->withSession([CurrentEmployee::SESSION_KEYS[$type] => $e->id]);

        return $e;
    }

    private function data(array $o = []): array
    {
        return array_merge(['acName' => 'Old Customer', 'acNo' => '1234567890123', 'acType' => 'Savings', 'acMobile' => '01711000000'], $o);
    }

    public function test_legacy_account_saved_with_date_and_not_counted_as_new(): void
    {
        $this->login();
        $this->post('/save-account', $this->data(['is_legacy' => 1, 'opened_on' => '2022-05-10']))->assertRedirect();
        $a = AccountList::firstOrFail();
        $this->assertTrue($a->is_legacy);
        $this->assertSame('2022-05-10', $a->opened_on->toDateString());
        $this->get('/account/list')->assertOk()->assertSee('পুরনো অ্যাকাউন্ট');
    }

    public function test_normal_account_is_not_legacy_and_future_date_rejected(): void
    {
        $this->login();
        $this->post('/save-account', $this->data())->assertRedirect();
        $this->assertFalse(AccountList::first()->is_legacy);
        $this->post('/save-account', $this->data(['acNo' => '9999999999999', 'is_legacy' => 1, 'opened_on' => now()->addDay()->toDateString()]))->assertSessionHasErrors('opened_on');
    }

    public function test_toggle_legacy_from_list(): void
    {
        $this->login();
        $this->post('/save-account', $this->data());
        $a = AccountList::first();
        $this->post('/account/' . $a->id . '/legacy')->assertRedirect();
        $this->assertTrue($a->fresh()->is_legacy);
        $this->post('/account/' . $a->id . '/legacy')->assertRedirect();
        $this->assertFalse($a->fresh()->is_legacy);
    }

    public function test_other_cashier_cannot_toggle(): void
    {
        $owner = $this->login(1, 'super');
        $this->post('/save-account', $this->data());
        $a = AccountList::first();
        $this->login(4, 'cash');
        $this->post('/account/' . $a->id . '/legacy');
        $this->assertFalse($a->fresh()->is_legacy);
    }
}
