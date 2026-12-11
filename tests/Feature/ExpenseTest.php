<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BankEmployee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\BankCapital;
use App\Support\CurrentEmployee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExpenseTest extends TestCase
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

    private function cat(string $name = 'বিদ্যুৎ বিল'): ExpenseCategory
    {
        return ExpenseCategory::where('name', $name)->firstOrFail();
    }

    public function test_default_categories_seeded_and_pages_render(): void
    {
        $this->assertSame(9, ExpenseCategory::count());
        foreach (['/expenses', '/expenses/create', '/expenses/categories', '/expenses/report', '/expenses/report?month=2026-11'] as $u) {
            $this->as($this->manager)->get($u)->assertOk();
        }
    }

    public function test_cashier_cannot_access_expenses(): void
    {
        foreach (['/expenses', '/expenses/create', '/expenses/report', '/expenses/csv'] as $u) {
            $this->as($this->cashier)->get($u)->assertRedirect(route('home'));
        }
        $this->as($this->cashier)->post('/expenses/save', [])->assertRedirect(route('home'));
        $this->as($this->cashier)->post('/expenses/delete/1')->assertRedirect(route('home'));
    }

    public function test_create_validate_edit_delete_with_audit(): void
    {
        $base = ['expense_date' => now()->toDateString(), 'amount' => '1200', 'category_id' => $this->cat()->id, 'payment_method' => 'mobile', 'payee' => 'পল্লী বিদ্যুৎ', 'voucher_no' => 'ভা-২১৪'];

        $this->as($this->manager)->post('/expenses/save', array_merge($base, ['amount' => '0']))->assertSessionHasErrors('amount');
        $this->as($this->manager)->post('/expenses/save', array_merge($base, ['expense_date' => now()->addDay()->toDateString()]))->assertSessionHasErrors('expense_date');
        $this->as($this->manager)->post('/expenses/save', array_merge($base, ['payment_method' => 'bkash']))->assertSessionHasErrors('payment_method');

        $this->as($this->manager)->post('/expenses/save', $base)->assertRedirect('/expenses');
        $e = Expense::first();
        $this->assertSame($this->manager->id, (int) $e->created_by);
        $this->assertEquals(1200, (float) $e->amount);
        $this->assertDatabaseHas('audit_logs', ['action' => 'expense.create']);

        $this->as($this->super)->post('/expenses/save', array_merge($base, ['expense_id' => $e->id, 'amount' => '1500']))->assertRedirect('/expenses');
        $this->assertEquals(1500, (float) $e->fresh()->amount);
        $this->assertSame($this->manager->id, (int) $e->fresh()->created_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'expense.update']);

        $this->as($this->manager)->get('/expenses')->assertOk()->assertSee('পল্লী বিদ্যুৎ')->assertSee('ভা-২১৪');
        $this->as($this->super)->post('/expenses/delete/' . $e->id)->assertSessionHas('success');
        $this->assertSoftDeleted('expenses', ['id' => $e->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'expense.delete']);
    }

    public function test_expense_does_not_touch_cash_book(): void
    {
        $before = BankCapital::count();
        $this->as($this->manager)->post('/expenses/save', ['expense_date' => now()->toDateString(), 'amount' => '500', 'category_id' => $this->cat()->id, 'payment_method' => 'cash'])->assertRedirect('/expenses');
        $this->assertSame($before, BankCapital::count());
    }

    public function test_receipt_upload_and_removal(): void
    {
        $f = UploadedFile::fake()->image('r.jpg', 200, 200);
        $this->as($this->manager)->post('/expenses/save', ['expense_date' => now()->toDateString(), 'amount' => '80', 'category_id' => $this->cat('চা-নাস্তা')->id, 'payment_method' => 'cash', 'receipt' => $f])->assertRedirect('/expenses');
        $e = Expense::first();
        $this->assertStringStartsWith('upload/expenses/', $e->receipt_path);
        $this->assertFileExists(public_path($e->receipt_path));
        $path = public_path($e->receipt_path);

        $this->as($this->manager)->post('/expenses/save', ['expense_id' => $e->id, 'expense_date' => now()->toDateString(), 'amount' => '80', 'category_id' => $e->category_id, 'payment_method' => 'cash', 'remove_receipt' => 1])->assertRedirect('/expenses');
        $this->assertNull($e->fresh()->receipt_path);
        $this->assertFileDoesNotExist($path);

        $bad = UploadedFile::fake()->create('x.pdf', 10, 'application/pdf');
        $this->as($this->manager)->post('/expenses/save', ['expense_date' => now()->toDateString(), 'amount' => '80', 'category_id' => $e->category_id, 'payment_method' => 'cash', 'receipt' => $bad])->assertSessionHasErrors('receipt');
    }

    public function test_categories_add_rename_toggle_and_system_protected(): void
    {
        $this->as($this->manager)->post('/expenses/categories/save', ['name' => 'পানি বিল'])->assertSessionHas('success');
        $new = ExpenseCategory::where('name', 'পানি বিল')->first();
        $this->as($this->manager)->post('/expenses/categories/save', ['name' => 'পানি বিল'])->assertSessionHas('error');
        $this->as($this->manager)->post('/expenses/categories/save', ['category_id' => $new->id, 'name' => 'ওয়াসা বিল'])->assertSessionHas('success');
        $this->assertSame('ওয়াসা বিল', $new->fresh()->name);

        $this->as($this->manager)->post('/expenses/categories/toggle/' . $new->id)->assertSessionHas('success');
        $this->assertFalse($new->fresh()->is_active);
        $this->as($this->manager)->post('/expenses/save', ['expense_date' => now()->toDateString(), 'amount' => '10', 'category_id' => $new->id, 'payment_method' => 'cash'])->assertSessionHas('error');

        $sys = $this->cat('বেতন');
        $this->as($this->manager)->post('/expenses/categories/toggle/' . $sys->id)->assertSessionHas('error');
        $this->assertTrue($sys->fresh()->is_active);
    }

    public function test_filters_report_and_csv(): void
    {
        $mk = fn ($d, $amt, $cat, $m, $payee) => Expense::create(['expense_date' => $d, 'amount' => $amt, 'category_id' => $this->cat($cat)->id, 'payment_method' => $m, 'payee' => $payee, 'created_by' => $this->super->id]);
        $mk(now()->toDateString(), 1000, 'বিদ্যুৎ বিল', 'mobile', 'পল্লী');
        $mk(now()->toDateString(), 200, 'চা-নাস্তা', 'cash', '=cmd');
        $mk(now()->subYear()->toDateString(), 999, 'যাতায়াত', 'cash', 'পুরোনো');

        $this->as($this->manager)->get('/expenses?category=' . $this->cat()->id)->assertOk()->assertSee('পল্লী')->assertDontSee('=cmd');
        $this->as($this->manager)->get('/expenses?method_filter=cash')->assertOk()->assertSee('=cmd')->assertDontSee('পল্লী');
        $this->as($this->manager)->get('/expenses?q=পল্লী')->assertOk()->assertDontSee('=cmd');
        $this->as($this->manager)->get('/expenses')->assertOk()->assertDontSee('পুরোনো');

        $this->as($this->manager)->get('/expenses/report')->assertOk()->assertSee('১,২০০');
        $csv = $this->as($this->manager)->get('/expenses/csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=cmd", $csv);
        $this->assertStringNotContainsString('পুরোনো', $csv);

        $this->as($this->super)->get('/audit-log?module=expense')->assertOk();
    }
}
