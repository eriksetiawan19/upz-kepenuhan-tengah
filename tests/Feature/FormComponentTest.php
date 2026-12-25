<?php

namespace Tests\Feature;

use App\Helpers\FunctionHelper;
use Tests\TestCase;

/** Komponen form di resources/views/components/form: markup yang diandalkan base-ajax.js. */
class FormComponentTest extends TestCase
{
    /** Render komponen dengan spasi dirapikan agar assertion tidak tergantung indentasi Blade. */
    private function html(string $blade): string
    {
        $html = preg_replace('/\s+/', ' ', (string) $this->blade($blade));

        return preg_replace('/\s+>/', '>', $html);
    }

    public function test_input_has_group_label_and_feedback(): void
    {
        $html = $this->html('<x-form-input name="name" label="Name" value="John" required help="As on ID card" />');

        $this->assertStringContainsString('id="form_group_name"', $html);
        $this->assertStringContainsString('<label class="form-label required" for="name">Name</label>', $html);
        $this->assertStringContainsString('value="John" class="form-control" required>', $html);
        $this->assertStringContainsString('<div class="invalid-feedback"></div>', $html);
        $this->assertStringContainsString('<div class="form-text">As on ID card</div>', $html);
    }

    public function test_password_input_has_no_value_and_has_toggle(): void
    {
        $this->blade('<x-form-input type="password" name="password" value="secret" />')
            ->assertDontSee('secret')
            ->assertSee('data-app-password-toggle="#password"', false);
    }

    public function test_bare_renders_without_group(): void
    {
        $this->blade('<x-form-input id="search" size="sm" bare placeholder="Search" />')
            ->assertDontSee('form-group')
            ->assertSee('form-control form-control-sm', false);
    }

    public function test_datatable_search_input(): void
    {
        $html = $this->html('<x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" wrapperClass="app-dt-search" size="sm" bare placeholder="Search roles..." />');

        $this->assertStringContainsString('<div class="app-input-icon app-dt-search"> <i class="ph ph-magnifying-glass"></i>', $html);
        $this->assertStringContainsString('<input type="search" id="datatable_search" class="form-control form-control-sm" placeholder="Search roles...">', $html);
        $this->assertStringNotContainsString('form-group', $html);
    }

    public function test_select_options_and_selected_value(): void
    {
        $html = $this->html('<x-form-select name="gender" label="Gender" :options="[\'M\' => \'Male\', \'F\' => \'Female\']" value="F" />');

        $this->assertStringContainsString('<option value="">Pilih Gender</option>', $html);
        $this->assertStringContainsString('<option value="F" selected>Female</option>', $html);
        $this->assertStringContainsString('<option value="M">Male</option>', $html);
    }

    public function test_select_placeholder_follows_locale(): void
    {
        app()->setLocale('id');

        $this->assertStringContainsString('<option value="">Pilih Gender</option>', $this->html('<x-form-select name="gender" label="Gender" :options="[]" />'));
    }

    public function test_select2_ajax_init_attributes(): void
    {
        $this->blade('<x-form-select2-ajax name="role" label="Role" url="/select2/role" value="abc" :filter="[\'active\' => 1]" />')
            ->assertSee('data-app-select2-ajax="/select2/role"', false)
            ->assertSee('data-placeholder="Pilih Role"', false)
            ->assertSee('data-selected="abc"', false)
            ->assertSee('data-filter=\'{"active":1}\'', false);

        $this->assertStringNotContainsString('data-add-button', $this->html('<x-form-select2-ajax name="role" url="/select2/role" />'));
        $this->assertStringContainsString('data-add-button="button_add_role"', $this->html('<x-form-select2-ajax name="role" url="/select2/role" addButton="button_add_role" />'));
    }

    public function test_phone_sends_only_hidden_value_with_default_country(): void
    {
        $html = $this->html('<x-form-phone name="phone" label="Phone" value="+6281234567890" required />');

        $this->assertStringContainsString('<input type="hidden" id="phone" name="phone" value="+6281234567890">', $html);
        $this->assertStringContainsString('data-target="#phone"', $html);
        $this->assertMatchesRegularExpression('/<option value="62"[^>]*selected/', $html);
        // Kode negara & kolom angka tidak ber-name, jadi tidak ikut terkirim.
        $this->assertDoesNotMatchRegularExpression('/id="phone_(country|number)"[^>]*name=/', $html);
        $this->assertStringContainsString('<label class="form-label required" for="phone_number">Phone</label>', $html);
    }

    public function test_checkbox_group_uses_array_name(): void
    {
        $html = $this->html('<x-form-checkbox name="days" label="Days" :options="[\'mon\' => \'Monday\', \'tue\' => \'Tuesday\']" :value="[\'tue\']" />');

        $this->assertStringContainsString('name="days[]" value="tue" checked class="form-check-input">', $html);
        $this->assertStringContainsString('name="days[]" value="mon" class="form-check-input">', $html);
        $this->assertStringContainsString('<label class="form-label">Days</label>', $html);
    }

    public function test_input_number_has_raw_hidden_and_formatted_display(): void
    {
        $html = $this->html('<x-form-input-number name="salary" value="1500000" prepend="Rp" />');

        $this->assertStringContainsString('id="salary_display" data-input-numeric data-decimals="0" data-target="salary" value="1.500.000"', $html);
        $this->assertStringContainsString('<input type="hidden" id="salary" name="salary" value="1500000">', $html);
        $this->assertStringContainsString('<span class="input-group-text">Rp</span>', $html);
    }

    public function test_form_option_normalization(): void
    {
        $this->assertSame(['A' => 'A', 'B' => 'B'], FunctionHelper::formOptions(['A', 'B']));
        $this->assertSame([1 => 'One'], FunctionHelper::formOptions([['id' => 1, 'text' => 'One']]));
        $this->assertSame(['x' => 'X'], FunctionHelper::formOptions(collect([(object) ['id' => 'x', 'text' => 'X']])));
        $this->assertSame('permissions', FunctionHelper::formId('permissions[]'));
        $this->assertSame('address_city', FunctionHelper::formId('address[city]'));
    }
}
