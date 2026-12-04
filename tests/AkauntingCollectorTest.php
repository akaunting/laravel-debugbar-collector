<?php

namespace Akaunting\DebugbarCollector\Tests;

use Akaunting\DebugbarCollector\AkauntingCollector;
use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;
use App\Models\Auth\User as AkauntingUser;
use App\Models\Banking\Account;
use App\Models\Common\Company;
use App\Models\Module\Module;
use App\Models\Setting\Category;
use App\Models\Setting\Currency;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use ReflectionMethod;
use RuntimeException;

class AkauntingCollectorTest extends TestCase
{
    public function test_it_collects_installation_info()
    {
        FakeAkaunting::$versions = ['akaunting' => '3.1.0'];
        FakeAkaunting::$records = [
            Company::class => [['id' => 1], ['id' => 2]],
            AkauntingUser::class => [['id' => 1], ['id' => 2], ['id' => 3]],
        ];

        $data = (new AkauntingCollector())->collect();

        $this->assertSame('3.1.0', $data['Akaunting Version']);
        $this->assertSame(2, $data['Total Companies']);
        $this->assertSame(3, $data['Total Users']);
    }

    public function test_it_falls_back_when_installation_info_is_missing()
    {
        $data = (new AkauntingCollector())->collect();

        $this->assertSame('0.0.0', $data['Akaunting Version']);
        $this->assertSame(0, $data['Total Companies']);
        $this->assertSame(0, $data['Total Users']);
    }

    public function test_it_collects_schedule_info()
    {
        config(['app.schedule_time' => '09:00']);

        $data = (new AkauntingCollector())->collect();

        $this->assertSame('09:00', $data['Schedule Time']);
        $this->assertSame('Never', $data['Cron Last Run']);

        Cache::forever(AkauntingCollector::CRON_LAST_RUN_KEY, '2026-12-03 09:00:00');

        $data = (new AkauntingCollector())->collect();

        $this->assertSame('2026-12-03 09:00:00', $data['Cron Last Run']);
    }

    public function test_it_skips_user_data_for_guests()
    {
        $data = (new AkauntingCollector())->collect();

        $this->assertSame('N/A', $data['User ID']);
        $this->assertArrayNotHasKey('User Roles', $data);
    }

    public function test_it_collects_the_logged_in_user()
    {
        $user = (new User())->forceFill([
            'id' => 5,
            'locale' => 'tr-TR',
            'landing_page' => 'dashboard',
        ]);
        $user->setRelation('roles', new Collection([
            (object) ['name' => 'admin'],
            (object) ['name' => 'accountant'],
        ]));

        $this->actingAs($user);

        $data = (new AkauntingCollector())->collect();

        $this->assertSame(5, $data['User ID']);
        $this->assertSame('admin, accountant', $data['User Roles']);
        $this->assertSame('tr-TR', $data['User Language']);
        $this->assertSame('dashboard', $data['User Landing Page']);
    }

    public function test_it_collects_reminder_settings()
    {
        FakeAkaunting::$companyId = 1;
        FakeAkaunting::$settings = [
            'schedule.send_invoice_reminder' => '1',
            'schedule.invoice_days' => '1,3,5',
            'schedule.send_bill_reminder' => '0',
        ];

        $data = (new AkauntingCollector())->collect();

        $this->assertSame('Enabled (days: 1,3,5)', $data['Invoice Reminders']);
        $this->assertSame('Disabled', $data['Bill Reminders']);
    }

    public function test_it_skips_company_data_without_a_company()
    {
        $data = (new AkauntingCollector())->collect();

        $this->assertSame('N/A', $data['Company ID']);
        $this->assertArrayNotHasKey('Default Account', $data);
        $this->assertArrayNotHasKey('Modules', $data);
    }

    public function test_it_collects_company_data()
    {
        FakeAkaunting::$companyId = 1;
        FakeAkaunting::$settings = [
            'default.account' => 10,
            'default.currency' => 'EUR',
            'default.income_category' => 20,
            'default.expense_category' => 21,
            'default.locale' => 'tr-TR',
            'default.payment_method' => 'offline-payments.cash.1',
        ];
        FakeAkaunting::$records = [
            Account::class => [[
                'id' => 10,
                'name' => 'Main Cash',
                'currency_code' => 'EUR',
                'number' => 'TR000111222333',
                'bank_name' => 'Secret Bank',
                'bank_phone' => '+90 555 000 00 00',
                'bank_address' => 'Secret Street 1',
                'opening_balance' => 1000,
            ]],
            Currency::class => [['id' => 1, 'code' => 'EUR', 'name' => 'Euro']],
            Category::class => [
                ['id' => 20, 'name' => 'Sales'],
                ['id' => 21, 'name' => 'Rent'],
            ],
        ];

        $data = (new AkauntingCollector())->collect();

        $this->assertArrayNotHasKey('Error', $data);
        $this->assertSame(1, $data['Company ID']);
        $this->assertSame('d M Y (01 Jan 1970)', $data['Company Date Format']);
        $this->assertFormattedContains('Main Cash', $data['Default Account']);
        $this->assertFormattedContains('EUR', $data['Default Account']);
        $this->assertFormattedNotContains('TR000111222333', $data['Default Account']);
        $this->assertFormattedNotContains('Secret Bank', $data['Default Account']);
        $this->assertFormattedNotContains('+90 555 000 00 00', $data['Default Account']);
        $this->assertFormattedNotContains('Secret Street 1', $data['Default Account']);
        $this->assertFormattedNotContains('1000', $data['Default Account']);
        $this->assertFormattedContains('Euro', $data['Default Currency']);
        $this->assertFormattedContains('Sales', $data['Default Income Category']);
        $this->assertFormattedContains('Rent', $data['Default Expense Category']);
        $this->assertSame('tr-TR', $data['Default Language']);
        $this->assertSame('offline-payments.cash.1', $data['Default Payment Method']);
    }

    public function test_it_tolerates_missing_default_records()
    {
        FakeAkaunting::$companyId = 1;
        FakeAkaunting::$settings = [
            'default.account' => 99,
            'default.currency' => 'XXX',
        ];

        $data = (new AkauntingCollector())->collect();

        $this->assertArrayNotHasKey('Error', $data);
        $this->assertArrayHasKey('Default Account', $data);
        $this->assertArrayHasKey('Default Currency', $data);
    }

    public function test_it_collects_module_versions()
    {
        FakeAkaunting::$moduleFiles = ['paypal-standard' => '3.0.1'];
        FakeAkaunting::$records = [
            Module::class => [
                ['alias' => 'paypal-standard', 'enabled' => 1],
                ['alias' => 'removed-module', 'enabled' => 0],
            ],
        ];

        Cache::put('versions', ['paypal-standard' => '3.0.2']);

        $modules = $this->collectModules();

        $this->assertSame([
            'paypal-standard' => [
                'Installed Version' => '3.0.1',
                'Latest Version' => '3.0.2',
                'Enabled' => 1,
                'Exists' => true,
            ],
            'removed-module' => [
                'Installed Version' => 'N/A',
                'Latest Version' => 'N/A',
                'Enabled' => 0,
                'Exists' => false,
            ],
        ], $modules);
    }

    public function test_it_reports_errors_instead_of_breaking_debugbar()
    {
        FakeAkaunting::$exception = new RuntimeException('Database is not ready');

        $data = (new AkauntingCollector())->collect();

        $this->assertSame('Database is not ready', $data['General Error']);
        $this->assertArrayNotHasKey('Akaunting Version', $data);
        $this->assertSame('N/A', $data['User ID']);
        $this->assertSame('N/A', $data['Company ID']);
    }

    public function test_a_failing_section_does_not_hide_the_others()
    {
        FakeAkaunting::$companyId = 1;
        FakeAkaunting::$versions = ['akaunting' => '3.1.0'];
        FakeAkaunting::$settings = ['default.account' => 10];
        FakeAkaunting::$modelException = new RuntimeException('Table not found');

        $data = (new AkauntingCollector())->collect();

        $this->assertSame('Table not found', $data['General Error']);
        $this->assertSame('Table not found', $data['Company Error']);
        $this->assertSame('Table not found', $data['Modules Error']);
        $this->assertSame('N/A', $data['User ID']);
        $this->assertArrayNotHasKey('Error', $data);
    }

    public function test_it_collects_modules_only_with_a_company()
    {
        $this->assertArrayNotHasKey('Modules', (new AkauntingCollector())->collect());

        FakeAkaunting::$companyId = 1;

        $this->assertArrayHasKey('Modules', (new AkauntingCollector())->collect());
    }

    public function test_it_defines_its_widget()
    {
        $collector = new AkauntingCollector();

        $this->assertSame('akaunting', $collector->getName());
        $widget = $collector->getWidgets()['akaunting'];

        $this->assertSame('akaunting', $widget['map']);
        $this->assertSame($this->isLegacyDebugbar() ? 'archive' : 'briefcase', $widget['icon']);
        $this->assertStringStartsWith('PhpDebugBar.Widgets.', $widget['widget']);
    }

    protected function collectModules()
    {
        $method = new ReflectionMethod(AkauntingCollector::class, 'collectModules');

        return $method->invoke(new AkauntingCollector());
    }
}
