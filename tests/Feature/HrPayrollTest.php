<?php

namespace Tests\Feature;

use App\Models\BankEmployee;
use App\Models\Payroll;
use App\Models\StaffAttendance;
use App\Models\StaffEmployee;
use App\Support\CurrentEmployee;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HrPayrollTest extends TestCase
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
        $this->manager = $this->emp('mgr', 3, $this->super->id);
        $this->cashier = $this->emp('cash', 4, $this->super->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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

        return $this->withSession([CurrentEmployee::SESSION_KEYS[(int) $e->profileType] => $e->id]);
    }

    private function staff(string $name = 'সুমাইয়া আক্তার', float $basic = 10000, float $allowance = 1500): StaffEmployee
    {
        return StaffEmployee::create([
            'full_name' => $name, 'employee_code' => 'EMP-' . random_int(10000, 99999), 'mobile' => '01812000222',
            'designation' => 'অফিসার', 'basic_salary' => $basic, 'monthly_allowance' => $allowance,
            'status' => 'active', 'can_login' => true, 'attendance_access' => true,
        ]);
    }

    private function att(StaffEmployee $s, string $date, string $status, ?string $in = null): void
    {
        StaffAttendance::create(['staff_employee_id' => $s->id, 'attendance_date' => $date, 'status' => $status, 'check_in_time' => $in]);
    }

    public function test_staff_pages_permissions_and_save(): void
    {
        $this->as($this->cashier)->get('/hr/employees')->assertRedirect();
        $this->as($this->cashier)->get('/hr/payroll')->assertRedirect();

        $this->as($this->manager)->post('/hr/employees/save', [
            'full_name' => 'মোঃ রাকিব হাসান', 'employee_code' => 'EMP-777001', 'basic_salary' => 12000,
            'monthly_allowance' => 2000, 'status' => 'active', 'can_login' => '1', 'login_password' => 'secret123',
        ])->assertSessionHas('success');

        $s = StaffEmployee::where('employee_code', 'EMP-777001')->firstOrFail();
        $this->assertSame(2000.0, (float) $s->monthly_allowance);
        $this->assertFalse((bool) $s->can_login, 'ম্যানেজার লগইনের অনুমতি দিতে পারবে না');
        $this->assertNull($s->login_password);

        $this->as($this->super)->post('/hr/employees/save', [
            'employee_profile_id' => $s->id, 'full_name' => 'মোঃ রাকিব হাসান', 'employee_code' => 'EMP-777001',
            'basic_salary' => 12000, 'status' => 'active', 'can_login' => '1', 'attendance_access' => '1', 'login_password' => 'secret123',
        ])->assertSessionHas('success');
        $this->assertTrue((bool) $s->fresh()->can_login);
        $this->assertNotNull($s->fresh()->login_password);

        foreach (['/hr/employees', '/hr/employees/create', '/hr/employees/edit/' . $s->id, '/hr/attendance', '/hr/attendance/month', '/hr/payroll'] as $url) {
            $this->as($this->super)->get($url)->assertOk();
        }
        $this->as($this->super)->get('/hr/employees')->assertSee('মোঃ রাকিব হাসান')->assertSee('কর্মী তালিকা');

        // বেতনের রেকর্ড থাকলে কর্মী মোছা যাবে না
        $this->as($this->super)->post('/hr/payroll/generate', ['month' => '2026-11'])->assertSessionHas('success');
        $this->as($this->super)->post('/hr/employees/delete/' . $s->id)->assertSessionHas('error');
        $this->assertNotNull(StaffEmployee::find($s->id));
        $this->as($this->manager)->post('/hr/employees/delete/' . $s->id)->assertSessionHas('error');
    }

    public function test_daily_attendance_bulk_save_keeps_self_marked_rows(): void
    {
        $a = $this->staff('সুমাইয়া');
        $b = $this->staff('জাহিদুল');
        $day = '2026-11-10';
        $this->att($a, $day, 'present', '09:10:00'); // কর্মী নিজে দিয়েছেন, marked_by = null

        $rows = [
            $a->id => ['status' => 'present', 'check_in' => '09:10', 'check_out' => '', 'note' => ''],
            $b->id => ['status' => 'late', 'check_in' => '10:05', 'check_out' => '17:30', 'note' => 'বাসে দেরি'],
        ];
        $this->as($this->manager)->post('/hr/attendance/day', ['date' => $day, 'rows' => $rows])
            ->assertSessionHas('success', '১ জনের হাজিরা সংরক্ষণ হয়েছে।');

        $this->assertNull(StaffAttendance::where('staff_employee_id', $a->id)->first()->marked_by, 'বদলায়নি, তাই "নিজে দিয়েছেন" থাকবে');
        $rb = StaffAttendance::where('staff_employee_id', $b->id)->first();
        $this->assertSame('late', $rb->status);
        $this->assertSame($this->manager->id, (int) $rb->marked_by);

        // বদলালে কে দিয়েছে বদলে যায়, আর অডিট লগ হয়
        $rows[$a->id]['status'] = 'absent';
        $this->as($this->manager)->post('/hr/attendance/day', ['date' => $day, 'rows' => $rows])->assertSessionHas('success');
        $this->assertSame('absent', StaffAttendance::where('staff_employee_id', $a->id)->first()->status);
        $this->assertSame($this->manager->id, (int) StaffAttendance::where('staff_employee_id', $a->id)->first()->marked_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.update']);

        // ভবিষ্যতের তারিখ বন্ধ
        $this->as($this->manager)->post('/hr/attendance/day', ['date' => now()->addDays(3)->toDateString(), 'rows' => $rows])->assertSessionHas('error');

        $this->as($this->manager)->get('/hr/attendance?date=' . $day)->assertOk()->assertSee('জাহিদুল')->assertSee('বাসে দেরি');
        $this->as($this->manager)->get('/hr/attendance/month?month=2026-11')->assertOk()->assertSee('সুমাইয়া');
    }

    public function test_payroll_attendance_cut_modes_and_paid_lock(): void
    {
        $s = $this->staff('সুমাইয়া', 10000, 1500);
        // অনুপস্থিত ১, দেরি ২, ছুটি ১ → ৩৮৪.৬১৫ + ২×৯৬.১৫৪ + ১৯২.৩০৮ = ৭৬৯.২৩
        $this->att($s, '2026-11-02', 'absent');
        $this->att($s, '2026-11-03', 'late', '10:00:00');
        $this->att($s, '2026-11-04', 'late', '10:10:00');
        $this->att($s, '2026-11-05', 'leave');
        $this->att($s, '2026-11-08', 'present', '09:20:00');

        $this->as($this->manager)->post('/hr/payroll/generate', ['month' => '2026-11'])->assertSessionHas('success');
        $p = Payroll::firstOrFail();
        $this->assertSame(10000.0, (float) $p->basic_salary);
        $this->assertSame(1500.0, (float) $p->allowance);
        $this->assertEqualsWithDelta(769.23, (float) $p->attendance_deduction, 0.01);
        $this->assertEqualsWithDelta(10730.77, (float) $p->net_salary, 0.01);
        $this->assertSame(1, (int) $p->absent_days);
        $this->assertSame(2, (int) $p->late_days);

        $save = fn (array $extra) => $this->as($this->manager)->post('/hr/payroll/save', array_merge([
            'staff_employee_id' => $s->id, 'payroll_month' => '2026-11', 'allowance' => 1500, 'bonus' => 0,
            'loan' => 0, 'other_deduction' => 0, 'attendance_cut_mode' => 'full', 'payment_status' => 'pending',
        ], $extra));

        // মাফ
        $save(['attendance_cut_mode' => 'waive'])->assertSessionHas('success');
        $p->refresh();
        $this->assertEqualsWithDelta(0, (float) $p->attendance_deduction, 0.001);
        $this->assertEqualsWithDelta(769.23, (float) $p->attendance_deduction_calc, 0.01);
        $this->assertEqualsWithDelta(11500, (float) $p->net_salary, 0.01);

        // অন্য অঙ্ক (অঙ্ক না দিলে ভুল)
        $save(['attendance_cut_mode' => 'custom'])->assertSessionHasErrors('attendance_cut_custom');
        $save(['attendance_cut_mode' => 'custom', 'attendance_cut_custom' => 300, 'bonus' => 500, 'loan' => 200, 'other_deduction' => 100])->assertSessionHas('success');
        $p->refresh();
        $this->assertEqualsWithDelta(300, (float) $p->attendance_deduction, 0.001);
        $this->assertEqualsWithDelta(10000 + 1500 + 500 - 300 - 200 - 100, (float) $p->net_salary, 0.01);

        // পরিশোধিত → তালা
        $save(['attendance_cut_mode' => 'full', 'payment_status' => 'paid'])->assertSessionHas('success');
        $p->refresh();
        $this->assertSame('paid', $p->payment_status);
        $this->assertNotNull($p->payment_date);
        $net = (float) $p->net_salary;
        $this->as($this->manager)->get('/hr/payroll?month=2026-11&p=' . $p->id)->assertOk()->assertSee('পরিশোধ বাতিল');

        $save(['attendance_cut_mode' => 'waive'])->assertSessionHas('error');
        $this->assertEqualsWithDelta($net, (float) $p->fresh()->net_salary, 0.001);

        // হাজিরা বদলালেও পরিশোধিত বেতন বদলায় না, আর generate ছুঁয়ে দেখে না
        $this->att($s, '2026-11-09', 'absent');
        $this->as($this->manager)->post('/hr/payroll/generate', ['month' => '2026-11']);
        $this->assertEqualsWithDelta($net, (float) $p->fresh()->net_salary, 0.001);

        // পরিশোধ বাতিল → আবার বদলানো যায়
        $this->as($this->manager)->post('/hr/payroll/reopen/' . $p->id)->assertSessionHas('success');
        $this->assertSame('pending', $p->fresh()->payment_status);
        $save(['attendance_cut_mode' => 'full'])->assertSessionHas('success');
        $this->assertSame(2, (int) $p->fresh()->absent_days, 'হাজিরা নতুন করে গোনা হয়েছে');

        $this->assertDatabaseHas('audit_logs', ['action' => 'payroll.paid']);
        $this->as($this->manager)->get('/hr/payroll/slip/' . $p->id)->assertOk();
        $this->as($this->manager)->get('/hr/payroll/print?month=2026-11')->assertOk()->assertSee('বেতন শিট');
    }

    public function test_payroll_generate_refreshes_pending_but_keeps_manual_inputs(): void
    {
        $s = $this->staff('সুমাইয়া', 10400, 0);
        $this->as($this->manager)->post('/hr/payroll/generate', ['month' => '2026-10']);
        $p = Payroll::firstOrFail();
        $this->as($this->manager)->post('/hr/payroll/save', [
            'staff_employee_id' => $s->id, 'payroll_month' => '2026-10', 'allowance' => 0, 'bonus' => 1000, 'loan' => 0,
            'other_deduction' => 0, 'attendance_cut_mode' => 'full', 'payment_status' => 'pending',
        ]);
        $this->att($s, '2026-10-05', 'absent');
        $this->as($this->manager)->post('/hr/payroll/generate', ['month' => '2026-10'])->assertSessionHas('success');
        $p->refresh();
        $this->assertEqualsWithDelta(400, (float) $p->attendance_deduction, 0.01); // ১০৪০০ ÷ ২৬
        $this->assertEqualsWithDelta(1000, (float) $p->bonus, 0.001);
        $this->assertEqualsWithDelta(11000, (float) $p->net_salary, 0.01);
    }

    public function test_staff_self_attendance_uses_server_time(): void
    {
        $s = $this->staff();
        Carbon::setTestNow(Carbon::parse('2026-12-13 10:05:00')); // রবি; অফিস ৯:৩০ + ১৫ মিনিট = ৯:৪৫ → দেরি

        $this->withSession(['staffEmployee' => $s->id])->get('/staff/panel')->assertOk()->assertSee('আজকের হাজিরা')->assertSee('আসার সময় দিন');

        // কর্মীর পাঠানো সময় উপেক্ষা হয়
        $this->withSession(['staffEmployee' => $s->id])->post('/staff/attendance/check-in', ['check_in_time' => '08:00'])->assertSessionHas('success');
        $r = StaffAttendance::where('staff_employee_id', $s->id)->firstOrFail();
        $this->assertSame('late', $r->status);
        $this->assertSame('10:05:00', $r->check_in_time);
        $this->assertNull($r->marked_by);

        $this->withSession(['staffEmployee' => $s->id])->post('/staff/attendance/check-in')->assertSessionHas('error');

        Carbon::setTestNow(Carbon::parse('2026-12-13 17:40:00'));
        $this->withSession(['staffEmployee' => $s->id])->post('/staff/attendance/check-out')->assertSessionHas('success');
        $this->assertSame('17:40:00', $r->fresh()->check_out_time);
        $this->withSession(['staffEmployee' => $s->id])->post('/staff/attendance/check-out')->assertSessionHas('error');
        $this->withSession(['staffEmployee' => $s->id])->get('/staff/panel')->assertOk()->assertSee('আজকের হাজিরা সম্পূর্ণ');
    }

    public function test_staff_self_attendance_respects_admin_and_permission(): void
    {
        $s = $this->staff();
        $t = $this->staff('জাহিদুল');
        Carbon::setTestNow(Carbon::parse('2026-12-13 09:20:00'));

        // অ্যাডমিন আগে অনুপস্থিত দিলে কর্মী বদলাতে পারে না
        $this->att($s, '2026-12-13', 'absent');
        $this->withSession(['staffEmployee' => $s->id])->post('/staff/attendance/check-in')->assertSessionHas('error');
        $this->assertSame('absent', StaffAttendance::where('staff_employee_id', $s->id)->first()->status);

        // অনুমতি না থাকলে বন্ধ
        $t->update(['attendance_access' => false]);
        $this->withSession(['staffEmployee' => $t->id])->post('/staff/attendance/check-in')->assertSessionHas('error');
        $this->assertSame(0, StaffAttendance::where('staff_employee_id', $t->id)->count());

        // সময়মতো এলে "উপস্থিত"; ছুটির কারণ লাগে
        $u = $this->staff('নাসির');
        $this->withSession(['staffEmployee' => $u->id])->post('/staff/attendance/leave', [])->assertSessionHasErrors('note');
        $this->withSession(['staffEmployee' => $u->id])->post('/staff/attendance/leave', ['note' => 'অসুস্থ'])->assertSessionHas('success');
        $this->assertSame('leave', StaffAttendance::where('staff_employee_id', $u->id)->first()->status);
        $v = $this->staff('রাকিব');
        $this->withSession(['staffEmployee' => $v->id])->post('/staff/attendance/check-in');
        $this->assertSame('present', StaffAttendance::where('staff_employee_id', $v->id)->first()->status);

        $this->flushSession();
        $this->post('/staff/attendance/check-in')->assertRedirect(route('staffLogin'));
    }

    public function test_payslip_and_id_card_print_pages(): void
    {
        $s = $this->staff();
        $p = new Payroll();
        $p->staff_employee_id = $s->id;
        $p->payroll_month = '2026-11';
        $p->basic_salary = 10000;
        $p->allowance = 1500;
        $p->attendance_deduction = 288.46;
        $p->net_salary = 11211.54;
        $p->payment_status = 'paid';
        $p->save();

        $this->as($this->manager)->get(route('hrPayrollSlip', $p->id))
            ->assertOk()
            ->assertSee('এগারো হাজার দুইশত এগারো টাকা চুয়ান্ন পয়সা মাত্র')
            ->assertSee('নভেম্বর ২০২৬')
            ->assertSee('পরিশোধিত');

        $this->as($this->manager)->get(route('hrEmployeeIdCardPreview', $s->id))
            ->assertOk()
            ->assertSee($s->employee_code)->assertSee('Terms of use')
            ->assertSee('data:image/svg+xml;base64', false);

        $this->flushSession();
        $this->get(route('hrPayrollSlip', $p->id))->assertRedirect();
    }
}
