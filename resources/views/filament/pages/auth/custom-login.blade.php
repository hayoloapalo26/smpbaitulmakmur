<x-filament-panels::page.simple class="bmos-login" heading="Masuk ke sistem">
    <x-slot name="subheading">
        Gunakan akun Baitul Makmur Anda untuk melanjutkan.

        @if (filament()->hasRegistration())
            {{ __('filament-panels::pages/auth/login.actions.register.before') }}
            {{ $this->registerAction }}
        @endif
    </x-slot>

    <div class="bmos-login-brand">
        <span class="bmos-brand-mark">
            <img src="{{ asset('images/logo-bmos-new.jpg') }}" alt="" />
        </span>
        <div>
            <p class="bmos-login-institution">
                {{ $portalPanel ? config("institution_portal.$portalPanel.name") : filament()->getBrandName() }}
            </p>
            <p class="bmos-login-title">Sistem Informasi Manajemen Sekolah</p>
        </div>
    </div>

    <div class="bmos-login-content">
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, scopes: $this->getRenderHookScopes()) }}

        <x-filament-panels::form id="form" wire:submit="authenticate">
            {{ $this->form }}

            <x-filament-panels::form.actions
                :actions="$this->getCachedFormActions()"
                :full-width="$this->hasFullWidthFormActions()"
            />
        </x-filament-panels::form>

        <div class="bmos-login-help">
            <a href="{{ route('institutions.portal') }}">← Pilih lembaga lain</a>
            <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="bmos-login-help-icon" />
            <div>
                <p>Butuh bantuan masuk?</p>
                <a href="https://wa.me/6282322672548?text={{ rawurlencode("Assalamu'alaikum Admin Sistem Informasi Baitul Makmur, saya mengalami kendala saat login ke sistem: ") }}"
                   target="_blank"
                   rel="noopener noreferrer">
                    WhatsApp Admin · 082322672548
                </a>
            </div>
        </div>

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, scopes: $this->getRenderHookScopes()) }}
    </div>
</x-filament-panels::page.simple>
