<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Tenant 1 ─────────────────────────────────────────────────
        $tenantA = Tenant::create([
            'name'      => 'A Company',
            'slug'      => 'a company',
            'is_active' => true,
        ]);

        $adminA = User::create([
            'tenant_id' => $tenantA->id,
            'name'      => 'Abanoub Admin',
            'email'     => 'Abanoub@gmail.com',
            'password'  => Hash::make('123456789'),
            'role'      => 'admin',
        ]);

        $memberA = User::create([
            'tenant_id' => $tenantA->id,
            'name'      => 'Bob Member',
            'email'     => 'bob@gmail.com',
            'password'  => Hash::make('123456789'),
            'role'      => 'member',
        ]);

        // Tasks for Tenant A
        Task::create([
            'tenant_id'   => $tenantA->id,
            'user_id'     => $adminA->id,
            'assigned_to' => $memberA->id,
            'title'       => 'Design system architecture',
            'description' => 'Draft the high-level architecture for the new platform.',
            'status'      => 'todo',
            'due_date'    => now()->addDays(7),
        ]);

        Task::create([
            'tenant_id'   => $tenantA->id,
            'user_id'     => $adminA->id,
            'assigned_to' => $adminA->id,
            'title'       => 'Write API documentation',
            'description' => 'Document all REST endpoints using OpenAPI spec.',
            'status'      => 'in_progress',
            'due_date'    => now()->addDays(3),
        ]);

        Task::create([
            'tenant_id'   => $tenantA->id,
            'user_id'     => $memberA->id,
            'assigned_to' => null,
            'title'       => 'Set up CI/CD pipeline',
            'description' => 'Configure GitHub Actions for automated testing and deployment.',
            'status'      => 'done',
            'due_date'    => now()->subDay(),
        ]);

        // ─── Tenant 2 (data isolation demo) ────────────────────────────
        $tenantB = Tenant::create([
            'name'      => 'B Company',
            'slug'      => 'b company',
            'is_active' => true,
        ]);

        $adminB = User::create([
            'tenant_id' => $tenantB->id,
            'name'      => 'Mina Admin',
            'email'     => 'mina@gmail.com',
            'password'  => Hash::make('123456789'),
            'role'      => 'admin',
        ]);

        Task::create([
            'tenant_id'   => $tenantB->id,
            'user_id'     => $adminB->id,
            'assigned_to' => $adminB->id,
            'title'       => 'Beta Startup: Onboarding Flow',
            'description' => 'Build the user onboarding sequence.',
            'status'      => 'todo',
            'due_date'    => now()->addDays(14),
        ]);

        $this->command->info(' Seeded: 2 tenants, 3 users, 4 tasks.');
    }
}
