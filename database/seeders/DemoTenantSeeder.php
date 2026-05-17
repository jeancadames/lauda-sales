<?php

namespace Database\Seeders;

use App\Enums\BillingMode;
use App\Enums\InvoiceTemplate;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        // === Tenant 1: POS Directo (tienda pequeña) ===
        $direct = Tenant::create([
            'business_name' => 'Tienda Demo Directo',
            'legal_name' => 'Tienda Demo Directo SRL',
            'tax_id' => '101000001',
            'email' => 'contacto@demo-direct.test',
            'phone' => '+1 809 555 0100',
            'address' => 'Av. Principal #100',
            'city' => 'Santo Domingo',
            'country' => 'DO',
            'currency' => 'DOP',
            'tax_rate' => 18.00,
            'billing_mode' => BillingMode::Direct,
            'invoice_template' => InvoiceTemplate::Standard,
            'is_active' => true,
            'onboarded_at' => now(),
        ]);

        $this->seedUsers($direct, [
            ['Demo Owner', 'owner@demo.test', UserRole::Owner],
            ['Demo Admin', 'admin@demo.test', UserRole::Admin],
            ['Vendedor Uno', 'seller@demo.test', UserRole::Seller],
        ]);

        $this->seedTenantData($direct);

        // === Tenant 2: Mostrador → Caja (supermercado) ===
        $counter = Tenant::create([
            'business_name' => 'Super Demo Caja',
            'legal_name' => 'Super Demo Caja SRL',
            'tax_id' => '101000002',
            'email' => 'contacto@demo-counter.test',
            'phone' => '+1 809 555 0200',
            'address' => 'Calle Comercial #200',
            'city' => 'Santiago',
            'country' => 'DO',
            'currency' => 'DOP',
            'tax_rate' => 18.00,
            'billing_mode' => BillingMode::Counter,
            'invoice_template' => InvoiceTemplate::Supermarket,
            'is_active' => true,
            'onboarded_at' => now(),
        ]);

        $this->seedUsers($counter, [
            ['Super Owner', 'owner@super.test', UserRole::Owner],
            ['Super Admin', 'admin@super.test', UserRole::Admin],
            ['Facturador', 'clerk@super.test', UserRole::Clerk],
            ['Cajero', 'cashier@super.test', UserRole::Cashier],
        ]);

        $this->seedTenantData($counter);

        $this->command->info('--------------------------------------------');
        $this->command->info(' Cuentas de prueba (contraseña: password)    ');
        $this->command->info('--------------------------------------------');
        $this->command->info(' POS Directo:');
        $this->command->info('   owner@demo.test  / admin@demo.test  / seller@demo.test');
        $this->command->info(' Mostrador→Caja:');
        $this->command->info('   owner@super.test / admin@super.test');
        $this->command->info('   clerk@super.test / cashier@super.test');
        $this->command->info('--------------------------------------------');
    }

    /** @param array<int, array{0:string,1:string,2:UserRole}> $users */
    protected function seedUsers(Tenant $tenant, array $users): void
    {
        foreach ($users as [$name, $email, $role]) {
            User::create([
                'tenant_id' => $tenant->id,
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('password'),
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
    }

    protected function seedTenantData(Tenant $tenant): void
    {
        // Activamos el scope temporalmente para que las factories asignen tenant_id.
        TenantContext::set($tenant);

        Product::factory()->count(25)->create(['tenant_id' => $tenant->id]);
        Customer::factory()->count(10)->create(['tenant_id' => $tenant->id]);
        Supplier::factory()->count(5)->create(['tenant_id' => $tenant->id]);

        TenantContext::clear();
    }
}
