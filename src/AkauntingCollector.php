<?php

namespace Akaunting\DebugbarCollector;

use Akaunting\DebugbarCollector\Traits\Debugbar;
use App\Models\Banking\Account;
use App\Models\Common\Company;
use App\Models\Module\Module;
use App\Models\Setting\Category;
use App\Models\Setting\Currency;
use App\Traits\Modules;
use App\Utilities\Date;
use App\Utilities\Info;
use DebugBar\DataCollector\DataCollector;
use DebugBar\DataCollector\DataCollectorInterface;
use DebugBar\DataCollector\Renderable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Throwable;

class AkauntingCollector extends DataCollector implements DataCollectorInterface, Renderable
{
    use Debugbar, Modules;

    /**
     * Cache key holding the last time the scheduler (cron) ran
     */
    public const CRON_LAST_RUN_KEY = 'akaunting-debugbar-collector.cron_last_run';

    /**
     * Called by the DebugBar when data needs to be collected
     *
     * @return array Collected data
     */
    public function collect(): array
    {
        // Each section is collected separately, so one failing section does not hide the others
        return array_merge(
            $this->collectSafely('General', fn () => $this->collectGeneral()),
            $this->collectSafely('User', fn () => $this->collectUser()),
            $this->collectSafely('Company', fn () => $this->collectCompany()),
            $this->collectSafely('Modules', fn () => $this->collectModuleSection()),
        );
    }

    /**
     * Runs the callback and returns its data, or the error message when it fails
     *
     * @param  string   $section
     * @param  callable $callback
     * @return array
     */
    protected function collectSafely($section, callable $callback)
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            return [
                $section . ' Error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Collects installation-wide information
     *
     * @return array
     */
    protected function collectGeneral()
    {
        // Info::all() is not used, as it also counts the invoices and customers of all companies on each request
        $versions = Info::versions();

        return [
            'Akaunting Version' => ! empty($versions['akaunting']) ? $versions['akaunting'] : '0.0.0',
            'Total Companies' => Company::count(),
            'Total Users' => user_model_class()::query()->isNotCustomer()->count(),
            'Schedule Time' => config('app.schedule_time'),
            'Cron Last Run' => Cache::get(static::CRON_LAST_RUN_KEY, 'Never'),
        ];
    }

    /**
     * Collects information about the logged in user
     *
     * @return array
     */
    protected function collectUser()
    {
        $user = auth()->user();

        if (empty($user)) {
            return [
                'User ID' => 'N/A',
            ];
        }

        return [
            'User ID' => $user->id,
            'User Roles' => $user->roles->pluck('name')->implode(', '),
            'User Language' => $user->locale,
            'User Landing Page' => $user->landing_page,
        ];
    }

    /**
     * Collects information about the current company
     *
     * @return array
     */
    protected function collectCompany()
    {
        $company_id = company_id();

        if (empty($company_id)) {
            return [
                'Company ID' => 'N/A',
            ];
        }

        $default_account = $default_currency = [];
        $default_income_category = $default_expense_category = [];

        if ($account_id = setting('default.account')) {
            // Only the basic fields, the bank details (number, name, phone, address) are kept out of Debugbar
            $default_account = Arr::only(Account::find($account_id)?->getAttributes() ?? [], ['id', 'name', 'currency_code', 'enabled']);
        }

        if ($currency_code = setting('default.currency')) {
            $default_currency = Currency::code($currency_code)->first()?->getAttributes();
        }

        if ($income_category_id = setting('default.income_category')) {
            $default_income_category = Category::find($income_category_id)?->getAttributes();
        }

        if ($expense_category_id = setting('default.expense_category')) {
            $default_expense_category = Category::find($expense_category_id)?->getAttributes();
        }

        return [
            'Company ID' => $company_id,
            'Company Date Format' => company_date_format() . ' (' . company_date(Date::createFromTimestamp(0)) . ')',
            'Default Account' => $this->formatValue($default_account),
            'Default Currency' => $this->formatValue($default_currency),
            'Default Income Category' => $this->formatValue($default_income_category),
            'Default Expense Category' => $this->formatValue($default_expense_category),
            'Default Language' => setting('default.locale'),
            'Default Payment Method' => setting('default.payment_method'),
            'Invoice Reminders' => $this->getReminder('invoice'),
            'Bill Reminders' => $this->getReminder('bill'),
        ];
    }

    /**
     * Collects the modules of the current company
     *
     * @return array
     */
    protected function collectModuleSection()
    {
        if (empty(company_id())) {
            return [];
        }

        return [
            'Modules' => $this->formatValue($this->collectModules()),
        ];
    }

    /**
     * Returns the reminder setting of the given document type
     *
     * @param  string $type invoice or bill
     * @return string
     */
    protected function getReminder($type)
    {
        if (! setting('schedule.send_' . $type . '_reminder')) {
            return 'Disabled';
        }

        return 'Enabled (days: ' . setting('schedule.' . $type . '_days') . ')';
    }

    /**
     * Collects installed modules and their versions
     *
     * @return array
     */
    protected function collectModules()
    {
        $modules = [];
        $versions = Cache::get('versions', []);

        foreach (Module::all(['alias', 'enabled']) as $module) {
            $exists = $this->moduleExists($module->alias);

            $modules[$module->alias] = [
                'Installed Version' => $exists ? module($module->alias)->get('version') : 'N/A',
                'Latest Version' => $versions[$module->alias] ?? 'N/A',
                'Enabled' => $module->enabled,
                'Exists' => $exists,
            ];
        }

        return $modules;
    }

    /**
     * Returns the unique name of the collector
     *
     * @return string
     */
    public function getName(): string
    {
        return 'akaunting';
    }

    public function getWidgets(): array
    {
        return $this->makeWidget('Akaunting', 'archive', 'briefcase');
    }
}
