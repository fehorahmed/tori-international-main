<?php

namespace App\Support;

use App\Enumeration\VoucherType;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\ViewException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

class ModularNavigation
{
    public const MODULES = [
        'office' => ['layouts.menu.modular.__office_management', 'Office Utility'],
        'users' => ['layouts.menu.modular.__user_management', 'User Management'],
        'branches' => ['layouts.menu.modular.__branch_management', 'Branches'],
        'crm' => ['layouts.menu.modular.__crm', 'CRM'],
        'hrm' => ['layouts.menu.modular.__hrm', 'HRM'],
        'payroll' => ['layouts.menu.modular.__payroll', 'Payroll'],
        'manager_management' => ['layouts.menu.modular.__manager_management', 'Manager Management'],
        'settings' => ['layouts.menu.modular.__settings', 'Settings'],
        'route_plan' => ['layouts.menu.modular.__route_plan', 'Route Plan'],
        'purchase' => ['layouts.menu.modular.__purchase', 'Purchase'],
        'inventory' => ['layouts.menu.modular.__inventory', 'Inventory'],
        'sales' => ['layouts.menu.modular.__sales', 'Sales'],
        'ecommerce' => ['layouts.menu.modular.__ecommerce', 'Ecommerce'],
        'stock_transfer' => ['layouts.menu.modular.__stock_transfer', 'Stock Transfer'],
        'stock_conversion' => ['layouts.menu.modular.__stock_conversion', 'Stock Conversion'],
        'sr' => ['layouts.menu.modular.__sr_management', 'SR Management'],
        'trainee' => ['layouts.menu.modular.__trainee_management', 'Trainee Management'],
        'microfinance' => ['layouts.menu.modular.__microfinance', 'Microfinance'],
        'loan' => ['layouts.menu.modular.__company_loan', 'Company Loan'],
        'monitoring' => ['layouts.menu.modular.__monitoring', 'Monitoring'],
        'utilize' => ['layouts.menu.modular.__product_utilize', 'Product Utilize'],
        'accounts' => ['layouts.menu.modular.__accounts', 'Accounts'],
        'card_management' => ['layouts.menu.modular.__card_management', 'Card Management'],
        'shomriddhi_advance' => ['layouts.menu.modular.__shomriddhi_advance', 'Shomriddhi Advance'],
        'shomriddhi_fdr' => ['layouts.menu.modular.__shomriddhi_fdr', 'Shomriddhi FDR'],
        'shomriddhi_dps' => ['layouts.menu.modular.__shomriddhi_dps', 'Shomriddhi DPS'],
        'shomriddhi_loan' => ['layouts.menu.modular.__shomriddhi_loan', 'Shomriddhi Loan'],
        'incentive_management' => ['layouts.menu.modular.__incentive_management', 'Incentive Management'],
        'sms_management' => ['layouts.menu.modular.__sms_management', 'SMS Management'],
        'fixed_asset' => ['layouts.menu.modular.__fixed_asset', 'Fixed Assets'],
        'employee_profile' => ['layouts.menu.modular.__employee_profile', 'My Profile'],
        'forms_hub' => ['layouts.menu.modular.__forms_hub', 'Forms Hub'],
        'contractor_management' => ['layouts.menu.modular.__contractor_management', 'Contractor Management'],
        'returns_management' => ['layouts.menu.modular.__returns_management', 'Returns Management'],
    ];

    private const WORKSPACES = [
        'layouts.menu.modular.__apps' => 'Apps Workspace',
        'office_workspace._apps' => 'Office Workspace',
        'crm_workspace._apps' => 'SR Workspace',
        'hr_workspace._apps' => 'HR & Payroll Workspace',
        'purchase_workspace._apps' => 'Purchase Workspace',
        'sales_workspace._apps' => 'Sales Workspace',
        'shomriddhi_workspace._apps' => 'Shomriddhi Workspace',
        'accounts_workspace._apps' => 'Accounts Workspace',
    ];

    public function search(User $user, string $query): array
    {
        $query = $this->normalize($query);
        $singularQuery = Str::singular($query);
        $matches = [];
        $menus = self::MODULES;
        if (! Route::has('microfinance.dashboard')) {
            unset($menus['microfinance']);
        }

        foreach (self::WORKSPACES as $view => $category) {
            $menus[] = [$view, $category];
        }

        foreach ($menus as [$view, $category]) {
            foreach ($this->visibleLinks($view, $category) as $link) {
                $this->addMatch($matches, $link, $query, $singularQuery);
            }
        }

        foreach ($this->quickActions($user) as $link) {
            $this->addMatch($matches, $link, $query, $singularQuery);
        }

        usort($matches, fn (array $a, array $b) => $a['rank'] <=> $b['rank']
            ?: strnatcasecmp($a['link']['title'], $b['link']['title']));

        return array_column($matches, 'link');
    }

    public function manualSections(User $user): array
    {
        $menus = self::MODULES;
        if (!Route::has('microfinance.dashboard')) {
            unset($menus['microfinance']);
        }
        foreach (self::WORKSPACES as $view => $title) {
            $menus[Str::slug($title)] = [$view, $title];
        }

        $sections = [];
        $access = [];
        $forms = [
            'sales' => ['pos' => 'Point of Sale (POS)'],
            'inventory' => ['inventory.opening_stock.create' => 'Opening Stock'],
            'shomriddhi_advance' => ['shomriddhi-advance.accounts.create' => 'Create Shomriddhi Account'],
            'card_management' => ['card-management.member.create' => 'Issue Member Card'],
        ];
        foreach ($menus as $key => [$view, $title]) {
            $formLinks = collect($forms[$key] ?? [])->map(fn ($label, $route) => [
                'title' => $label, 'url' => route($route), 'aliases' => $label,
            ]);
            $links = collect($this->visibleLinks($view, $title))->concat($formLinks)->unique('url')
                ->filter(function ($link) use ($user, &$access) {
                    return $access[$link['url']] ??= $this->canOpenManualLink($user, $link['url']);
                });
            if ($links->isNotEmpty()) {
                $sections[$key] = ['title' => $title, 'topics' => $links->keyBy(fn ($link) => sha1($link['url']))->all()];
            }
        }

        return $sections;
    }

    private function canOpenManualLink(User $user, string $url): bool
    {
        try {
            $destination = Route::getRoutes()->match(Request::create($url));
        } catch (HttpException) {
            return false;
        }

        foreach ($destination->gatherMiddleware() as $middleware) {
            if (!is_string($middleware)) {
                continue;
            }
            if ($middleware === 'check_head_office' && !$user->hasHeadOfficeAccess()) {
                return false;
            }
            if (str_starts_with($middleware, 'permission:')) {
                $permissions = Str::before(Str::after($middleware, 'permission:'), ',');
                if (!$user->canAny(explode('|', $permissions))) {
                    return false;
                }
            }
        }

        return true;
    }

    private function visibleLinks(string $view, string $category): iterable
    {
        // Render the same fragments the UI uses so nested Blade permission and role
        // checks also apply to search, without repeating them in a second catalog.
        try {
            $html = view($view, ['currentRoute' => Route::currentRouteName() ?? ''])->render();
        } catch (ViewException $exception) {
            $cause = $exception->getPrevious();
            while ($cause instanceof ViewException) {
                $cause = $cause->getPrevious();
            }

            if (! $cause instanceof RouteNotFoundException && ! $cause instanceof UrlGenerationException) {
                throw $exception;
            }

            report($exception);

            return;
        }

        $document = new DOMDocument();
        $document->loadHTML('<!doctype html><meta charset="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        foreach ($xpath->query('//a[@href]') as $anchor) {
            $url = $anchor->getAttribute('href');
            if (! Str::startsWith($url, url('/').'/')) {
                continue; // Skip JavaScript actions, placeholders and external destinations.
            }

            $label = $xpath->query('.//p | .//*[contains(concat(" ", normalize-space(@class), " "), " odoo-label ")]', $anchor)->item(0);
            $title = Str::squish($label?->textContent ?? $anchor->textContent);
            if ($title === '') {
                continue;
            }

            $icon = $xpath->query('.//i', $anchor)->item(0)?->getAttribute('class');

            yield [
                'title' => $title === 'Dashboard' ? "$category Dashboard" : $title,
                'url' => $url,
                'category' => $category,
                'icon' => $icon ?: 'fas fa-link',
                'aliases' => $title.'|'.$anchor->getAttribute('data-search-aliases'),
            ];
        }
    }

    private function quickActions(User $user): iterable
    {
        // These directly open forms (or a linked sub-list), not sidebar pages.
        $vouchers = [
            ['Payment', 'payment_voucher_create', VoucherType::$PAYMENT_VOUCHER],
            ['Receipt', 'receipt_voucher_create', VoucherType::$COLLECTION_VOUCHER],
            ['Contra', 'contra_voucher_create', VoucherType::$CONTRA_VOUCHER],
            ['Journal', 'journal_voucher_create', VoucherType::$JOURNAL_VOUCHER],
        ];

        if (Route::has('voucher.create') && $user->can('accounts')) {
            foreach ($vouchers as [$name, $permission, $type]) {
                if ($user->can($permission)) {
                    yield [
                        'title' => "Create $name Voucher",
                        'url' => route('voucher.create', ['voucher_type' => $type]),
                        'category' => 'Actions',
                        'icon' => 'fas fa-plus-circle',
                    ];
                }
            }
        }

        if (Route::has('package-orders.index') && $user->can('ecommerce_order')) {
            yield [
                'title' => 'Package Orders',
                'url' => route('package-orders.index'),
                'category' => 'Ecommerce',
                'icon' => 'fas fa-boxes',
            ];
        }
    }

    private function addMatch(array &$matches, array $link, string $query, string $singularQuery): void
    {
        $title = $this->normalize($link['title']);
        $aliases = array_map($this->normalize(...), explode('|', $link['aliases'] ?? ''));
        $searchable = $this->normalize($link['category'].' '.$link['title'].' '.implode(' ', $aliases));
        unset($link['aliases']);

        $rank = match (true) {
            $query === $title => 0,
            $query !== '' && in_array($query, $aliases, true) => 1,
            $query !== '' && Str::startsWith($title, $singularQuery) => 2,
            $query === '' || $this->matchesWords($searchable, $query) => 3,
            default => null,
        };

        if ($rank !== null && $rank < ($matches[$link['url']]['rank'] ?? PHP_INT_MAX)) {
            $matches[$link['url']] = ['rank' => $rank, 'link' => $link];
        }
    }

    private function matchesWords(string $text, string $query): bool
    {
        foreach (explode(' ', $query) as $word) {
            $singular = Str::endsWith($word, 's') && mb_strlen($word) > 3 ? mb_substr($word, 0, -1) : $word;
            if (! str_contains($text, $word) && ! in_array($singular, explode(' ', $text), true)) {
                return false;
            }
        }

        return true;
    }

    private function normalize(string $text): string
    {
        return Str::squish(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', Str::lower($text)) ?? '');
    }
}
