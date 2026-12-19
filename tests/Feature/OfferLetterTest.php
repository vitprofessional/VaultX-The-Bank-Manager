<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BankEmployee;
use App\Models\OfferLetterSetting;
use App\Support\BnFormat;
use App\Support\CurrentEmployee;
use App\Support\OfferCalc;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OfferLetterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CurrentEmployee::forget();
    }

    private function as(int $type): self
    {
        $e = new BankEmployee();
        $e->name = 'T'; $e->email = ''; $e->employeeId = 'u' . $type; $e->password = Hash::make('secret123'); $e->profileType = $type;
        $e->save();
        CurrentEmployee::forget();
        $this->flushSession();

        return $this->withSession([CurrentEmployee::SESSION_KEYS[$type] => $e->id]);
    }

    private function form(array $over = []): array
    {
        return array_merge([
            'tenure_years' => ['3', '5', '', '', '', ''],
            'tenure_rate' => ['10', '9', '', '', '', ''],
            'installments' => '500, ১০০০, 2000',
            'highlight' => '2000',
            'fdr_label' => ['৩ মাস', '১২ মাস', '', '', ''],
            'fdr_rate' => ['8', '9', '', '', ''],
            'fdr_base' => '100000',
            'text' => ['slogan' => 'নতুন স্লোগান'],
        ], $over);
    }

    public function test_rates_saved_and_letter_recomputed(): void
    {
        $this->as(3)->post('/offer-letter/rates', $this->form())->assertRedirect(route('offerLetterRates'));
        $row = OfferLetterSetting::first();
        $this->assertSame([500, 1000, 2000], $row->dps_installments);
        $this->assertSame([2000], $row->dps_highlight);
        $this->assertEquals([['years' => 3, 'rate' => 10], ['years' => 5, 'rate' => 9]], $row->dps_rates);
        $this->assertSame(['slogan' => 'নতুন স্লোগান'], $row->texts);
        $this->assertSame([], $row->dps_highlight === null ? [] : array_diff($row->dps_highlight, [2000]));
        $this->assertSame(1, AuditLog::where('action', 'offer_letter.update')->count());

        $html = $this->as(4)->get('/offer-letter')->assertOk()->getContent();
        $this->assertStringContainsString(BnFormat::digits(BnFormat::money(OfferCalc::dpsMaturity(500, 36, 10))), $html);
        $this->assertStringContainsString(BnFormat::digits(BnFormat::money(OfferCalc::dpsMaturity(2000, 60, 9))), $html);
        $this->assertStringContainsString('নতুন স্লোগান', $html);
        $this->assertStringNotContainsString('৮.৫', $html);
        $this->assertStringContainsString('ডাচ-বাংলা ব্যাংক পিএলসি', $html);
        $this->assertStringContainsString('আবগারি শুল্ক', $html);
    }

    public function test_cashier_can_view_letter_but_not_edit_rates(): void
    {
        $this->as(4)->get('/offer-letter')->assertOk()->assertDontSee('রেট পরিবর্তন');
        $this->as(4)->get('/offer-letter/rates')->assertStatus(302);
        $this->as(4)->post('/offer-letter/rates', $this->form())->assertStatus(302);
        $this->assertNull(OfferLetterSetting::first());
        $this->as(3)->get('/offer-letter/rates')->assertOk();
    }

    public function test_validation(): void
    {
        $this->as(1)->post('/offer-letter/rates', $this->form(['tenure_years' => ['', '', '', '', '', ''], 'tenure_rate' => ['', '', '', '', '', '']]))->assertSessionHasErrors('tenure_years');
        $this->as(1)->post('/offer-letter/rates', $this->form(['fdr_rate' => ['', '9', '', '', '']]))->assertSessionHasErrors('fdr_label');
        $this->as(1)->post('/offer-letter/rates', $this->form(['installments' => '50']))->assertSessionHasErrors('installments');
        $this->as(1)->post('/offer-letter/rates', $this->form(['tenure_rate' => ['10', '', '', '', '', '']]))->assertSessionHasErrors('tenure_rate');
        $this->assertNull(OfferLetterSetting::first());
    }

    public function test_formula_matches_original_letter_figures(): void
    {
        // অফিসের বোর্ডের অঙ্ক (৮.৫% রেট)
        $this->assertSame(20566, OfferCalc::dpsMaturity(500, 36, 8.5));
        $this->assertSame(37485, OfferCalc::dpsMaturity(500, 60, 8.5));
        $this->assertSame(94736, OfferCalc::dpsMaturity(500, 120, 8.5));
        $this->assertSame(2066859, OfferCalc::dpsMaturity(15000, 96, 8.5));
        $this->assertSame(9473553, OfferCalc::dpsMaturity(50000, 120, 8.5));
        // আগের লেটারের ৯.৫% অঙ্কও মেলে
        $this->assertSame(20897, OfferCalc::dpsMaturity(500, 36, 9.5));
        // এফডিআর মাসিক মুনাফা (১ লাখে)
        $this->assertSame(500, OfferCalc::fdrMonthly(100000, 6.0));
        $this->assertSame(508, OfferCalc::fdrMonthly(100000, 6.1));
        $this->assertSame(517, OfferCalc::fdrMonthly(100000, 6.2));
    }

    public function test_defaults_when_nothing_saved(): void
    {
        $s = OfferLetterSetting::current();
        $this->assertFalse($s['saved']);
        $this->assertCount(12, $s['dps_installments']);
        $this->assertSame(100000, $s['fdr_base']);
    }
}
