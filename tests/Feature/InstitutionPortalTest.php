<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\CustomLogin;
use App\Models\Institution;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class InstitutionPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_lists_all_seven_login_destinations(): void
    {
        $response = $this->get('/')->assertOk();

        foreach (['yayasan', 'kbtk', 'sd', 'staff', 'smk', 'ma', 'ponpes'] as $panel) {
            $url = route("filament.$panel.auth.login", ['portal' => 1]);
            $response->assertSee($url);
            $this->get($url)->assertOk()->assertSee(config("institution_portal.$panel.name"));
        }
    }

    public function test_school_selection_checks_membership_before_setting_session(): void
    {
        $school = Institution::firstOrCreate(['slug' => 'sd'], ['name' => 'SDI Baitul Makmur']);
        $user = User::factory()->create([
            'username' => 'portal-test',
            'institution_id' => $school->id,
            'password' => Hash::make('portal-password'),
            'is_active' => true,
        ]);
        $credentials = ['login' => $user->username, 'password' => 'portal-password'];

        Filament::setCurrentPanel(Filament::getPanel('smk'));
        Livewire::withQueryParams(['portal' => 1])->test(CustomLogin::class)
            ->fillForm($credentials)->call('authenticate')->assertHasErrors(['data.login']);
        $this->assertGuest();

        Filament::setCurrentPanel(Filament::getPanel('sd'));
        Livewire::withQueryParams(['portal' => 1])->test(CustomLogin::class)
            ->fillForm($credentials)->call('authenticate')->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
        $this->assertEquals($school->id, session('active_institution_id'));
    }
}
