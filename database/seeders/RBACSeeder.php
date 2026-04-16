<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Organization;
use App\Models\Faculty;
use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RBACSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Ma'lumotlarni tozalash
        Schema::disableForeignKeyConstraints();
        DB::table('activity_logs')->truncate();
        DB::table('attendances')->truncate();
        DB::table('users')->truncate();
        DB::table('groups')->truncate();
        DB::table('departments')->truncate();
        DB::table('faculties')->truncate();
        DB::table('organizations')->truncate();
        Schema::enableForeignKeyConstraints();

        // 2. SuperAdminlar (Kamida 3 ta)
        User::factory(3)->superadmin()->create(['password' => bcrypt('password')]);
        
        User::factory()->create([
            'name' => 'Asosiy Super Admin',
            'email' => 'superadmin@example.com',
            'password' => bcrypt('password'),
            'role' => 'superadmin',
            'organization_id' => null
        ]);

        // 3. OTMlar (Oliy Ta'lim Muassasalari)
        $orgNames = [
            'Toshkent Axborot Texnologiyalari Universiteti', 
            'O\'zbekiston Milliy Universiteti', 
            'Toshkent Davlat Iqtisodiyot Universiteti',
            'Toshkent Davlat Texnika Universiteti',
            'O\'zbekiston Davlat Jahon Tillari Universiteti',
            'Toshkent Tibbiyot Akademiyasi'
        ];
        
        // Tasodifiy 3 tadan 6 tagacha OTM tanlash
        $countOrgs = rand(3, 6); 
        $selectedOrgs = fake()->randomElements($orgNames, $countOrgs);

        foreach ($selectedOrgs as $index => $orgName) {
            $org = Organization::create([
                'name' => $orgName,
                'slug' => Str::slug($orgName) . '-' . ($index + 1),
                'address' => 'Toshkent shahri, ' . fake()->streetAddress(),
            ]);

            // Har bir OTM uchun Predictable Admin va Auditorlar
            User::factory()->create([
                'name' => "Admin - " . $org->name,
                'email' => "admin" . ($index + 1) . "@example.com",
                'password' => bcrypt('password'),
                'role' => 'admin',
                'organization_id' => $org->id
            ]);

            User::factory()->create([
                'name' => "Auditor - " . $org->name,
                'email' => "auditor" . ($index + 1) . "@example.com",
                'password' => bcrypt('password'),
                'role' => 'auditor',
                'organization_id' => $org->id
            ]);

            // Qo'shimcha xodimlar
            User::factory(2)->admin()->create(['organization_id' => $org->id, 'password' => bcrypt('password')]);
            User::factory(1)->auditor()->create(['organization_id' => $org->id, 'password' => bcrypt('password')]);
            User::factory(3)->officer()->create(['organization_id' => $org->id, 'password' => bcrypt('password')]);

            // 4. Strukturani shakllantirish (Fakultet -> Kafedra)
            $facultyCount = rand(3, 6);
            $faculties = Faculty::factory($facultyCount)->create(['organization_id' => $org->id]);

            foreach ($faculties as $faculty) {
                $deptCount = rand(3, 6);
                Department::factory($deptCount)->create(['faculty_id' => $faculty->id]);
            }
        }
    }
}
