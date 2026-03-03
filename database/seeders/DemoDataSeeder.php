<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Admin Organization ────────────────────────────────
        $admin = User::where('email', 'admin@saas-app.test')->first();

        $adminOrg = Organization::firstOrCreate(
            ['slug' => 'saas-admin-hq'],
            ['name' => 'SaaS Admin HQ']
        );

        if ($admin && !$adminOrg->users()->where('user_id', $admin->id)->exists()) {
            $adminOrg->users()->attach($admin->id, ['role' => 'owner']);
        }

        // ─── Customer 1: Demo Workspace ────────────────────────
        $customer = User::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Demo Customer',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $customer->assignRole('org-owner');

        $org1 = Organization::firstOrCreate(
            ['slug' => 'demo-workspace'],
            ['name' => 'Demo Workspace']
        );

        if (!$org1->users()->where('user_id', $customer->id)->exists()) {
            $org1->users()->attach($customer->id, ['role' => 'owner']);
        }

        // Team members for Demo Workspace
        $members = [
            ['name' => 'Alice Johnson', 'email' => 'alice@example.com', 'role' => 'admin'],
            ['name' => 'Bob Williams', 'email' => 'bob@example.com', 'role' => 'member'],
            ['name' => 'Carol Davis', 'email' => 'carol@example.com', 'role' => 'member'],
            ['name' => 'David Brown', 'email' => 'david@example.com', 'role' => 'member'],
        ];

        foreach ($members as $memberData) {
            $user = User::firstOrCreate(
                ['email' => $memberData['email']],
                [
                    'name' => $memberData['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $user->assignRole($memberData['role'] === 'admin' ? 'org-admin' : 'org-member');

            if (!$org1->users()->where('user_id', $user->id)->exists()) {
                $org1->users()->attach($user->id, ['role' => $memberData['role']]);
            }
        }

        // Projects for Demo Workspace
        $projects1 = [
            ['name' => 'Website Redesign', 'description' => 'Complete overhaul of the marketing website with new branding.', 'status' => 'active'],
            ['name' => 'Mobile App MVP', 'description' => 'Build and launch the first version of our iOS/Android app.', 'status' => 'active'],
            ['name' => 'API Integration Hub', 'description' => 'Central integration layer for third-party services (Stripe, Twilio, SendGrid).', 'status' => 'active'],
            ['name' => 'Customer Portal v2', 'description' => 'Self-service portal for customers to manage accounts and invoices.', 'status' => 'active'],
            ['name' => 'Analytics Dashboard', 'description' => 'Real-time analytics dashboard with charts and KPI tracking.', 'status' => 'active'],
            ['name' => 'E-commerce Module', 'description' => 'Product catalog, cart, and checkout flow integration.', 'status' => 'draft'],
            ['name' => 'Email Campaign System', 'description' => 'Automated email campaigns with templates and scheduling.', 'status' => 'draft'],
            ['name' => 'Legacy DB Migration', 'description' => 'Migrate data from old PostgreSQL instance to new schema.', 'status' => 'archived'],
            ['name' => 'Brand Style Guide', 'description' => 'Design system documentation and component library.', 'status' => 'archived'],
            ['name' => 'Security Audit 2025', 'description' => 'Annual penetration testing and vulnerability assessment.', 'status' => 'active'],
        ];

        foreach ($projects1 as $p) {
            Project::firstOrCreate(
                ['organization_id' => $org1->id, 'name' => $p['name']],
                $p
            );
        }

        // ─── Customer 2: Acme Corp ─────────────────────────────
        $customer2 = User::firstOrCreate(
            ['email' => 'john@acme.com'],
            [
                'name' => 'John Smith',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $customer2->assignRole('org-owner');

        $org2 = Organization::firstOrCreate(
            ['slug' => 'acme-corp'],
            ['name' => 'Acme Corp']
        );

        if (!$org2->users()->where('user_id', $customer2->id)->exists()) {
            $org2->users()->attach($customer2->id, ['role' => 'owner']);
        }

        $acmeMembers = [
            ['name' => 'Sarah Connor', 'email' => 'sarah@acme.com', 'role' => 'admin'],
            ['name' => 'Mike Chen', 'email' => 'mike@acme.com', 'role' => 'member'],
        ];

        foreach ($acmeMembers as $m) {
            $user = User::firstOrCreate(
                ['email' => $m['email']],
                [
                    'name' => $m['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $user->assignRole($m['role'] === 'admin' ? 'org-admin' : 'org-member');

            if (!$org2->users()->where('user_id', $user->id)->exists()) {
                $org2->users()->attach($user->id, ['role' => $m['role']]);
            }
        }

        $projects2 = [
            ['name' => 'Acme Platform Rewrite', 'description' => 'Full platform rewrite from PHP to Laravel.', 'status' => 'active'],
            ['name' => 'Payment Gateway', 'description' => 'Multi-provider payment processing system.', 'status' => 'active'],
            ['name' => 'Inventory System', 'description' => 'Real-time inventory tracking across warehouses.', 'status' => 'draft'],
            ['name' => 'CRM Integration', 'description' => 'Salesforce and HubSpot bidirectional sync.', 'status' => 'active'],
            ['name' => 'Reporting Module', 'description' => 'Automated weekly/monthly report generation.', 'status' => 'active'],
        ];

        foreach ($projects2 as $p) {
            Project::firstOrCreate(
                ['organization_id' => $org2->id, 'name' => $p['name']],
                $p
            );
        }

        // ─── Customer 3: Starter Co ────────────────────────────
        $customer3 = User::firstOrCreate(
            ['email' => 'emma@starter.io'],
            [
                'name' => 'Emma Wilson',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $customer3->assignRole('org-owner');

        $org3 = Organization::firstOrCreate(
            ['slug' => 'starter-co'],
            ['name' => 'Starter Co']
        );

        if (!$org3->users()->where('user_id', $customer3->id)->exists()) {
            $org3->users()->attach($customer3->id, ['role' => 'owner']);
        }

        $projects3 = [
            ['name' => 'Landing Page', 'description' => 'Marketing landing page for product launch.', 'status' => 'active'],
            ['name' => 'MVP Backend', 'description' => 'Core API for the minimum viable product.', 'status' => 'active'],
            ['name' => 'User Research', 'description' => 'Customer interviews and survey analysis.', 'status' => 'archived'],
        ];

        foreach ($projects3 as $p) {
            Project::firstOrCreate(
                ['organization_id' => $org3->id, 'name' => $p['name']],
                $p
            );
        }
    }
}
