<?php

namespace App\Filament\Pages\Auth;

use App\Services\Reporting\DashboardStatsService;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Throwable;

/**
 * Staff sign-in, in the same layout as the student sign-in. Only the look is
 * ours: checking the password, rate limiting and panel access stay Filament's.
 */
class Login extends FilamentLogin
{
    protected string $view = 'filament.pages.auth.login';

    protected static string $layout = 'filament-panels::components.layout.base';

    public function getHeading(): string|Htmlable|null
    {
        return filled($this->userUndertakingMultiFactorAuthentication)
            ? parent::getHeading()
            : __('panel.login.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return filled($this->userUndertakingMultiFactorAuthentication)
            ? parent::getSubheading()
            : __('panel.login.form_lead');
    }

    protected function getEmailFormComponent(): Component
    {
        /** @var TextInput $field */
        $field = parent::getEmailFormComponent();

        // Focus on desktop only: on a phone it would open the keyboard over the form.
        return $field
            ->autofocus(false)
            ->prefixIcon(Heroicon::OutlinedEnvelope, isInline: true)
            ->extraInputAttributes(['x-init' => "matchMedia('(width >= 64rem)').matches && \$el.focus()"]);
    }

    protected function getPasswordFormComponent(): Component
    {
        /** @var TextInput $field */
        $field = parent::getPasswordFormComponent();

        return $field->prefixIcon(Heroicon::OutlinedLockClosed, isInline: true);
    }

    /**
     * Real catalogue figures for the brand panel, or none when they cannot be read.
     *
     * @return array{titles: int, copies: int}
     */
    protected function getViewData(): array
    {
        try {
            $stats = app(DashboardStatsService::class)->summary();

            return ['titles' => $stats['books'], 'copies' => $stats['available']];
        } catch (Throwable) {
            return ['titles' => 0, 'copies' => 0];
        }
    }
}
