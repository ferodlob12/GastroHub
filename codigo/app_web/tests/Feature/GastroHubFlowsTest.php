<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class GastroHubFlowsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        DB::purge('sqlite');

        $this->createTestSchema();
        $this->seedTestData();
    }

    private function createTestSchema(): void
    {
        Schema::create('business', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('tax_id');
            $t->string('address');
            $t->string('phone');
            $t->decimal('latitude', 10, 7)->default(0);
            $t->decimal('longitude', 10, 7)->default(0);
            $t->string('subscription_plan')->default('pro');
            $t->boolean('is_active')->default(true);
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('allergen', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name')->unique();
            $t->string('icon_name');
        });

        Schema::create('station', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('name');
            $t->unsignedSmallInteger('target_prep_minutes')->default(15);
            $t->boolean('is_active')->default(true);
        });

        Schema::create('employee', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('station_id')->nullable();
            $t->string('full_name');
            $t->string('email');
            $t->string('password_hash');
            $t->string('role');
            $t->decimal('commission_per_km', 6, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('customer', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('full_name');
            $t->string('email');
            $t->string('password_hash');
            $t->string('phone');
            $t->string('delivery_address')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('dining_table', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedSmallInteger('table_number');
            $t->unsignedTinyInteger('capacity')->default(4);
            $t->string('qr_token')->unique();
            $t->boolean('is_active')->default(true);
        });

        Schema::create('category', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('station_id');
            $t->string('name');
            $t->unsignedSmallInteger('display_order')->default(1);
            $t->boolean('is_active')->default(true);
        });

        Schema::create('product', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('category_id');
            $t->string('name');
            $t->string('description')->nullable();
            $t->decimal('price', 8, 2);
            $t->string('image_url')->nullable();
            $t->boolean('is_available')->default(true);
        });

        Schema::create('ingredient', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('name');
            $t->decimal('kcal_per_100g', 7, 2);
        });

        Schema::create('product_ingredient', function (Blueprint $t) {
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('ingredient_id');
            $t->decimal('quantity_grams', 8, 2);
        });

        Schema::create('ingredient_allergen', function (Blueprint $t) {
            $t->unsignedBigInteger('ingredient_id');
            $t->unsignedBigInteger('allergen_id');
        });

        Schema::create('promotion', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('name');
            $t->string('coupon_code')->nullable();
            $t->string('discount_type');
            $t->decimal('discount_value', 8, 2);
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->unsignedInteger('max_uses')->nullable();
            $t->unsignedInteger('current_uses')->default(0);
            $t->boolean('is_active')->default(true);
        });

        Schema::create('gift_card', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('code')->unique();
            $t->decimal('initial_balance', 8, 2);
            $t->decimal('current_balance', 8, 2);
            $t->date('expires_at');
            $t->boolean('is_active')->default(true);
        });

        Schema::create('customer_order', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->unsignedBigInteger('dining_table_id')->nullable();
            $t->unsignedBigInteger('promotion_id')->nullable();
            $t->string('source_channel');
            $t->string('delivery_type');
            $t->string('status')->default('pending');
            $t->string('delivery_address')->nullable();
            $t->decimal('delivery_lat', 10, 7)->nullable();
            $t->decimal('delivery_lng', 10, 7)->nullable();
            $t->decimal('subtotal', 10, 2)->default(0);
            $t->decimal('discount_amount', 10, 2)->default(0);
            $t->decimal('total_amount', 10, 2)->default(0);
            $t->string('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('order_line', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id');
            $t->unsignedBigInteger('product_id');
            $t->unsignedSmallInteger('quantity')->default(1);
            $t->decimal('unit_price', 8, 2);
            $t->string('prep_status')->default('queued');
            $t->string('notes')->nullable();
            $t->dateTime('started_at')->nullable();
            $t->dateTime('ready_at')->nullable();
        });

        Schema::create('payment', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id');
            $t->unsignedBigInteger('gift_card_id')->nullable();
            $t->string('payment_method');
            $t->decimal('amount', 10, 2);
            $t->string('payment_status')->default('pending');
            $t->string('external_reference')->nullable();
            $t->dateTime('paid_at')->nullable();
        });

        Schema::create('review', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->unique();
            $t->unsignedTinyInteger('rating');
            $t->string('comment')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    private function seedTestData(): void
    {
        DB::table('business')->insert([
            'id' => 1,
            'name' => 'Pizzeria & Burger La Plaza',
            'slug' => 'la-plaza',
            'tax_id' => 'B91827364',
            'address' => 'Calle San Pedro 18',
            'phone' => '955842100',
            'is_active' => 1,
        ]);

        DB::table('allergen')->insert([
            ['id' => 1, 'code' => 'gluten', 'name' => 'Cereales con gluten', 'icon_name' => 'wheat'],
            ['id' => 10, 'code' => 'mustard', 'name' => 'Mostaza', 'icon_name' => 'droplet'],
        ]);

        DB::table('station')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Horno de Piedra', 'target_prep_minutes' => 14, 'is_active' => 1],
            ['id' => 2, 'business_id' => 1, 'name' => 'Plancha y Cocina', 'target_prep_minutes' => 12, 'is_active' => 1],
        ]);

        DB::table('dining_table')->insert([
            ['id' => 1, 'business_id' => 1, 'table_number' => 1, 'capacity' => 4, 'qr_token' => 'qr_m1', 'is_active' => 1],
            ['id' => 2, 'business_id' => 1, 'table_number' => 2, 'capacity' => 2, 'qr_token' => 'qr_m2', 'is_active' => 1],
        ]);

        DB::table('category')->insert([
            ['id' => 1, 'business_id' => 1, 'station_id' => 1, 'name' => 'Pizzas Artesanas', 'display_order' => 1, 'is_active' => 1],
            ['id' => 2, 'business_id' => 1, 'station_id' => 2, 'name' => 'Burgers', 'display_order' => 2, 'is_active' => 1],
        ]);

        DB::table('product')->insert([
            ['id' => 1, 'category_id' => 1, 'name' => 'Pizza Margherita', 'description' => 'Clasica', 'price' => 10.50, 'is_available' => 1],
            ['id' => 2, 'category_id' => 2, 'name' => 'Smash Burger', 'description' => 'Con salsa mostaza', 'price' => 12.90, 'is_available' => 1],
        ]);

        DB::table('ingredient')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Masa', 'kcal_per_100g' => 266],
            ['id' => 2, 'business_id' => 1, 'name' => 'Salsa mostaza', 'kcal_per_100g' => 390],
        ]);

        DB::table('product_ingredient')->insert([
            ['product_id' => 1, 'ingredient_id' => 1, 'quantity_grams' => 200],
            ['product_id' => 2, 'ingredient_id' => 2, 'quantity_grams' => 30],
        ]);

        DB::table('ingredient_allergen')->insert([
            ['ingredient_id' => 1, 'allergen_id' => 1],
            ['ingredient_id' => 2, 'allergen_id' => 10],
        ]);

        DB::table('customer')->insert([
            'id' => 1,
            'business_id' => 1,
            'full_name' => 'Lucia Fernandez',
            'email' => 'cliente@laplaza.gastrohub.test',
            'password_hash' => bcrypt('Cliente2627!'),
            'phone' => '654321987',
            'delivery_address' => 'Calle Santa Clara 42',
            'is_active' => 1,
        ]);

        DB::table('promotion')->insert([
            'id' => 1,
            'business_id' => 1,
            'name' => 'Bienvenida 10%',
            'coupon_code' => 'BIENVENIDA10',
            'discount_type' => 'percentage',
            'discount_value' => 10.00,
            'starts_at' => '2026-01-01 00:00:00',
            'ends_at' => '2027-12-31 23:59:59',
            'is_active' => 1,
        ]);

        // Un pedido a domicilio para verificar que NO aparece en /sala
        DB::table('customer_order')->insert([
            'id' => 10,
            'business_id' => 1,
            'customer_id' => null,
            'source_channel' => 'web',
            'delivery_type' => 'delivery',
            'status' => 'ready',
            'delivery_address' => 'Calle Externa 99',
            'subtotal' => 10.50,
            'discount_amount' => 0,
            'total_amount' => 10.50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_line')->insert([
            'order_id' => 10,
            'product_id' => 1,
            'quantity' => 1,
            'unit_price' => 10.50,
            'prep_status' => 'ready',
        ]);
    }

    private function waiterSession(): array
    {
        return [
            'gh_user' => [
                'id' => 2,
                'full_name' => 'Carlos Ruiz',
                'email' => 'camarero@laplaza.gastrohub.test',
                'role' => 'waiter',
                'business_id' => 1,
                'business_name' => 'Pizzeria & Burger La Plaza',
                'business_slug' => 'la-plaza',
                'station_id' => null,
            ],
        ];
    }

    private function cookSession(): array
    {
        return [
            'gh_user' => [
                'id' => 3,
                'full_name' => 'Marta Jimenez',
                'email' => 'cocinero@laplaza.gastrohub.test',
                'role' => 'cook',
                'business_id' => 1,
                'business_name' => 'Pizzeria & Burger La Plaza',
                'business_slug' => 'la-plaza',
                'station_id' => 1,
            ],
        ];
    }

    private function customerSession(): array
    {
        return [
            'gh_user' => [
                'id' => 1,
                'full_name' => 'Lucia Fernandez',
                'email' => 'cliente@laplaza.gastrohub.test',
                'role' => 'customer',
                'business_id' => 1,
                'business_name' => 'Pizzeria & Burger La Plaza',
                'business_slug' => 'la-plaza',
                'station_id' => null,
            ],
        ];
    }

    public function test_public_qr_menu_is_accessible_without_login_and_read_only(): void
    {
        $res = $this->get('/carta');
        $res->assertStatus(200);
        $res->assertSee('Pizzeria &amp; Burger La Plaza', false);
        $res->assertSee('0 excluido(s)');
        $res->assertSee('Pedir a domicilio / recoger');
        $res->assertDontSee('+ Añadir');
        $res->assertDontSee('Tu Pedido');
        $res->assertDontSee('Tu pedido #');
        $res->assertDontSee('allergen-chip excluded');

        $this->get('/carta/la-plaza')->assertStatus(200);
    }

    public function test_pedir_requires_login_and_blocks_waiter(): void
    {
        $this->get('/pedir')->assertRedirect('/login');
        $this->withSession($this->waiterSession())->get('/pedir')->assertStatus(403);
    }

    public function test_waiter_pos_only_shows_dine_in_and_supports_rounds_kitchen_and_charge(): void
    {
        // 1. Vista /sala limpia sin domicilio, sin QR, sin link a Carta QR
        $res = $this->withSession($this->waiterSession())->get('/sala');
        $res->assertStatus(200);
        $res->assertSee('2. Sala TPV');
        $res->assertDontSee('1. Carta QR');
        $res->assertDontSee('LISTO REPARTO');
        $res->assertDontSee('Nuevo QR');
        $res->assertDontSee('pos-table-qr');
        $res->assertDontSee('ACEPTAR');
        $res->assertDontSee('#10'); // Pedido de domicilio no debe aparecer

        // 2. Camarero abre comanda en Mesa 1
        $createRes = $this->withSession($this->waiterSession())
            ->postJson('/sala/comanda', [
                'dining_table_id' => 1,
                'notes' => 'Sin cebolla',
                'items' => [
                    ['product_id' => 1, 'quantity' => 2],
                ],
            ]);
        $createRes->assertStatus(200)->assertJson(['ok' => true, 'is_round' => false]);
        $orderId = $createRes->json('order_id');
        $this->assertEquals(21.00, $createRes->json('total_amount'));

        // 3. Flujo Sala -> Cocina KDS: la linea aparece en /cocina
        $kdsRes = $this->withSession($this->cookSession())->get('/cocina?station_id=1');
        $kdsRes->assertStatus(200);
        $kdsRes->assertSee("PEDIDO #{$orderId}");
        $kdsRes->assertSee('Pizza Margherita');

        // 4. Camarero anade una ronda a Mesa 1 ya ocupada (mismo customer_order)
        $roundRes = $this->withSession($this->waiterSession())
            ->postJson('/sala/comanda', [
                'dining_table_id' => 1,
                'notes' => 'Segunda ronda',
                'items' => [
                    ['product_id' => 2, 'quantity' => 1],
                ],
            ]);
        $roundRes->assertStatus(200)->assertJson([
            'ok' => true,
            'order_id' => $orderId,
            'is_round' => true,
        ]);
        $this->assertEquals(33.90, $roundRes->json('total_amount'));
        $this->assertEquals(2, DB::table('order_line')->where('order_id', $orderId)->where('prep_status', 'queued')->count());

        // 5. Cobrar mesa cierra el pedido (delivered), registra pago y libera la mesa
        $chargeRes = $this->withSession($this->waiterSession())
            ->postJson("/sala/cobrar/{$orderId}", ['payment_method' => 'card_pos']);
        $chargeRes->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertEquals('delivered', DB::table('customer_order')->where('id', $orderId)->value('status'));
        $this->assertEquals(1, DB::table('payment')->where('order_id', $orderId)->where('payment_method', 'card_pos')->count());

        $afterCharge = $this->withSession($this->waiterSession())->get('/sala');
        $afterCharge->assertStatus(200);
        $afterCharge->assertDontSee("#{$orderId}");
    }

    public function test_customer_online_order_tracking_takeaway_stepper_and_review(): void
    {
        // Sin pedido activo: NO muestra bloque de seguimiento ni Mesa 03 (QR)
        $initial = $this->withSession($this->customerSession())->get('/pedir');
        $initial->assertStatus(200);
        $initial->assertSee('0 excluido(s)');
        $initial->assertSee('A domicilio');
        $initial->assertSee('Para recoger');
        $initial->assertDontSee('Mesa 03 (QR)');
        $initial->assertDontSee('Tu pedido #');

        // Crea pedido Para recoger (entra directo a cocina, sin pasar por sala)
        $orderRes = $this->withSession($this->customerSession())
            ->postJson('/pedir', [
                'delivery_type' => 'takeaway',
                'payment_method' => 'stripe_online',
                'coupon_code' => 'BIENVENIDA10',
                'items' => [
                    ['product_id' => 1, 'quantity' => 1],
                ],
            ]);
        $orderRes->assertStatus(200)->assertJson(['ok' => true]);
        $orderId = $orderRes->json('order_id');

        // En /pedir ahora aparece seguimiento SIN "5. En reparto" y SIN "Valorar pedido"
        $tracking = $this->withSession($this->customerSession())->get('/pedir');
        $tracking->assertStatus(200);
        $tracking->assertSee("Tu pedido #{$orderId}");
        $tracking->assertDontSee('5. En reparto');
        $tracking->assertDontSee('Valorar pedido');

        // No aparece en /sala
        $this->withSession($this->waiterSession())->get('/sala')->assertDontSee("#{$orderId}");

        // Cuando pasa a delivered, aparece el boton Valorar pedido y se puede valorar
        DB::table('customer_order')->where('id', $orderId)->update(['status' => 'delivered']);
        $delivered = $this->withSession($this->customerSession())->get('/pedir');
        $delivered->assertStatus(200);
        $delivered->assertSee('Valorar pedido');

        $reviewRes = $this->withSession($this->customerSession())
            ->postJson("/pedir/{$orderId}/valorar", ['rating' => 5, 'comment' => 'Excelente']);
        $reviewRes->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertEquals(1, DB::table('review')->where('order_id', $orderId)->count());
    }
}
