<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Item;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Roles
        $warehouseRole = Role::create([
            'name' => 'warehouse_staff',
            'display_name' => 'Warehouse Staff',
            'description' => 'Can record daily inventory',
        ]);

        $managerRole = Role::create([
            'name' => 'manager',
            'display_name' => 'Manager',
            'description' => 'Can view reports and manage items',
        ]);

        $adminRole = Role::create([
            'name' => 'admin',
            'display_name' => 'Administrator',
            'description' => 'Full system access',
        ]);

        // Create Permissions
        $permissions = [
            ['name' => 'record_inventory', 'display_name' => 'Record Inventory'],
            ['name' => 'view_inventory', 'display_name' => 'View Inventory'],
            ['name' => 'manage_items', 'display_name' => 'Manage Items'],
            ['name' => 'view_reports', 'display_name' => 'View Reports'],
            ['name' => 'manage_users', 'display_name' => 'Manage Users'],
        ];

        foreach ($permissions as $permData) {
            $perm = Permission::create($permData);
            
            // Assign permissions to roles
            if (in_array($perm->name, ['record_inventory', 'view_inventory'])) {
                $warehouseRole->permissions()->attach($perm->id);
            }
            
            if (in_array($perm->name, ['manage_items', 'view_reports', 'view_inventory'])) {
                $managerRole->permissions()->attach($perm->id);
            }
            
            // Admin gets all permissions
            $adminRole->permissions()->attach($perm->id);
        }

        // Create Users
        $warehouse = User::create([
            'name' => 'John Warehouse',
            'email' => 'warehouse@example.com',
            'password' => Hash::make('password'),
            'phone' => '1234567890',
            'is_active' => true,
        ]);
        $warehouse->roles()->attach($warehouseRole->id);

        $manager = User::create([
            'name' => 'Jane Manager',
            'email' => 'manager@example.com',
            'password' => Hash::make('password'),
            'phone' => '0987654321',
            'is_active' => true,
        ]);
        $manager->roles()->attach($managerRole->id);

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'phone' => '1122334455',
            'is_active' => true,
        ]);
        $admin->roles()->attach($adminRole->id);

        // Create Sample Items - COMMENTED OUT
        // Items will be imported from the uploaded Reference Table
        // which uses ATC codes as primary keys
        
        /* 
        $items = [
            // Sample items removed - import from reference table instead
        ];

        foreach ($items as $itemData) {
            Item::create($itemData);
        }
        */

        $this->command->info('Database seeded successfully!');
        $this->command->info('Warehouse Login: warehouse@example.com / password');
        $this->command->info('Manager Login: manager@example.com / password');
        $this->command->info('Admin Login: admin@example.com / password');
        
        // Seed inventory and consumption data (2024-2025)
        $this->command->newLine();
        $this->command->info('Seeding inventory and consumption data...');
        $this->call(InventoryConsumptionSeeder::class);
    }
}
