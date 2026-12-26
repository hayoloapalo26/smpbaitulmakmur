<?php

namespace Tests\Feature;

use App\Filament\Staff\Resources\SchoolHolidayResource;
use App\Models\Institution;
use App\Models\SchoolHoliday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SchoolHolidayAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_kurikulum_can_create_holiday_and_notify_all_institution_users(): void
    {
        Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        Role::firstOrCreate(['name' => 'waka_kurikulum', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'guru_mapel', 'guard_name' => 'web']);

        $kurikulum = User::create([
            'name' => 'Waka Kurikulum',
            'username' => 'waka_kurikulum_test',
            'email' => 'kurikulum@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $kurikulum->assignRole('waka_kurikulum');

        $guru = User::create([
            'name' => 'Guru Mapel',
            'username' => 'guru_mapel_holiday',
            'email' => 'guru_holiday@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $guru->assignRole('guru_mapel');

        $this->actingAs($kurikulum);
        $this->assertTrue(SchoolHolidayResource::canAccess());

        $holiday = SchoolHoliday::create([
            'institution_id' => 2,
            'title' => 'Libur Semester Ganjil',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'description' => 'Masuk kembali awal semester genap.',
            'is_active' => true,
        ]);

        $active = SchoolHoliday::getActiveHolidays(2);
        $this->assertCount(1, $active);
        $this->assertEquals($holiday->id, $active->first()->id);

        // Semua user aktif di lembaga menerima notifikasi database
        $this->assertEquals(1, $guru->notifications()->count());
        $this->assertEquals(1, $kurikulum->notifications()->count());
    }
}
