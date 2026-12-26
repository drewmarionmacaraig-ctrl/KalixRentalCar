<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\PaymentSetting;
use App\Models\TelegramSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KalixRentalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        Vehicle::create([
            'name' => 'Toyota Innova 2.8 E',
            'slug' => 'toyota-innova-28-e',
            'brand' => 'Toyota',
            'model' => 'Innova',
            'year' => 2024,
            'plate_number' => 'KLX-1001',
            'category' => 'MPV',
            'transmission' => 'Automatic',
            'seats' => 7,
            'fuel_type' => 'Diesel',
            'daily_rate' => 3500.00,
            'status' => 'available',
            'is_featured' => true,
            'description' => 'Spacious 7-seater diesel MPV.',
        ]);
    }

    public function test_public_pages_render_successfully(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Drive more.')
            ->assertSee('Frequently asked questions')
            ->assertSee('rel="canonical"', false)
            ->assertSee('rel="sitemap"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('name="geo.region" content="PH-PLW"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"AutoRental"', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Browse vehicles')
            ->assertSee('"@type":"ItemList"', false);

        $this->get(route('catalog.index', ['category' => 'SUV']))
            ->assertOk()
            ->assertSee('SUV rentals in Palawan')
            ->assertSee('rel="canonical" href="' . route('catalog.index', ['category' => 'SUV']) . '"', false);

        $this->get(route('catalog.index', ['search' => 'Wigo']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $vehicle = Vehicle::where('status', 'available')->firstOrFail();
        $this->get(route('catalog.show', $vehicle))
            ->assertOk()
            ->assertSee($vehicle->name)
            ->assertSee('content="' . $vehicle->image_url . '"', false)
            ->assertSee('content="product"', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        $this->get(route('booking.checkout', $vehicle))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get(route('inquiry.create'))->assertOk()->assertSee('Send us an inquiry');

        $this->get(route('pages.terms'))->assertOk()->assertSee('Terms of Agreement');
        $this->get(route('pages.privacy'))->assertOk()->assertSee('Data Privacy Policy');
        $this->get(route('pages.cookies'))->assertOk()->assertSee('Cookies Policy');
        $this->get(route('pages.sitemap'))->assertOk()->assertSee('Site Map')->assertSee($vehicle->name);
        $this->get(route('sitemap.xml'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('xmlns:image=', false)
            ->assertSee('<image:loc>' . $vehicle->image_url . '</image:loc>', false);

        $this->get(route('robots.txt'))
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: ' . route('sitemap.xml'));
    }

    public function test_inquiry_submission_persists_to_database(): void
    {
        $response = $this->post(route('inquiry.store'), [
            'name' => 'Test Customer',
            'contact_no' => '0917-123-4567',
            'email' => 'test@example.com',
            'subject' => 'Weekend trip',
            'message' => 'Is the Innova available next Friday?',
        ]);

        $response->assertRedirect(route('inquiry.create'));
        $this->assertDatabaseHas('inquiries', [
            'name' => 'Test Customer',
            'subject' => 'Weekend trip',
        ]);
    }

    public function test_down_payment_percentage_and_fixed_options_work(): void
    {
        $settings = PaymentSetting::current();
        $settings->update(['down_payment_type' => 'percentage', 'down_payment_percentage' => 50]);
        $this->assertEquals(5000.00, $settings->computeDownPayment(10000));

        $settings->update(['down_payment_type' => 'fixed', 'down_payment_fixed_amount' => 5000]);
        $this->assertEquals(5000.00, $settings->computeDownPayment(14000));
        $this->assertEquals(3000.00, $settings->computeDownPayment(3000));
    }

    public function test_full_four_step_booking_flow_and_pdf_download(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $vehicle = Vehicle::where('status', 'available')->firstOrFail();
        $addon = Addon::active()->firstOrFail();

        $pickup = now()->addDays(10)->setTime(9, 0)->format('Y-m-d\TH:i');
        $return = now()->addDays(12)->setTime(9, 0)->format('Y-m-d\TH:i');

        // Step 1: Checkout
        $checkoutRes = $this->post(route('booking.checkout.store', $vehicle), [
            'renter_name' => 'Juan Dela Cruz',
            'contact_no' => '0917-000-1111',
            'email' => 'juan@example.com',
            'drivers_license_no' => 'N01-22-123456',
            'drivers_license_image' => UploadedFile::fake()->image('license.jpg'),
            'government_id_no' => 'PH-99887766',
            'government_id_image' => UploadedFile::fake()->image('gov-id.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'Foton Tagburos, Puerto Princesa',
            'return_location' => 'Foton Tagburos, Puerto Princesa',
            'route_intended_use' => 'El Nido Tour',
            'addons' => [$addon->id],
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
        ]);

        $booking = Booking::where('renter_name', 'Juan Dela Cruz')->firstOrFail();
        $checkoutRes->assertRedirect(route('booking.contract', $booking));

        // Step 2: Contract error state when unchecked
        $this->post(route('booking.contract.accept', $booking), [
            'contract_signature_name' => '',
        ])->assertSessionHasErrors(['agree_terms', 'contract_signature_name']);

        // Step 2: Contract accepted
        $this->post(route('booking.contract.accept', $booking), [
            'agree_terms' => '1',
            'contract_signature_name' => 'Juan Dela Cruz',
        ])->assertRedirect(route('booking.payment', $booking));

        // Step 3: Payment proof upload
        $this->post(route('booking.payment.submit', $booking), [
            'reference_number' => 'GCASH-123456789',
            'proof_image' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertRedirect(route('booking.confirmation', $booking));

        $booking->refresh();
        $this->assertEquals('payment_submitted', $booking->status);

        // Step 4: Confirmation & Contract PDF download
        $this->get(route('booking.confirmation', $booking))->assertOk()->assertSee($booking->booking_code);
        $pdfRes = $this->get(route('booking.contract.pdf', $booking));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }

    public function test_admin_pages_and_extension_conflict_detection(): void
    {
        $admin = User::where('email', 'admin@kalixrental.ph')->firstOrFail();

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard');
        $this->get(route('admin.vehicles.index'))->assertOk();
        $this->get(route('admin.bookings.index'))->assertOk();
        $this->get(route('admin.inquiries.index'))->assertOk();
        $this->get(route('admin.addons.index'))->assertOk();
        $this->get(route('admin.payment-settings.edit'))->assertOk();
        $this->get(route('admin.reports.index'))->assertOk();

        // Create two consecutive bookings on a single-unit vehicle to test extension conflict
        $vehicle = Vehicle::where('name', 'Toyota Innova 2.8 E')->firstOrFail();

        $b1 = Booking::create([
            'booking_code' => 'KLX-TEST-1001',
            'vehicle_id' => $vehicle->id,
            'renter_name' => 'Renter One',
            'contact_no' => '0917-111-1111',
            'drivers_license_no' => 'DL-1',
            'government_id_no' => 'ID-1',
            'primary_driver_name' => 'Renter One',
            'primary_driver_license' => 'DL-1',
            'pickup_datetime' => now()->addDays(20)->setTime(9, 0),
            'return_datetime' => now()->addDays(22)->setTime(9, 0),
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'daily_rate_snapshot' => 3000,
            'total_days' => 2,
            'base_amount' => 6000,
            'total_amount' => 6000,
            'down_payment_amount' => 3000,
            'remaining_balance' => 3000,
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
            'status' => 'rented',
        ]);

        Booking::create([
            'booking_code' => 'KLX-TEST-1002',
            'vehicle_id' => $vehicle->id,
            'renter_name' => 'Renter Two',
            'contact_no' => '0917-222-2222',
            'drivers_license_no' => 'DL-2',
            'government_id_no' => 'ID-2',
            'primary_driver_name' => 'Renter Two',
            'primary_driver_license' => 'DL-2',
            'pickup_datetime' => now()->addDays(23)->setTime(9, 0),
            'return_datetime' => now()->addDays(25)->setTime(9, 0),
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'daily_rate_snapshot' => 3000,
            'total_days' => 2,
            'base_amount' => 6000,
            'total_amount' => 6000,
            'down_payment_amount' => 3000,
            'remaining_balance' => 3000,
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
            'status' => 'confirmed',
        ]);

        // Extending b1 to day 24 overlaps b2 (days 23-25) -> conflict!
        $this->post(route('admin.bookings.extend.store', $b1), [
            'new_return_datetime' => now()->addDays(24)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'rate_per_day' => 3000,
        ])->assertSessionHasErrors('conflict');

        // Vehicle with active booking cannot be deleted; once completed/cancelled it can
        $this->delete(route('admin.vehicles.destroy', $vehicle))
            ->assertSessionHasErrors('vehicle');

        Booking::where('vehicle_id', $vehicle->id)->update(['status' => 'completed']);
        $this->delete(route('admin.vehicles.destroy', $vehicle))
            ->assertRedirect(route('admin.vehicles.index'));
        $this->assertSoftDeleted('vehicles', ['id' => $vehicle->id]);
        $this->assertDatabaseHas('bookings', ['id' => $b1->id]);
        $this->assertEquals($vehicle->name, $b1->fresh()->vehicle->name);

        // Creating a vehicle with Display Name, Model, Class, Fuel, and Units
        $this->post(route('admin.vehicles.store'), [
            'name' => 'Toyota Wigo CVT AT Unit Test',
            'year' => '2025-2026',
            'category' => 'Hatchback',
            'fuel_type' => 'Gasoline',
            'daily_rate' => 1500,
            'units_count' => 2,
            'status' => 'available',
        ])->assertRedirect(route('admin.vehicles.index'));

        $this->assertDatabaseHas('vehicles', [
            'name' => 'Toyota Wigo CVT AT Unit Test',
            'year' => '2025-2026',
            'category' => 'Hatchback',
            'fuel_type' => 'Gasoline',
            'units_count' => 2,
        ]);

        // Multi-unit availability: 2 overlapping bookings succeed; 3rd is blocked
        $multiVehicle = Vehicle::where('name', 'Toyota Wigo CVT AT Unit Test')->firstOrFail();
        $availability = app(\App\Services\AvailabilityService::class);
        $p = now()->addDays(30)->setTime(9, 0);
        $r = now()->addDays(32)->setTime(9, 0);

        Booking::create([
            'booking_code' => 'KLX-UNIT-001',
            'vehicle_id' => $multiVehicle->id,
            'renter_name' => 'Unit One',
            'contact_no' => '0917-100-0001',
            'drivers_license_no' => 'DL-U1',
            'government_id_no' => 'ID-U1',
            'primary_driver_name' => 'Unit One',
            'primary_driver_license' => 'DL-U1',
            'pickup_datetime' => $p,
            'return_datetime' => $r,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'daily_rate_snapshot' => 1500,
            'total_days' => 2,
            'base_amount' => 3000,
            'total_amount' => 3000,
            'down_payment_amount' => 1500,
            'remaining_balance' => 1500,
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
            'status' => 'confirmed',
        ]);

        $this->assertTrue($availability->isVehicleAvailable($multiVehicle, $p, $r));

        Booking::create([
            'booking_code' => 'KLX-UNIT-002',
            'vehicle_id' => $multiVehicle->id,
            'renter_name' => 'Unit Two',
            'contact_no' => '0917-100-0002',
            'drivers_license_no' => 'DL-U2',
            'government_id_no' => 'ID-U2',
            'primary_driver_name' => 'Unit Two',
            'primary_driver_license' => 'DL-U2',
            'pickup_datetime' => $p,
            'return_datetime' => $r,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'daily_rate_snapshot' => 1500,
            'total_days' => 2,
            'base_amount' => 3000,
            'total_amount' => 3000,
            'down_payment_amount' => 1500,
            'remaining_balance' => 1500,
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
            'status' => 'confirmed',
        ]);

        $this->assertFalse($availability->isVehicleAvailable($multiVehicle, $p, $r));
    }

    public function test_vehicle_specific_addons_and_premium_insurance_contract_flow(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::where('email', 'admin@kalixrental.ph')->firstOrFail();
        $innova = Vehicle::where('name', 'Toyota Innova 2.8 E')->firstOrFail();
        $wigo = Vehicle::create([
            'name' => 'Toyota Wigo',
            'slug' => 'toyota-wigo',
            'brand' => 'Toyota',
            'model' => 'Wigo',
            'year' => 2025,
            'category' => 'Hatchback',
            'transmission' => 'Automatic',
            'seats' => 5,
            'fuel_type' => 'Gasoline',
            'daily_rate' => 1500,
            'status' => 'available',
        ]);

        // Admin creates Wigo-specific Premium Insurance (₱500/day)
        $this->actingAs($admin)->post(route('admin.addons.store'), [
            'vehicle_id' => $wigo->id,
            'name' => 'Wigo Premium Insurance',
            'description' => 'Up to ₱200,000 coverage. 20% daily downtime rate.',
            'pricing_type' => 'per_day',
            'price' => 500,
            'is_insurance' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('admin.addons.index'));

        $wigoInsurance = Addon::where('name', 'Wigo Premium Insurance')->firstOrFail();

        // Visible on Wigo detail & checkout, NOT visible on Innova
        $this->get(route('catalog.show', $wigo))->assertOk()->assertSee('Wigo Premium Insurance');
        $this->get(route('catalog.show', $innova))->assertOk()->assertDontSee('Wigo Premium Insurance');

        // Booking Wigo with Wigo Premium Insurance applies ₱500/day & 20% contract clause
        $pickup = now()->addDays(14)->setTime(9, 0)->format('Y-m-d\TH:i');
        $return = now()->addDays(16)->setTime(9, 0)->format('Y-m-d\TH:i');

        $this->post(route('booking.checkout.store', $wigo), [
            'renter_name' => 'Maria Client',
            'contact_no' => '0917-999-8888',
            'drivers_license_no' => 'DL-9988',
            'drivers_license_image' => UploadedFile::fake()->image('dl.jpg'),
            'government_id_no' => 'ID-9988',
            'government_id_image' => UploadedFile::fake()->image('id.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'addons' => [$wigoInsurance->id],
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
        ]);

        $booking = Booking::where('renter_name', 'Maria Client')->firstOrFail();
        // 1000.00 (Wigo insurance 2d) + 300.00 (mandatory 4-wheel Carwash); no delivery fee on office pickup
        $this->assertEquals(1300.00, (float) $booking->addons_amount);
        $this->assertTrue($booking->hasPremiumInsurance());

        // Contract page & PDF include the 20% downtime insurance clause
        $this->get(route('booking.contract', $booking))
            ->assertOk()
            ->assertSee('20% of the daily rental rate')
            ->assertSee('₱200,000');

        $this->get(route('booking.contract.pdf', $booking))->assertOk();

        // Trying to attach Wigo's insurance to Innova is ignored by server-side scoping
        $this->post(route('booking.checkout.store', $innova), [
            'renter_name' => 'Cross Check',
            'contact_no' => '0917-000-0000',
            'drivers_license_no' => 'DL-000',
            'drivers_license_image' => UploadedFile::fake()->image('dl2.jpg'),
            'government_id_no' => 'ID-000',
            'government_id_image' => UploadedFile::fake()->image('id2.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'addons' => [$wigoInsurance->id],
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
        ]);

        $crossBooking = Booking::where('renter_name', 'Cross Check')->firstOrFail();
        // Wigo insurance ignored; only mandatory 4-wheel Carwash (300) applies on office pickup
        $this->assertEquals(300.0, (float) $crossBooking->addons_amount);
        $this->assertFalse($crossBooking->hasPremiumInsurance());

        // Admin can delete add-on without breaking existing bookings
        $this->actingAs($admin)->delete(route('admin.addons.destroy', $wigoInsurance))
            ->assertRedirect(route('admin.addons.index'));
        $this->assertDatabaseMissing('addons', ['id' => $wigoInsurance->id]);
        $this->assertTrue($booking->fresh()->hasPremiumInsurance());
    }

    public function test_fleet_units_are_seven_except_byd_mg_and_jimny(): void
    {
        $singleUnitNames = [
            'MG ZST AT w/ Sunroof',
            'Jimny 3 door',
            'Jimny 5 doors',
            'BYD SEAL 5 w sunroof',
        ];

        $seededFleet = Vehicle::where('name', '!=', 'Toyota Innova 2.8 E')->get();
        $this->assertCount(29, $seededFleet);

        foreach ($seededFleet as $vehicle) {
            $expected = in_array($vehicle->name, $singleUnitNames, true) ? 1 : 7;
            $this->assertSame(
                $expected,
                (int) $vehicle->units_count,
                "Expected {$vehicle->name} to have {$expected} unit(s)."
            );
        }
    }

    public function test_live_unit_availability_across_catalog_detail_checkout_payment_and_admin(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $wigo = Vehicle::where('name', 'Toyota Wigo CVT AT')->firstOrFail();
        $jimny = Vehicle::where('name', 'Jimny 3 door')->firstOrFail();
        $admin = User::where('email', 'admin@kalixrental.ph')->firstOrFail();

        $pickup = now()->addDays(40)->setTime(9, 0);
        $return = now()->addDays(42)->setTime(9, 0);
        $pickupStr = $pickup->format('Y-m-d\TH:i');
        $returnStr = $return->format('Y-m-d\TH:i');

        // 1. Live availability JSON endpoint reflects full fleet initially & rejects invalid date order
        $this->getJson(route('catalog.availability', [
            'vehicle' => $wigo,
            'pickup_datetime' => $pickupStr,
            'return_datetime' => $returnStr,
        ]))->assertOk()->assertJson([
            'valid_dates' => true,
            'total_units' => 7,
            'booked_units' => 0,
            'available_units' => 7,
            'is_available' => true,
        ]);

        $this->getJson(route('catalog.availability', [
            'vehicle' => $wigo,
            'pickup_datetime' => $returnStr,
            'return_datetime' => $pickupStr,
        ]))->assertOk()->assertJson([
            'valid_dates' => false,
            'available_units' => 0,
            'is_available' => false,
        ]);

        // 2. One rented + one confirmed booking reduces Wigo availability from 7 to 5 for overlapping dates
        $this->makeTestBooking($wigo, $pickup, $return, 'rented', 'KLX-LIVE-001');
        $this->makeTestBooking($wigo, $pickup->copy()->addHours(2), $return->copy()->subHours(2), 'confirmed', 'KLX-LIVE-002');

        $this->getJson(route('catalog.availability', [
            'vehicle' => $wigo,
            'pickup_datetime' => $pickupStr,
            'return_datetime' => $returnStr,
        ]))->assertOk()->assertJson([
            'valid_dates' => true,
            'total_units' => 7,
            'booked_units' => 2,
            'available_units' => 5,
            'is_available' => true,
        ]);

        $this->get(route('catalog.index', [
            'pickup_datetime' => $pickupStr,
            'return_datetime' => $returnStr,
            'search' => 'Toyota Wigo CVT AT',
        ]))->assertOk()->assertSee('5 of 7 units available');

        $this->get(route('catalog.show', [
            'vehicle' => $wigo,
            'pickup_datetime' => $pickupStr,
            'return_datetime' => $returnStr,
        ]))->assertOk()->assertSee('5 of 7 units')->assertSee('5 of 7 units available for these dates');

        $this->get(route('booking.checkout', [
            'vehicle' => $wigo,
            'pickup_datetime' => $pickupStr,
            'return_datetime' => $returnStr,
        ]))->assertOk()->assertSee('5 of 7 units available for these dates');

        // Different non-overlapping dates still show all 7 units
        $this->getJson(route('catalog.availability', [
            'vehicle' => $wigo,
            'pickup_datetime' => now()->addDays(50)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'return_datetime' => now()->addDays(52)->setTime(9, 0)->format('Y-m-d\TH:i'),
        ]))->assertOk()->assertJson([
            'available_units' => 7,
            'booked_units' => 0,
        ]);

        // 3. Payment submission re-checks last-unit lock between concurrent pending_payment checkouts
        $pendingA = $this->makeTestBooking($jimny, $pickup, $return, 'pending_payment', 'KLX-RACE-001');
        $pendingB = $this->makeTestBooking($jimny, $pickup, $return, 'pending_payment', 'KLX-RACE-002');

        $this->post(route('booking.payment.submit', $pendingA), [
            'reference_number' => 'REF-A',
            'proof_image' => UploadedFile::fake()->image('proof-a.jpg'),
        ])->assertRedirect(route('booking.confirmation', $pendingA));

        $this->assertEquals('payment_submitted', $pendingA->fresh()->status);

        $this->post(route('booking.payment.submit', $pendingB), [
            'reference_number' => 'REF-B',
            'proof_image' => UploadedFile::fake()->image('proof-b.jpg'),
        ])->assertSessionHasErrors('proof_image');

        $this->assertEquals('pending_payment', $pendingB->fresh()->status);

        // Fully booked 1-unit Jimny shows 0 of 1 on detail & catalog for those dates
        $this->get(route('catalog.show', [
            'vehicle' => $jimny,
            'pickup_datetime' => $pickupStr,
            'return_datetime' => $returnStr,
        ]))->assertOk()->assertSee('Fully booked for these dates (0 of 1 unit available).');

        // 4. Admin fleet table shows live avail, rented, and reserved counts
        $this->actingAs($admin)
            ->get(route('admin.vehicles.index', ['search' => 'Toyota Wigo CVT AT']))
            ->assertOk()
            ->assertSee('6 avail')
            ->assertSee('1 rented')
            ->assertSee('1 reserved');
    }

    public function test_telegram_notifications_across_inquiries_bookings_and_admin_actions(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::where('email', 'admin@kalixrental.ph')->firstOrFail();
        $wigo = Vehicle::where('name', 'Toyota Wigo CVT AT')->firstOrFail();

        $simulateFailure = false;
        Http::fake([
            'https://api.telegram.org/*' => function () use (&$simulateFailure) {
                return $simulateFailure
                    ? Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)
                    : Http::response(['ok' => true, 'result' => ['message_id' => 42]], 200);
            },
        ]);

        // 1. Admin configures Telegram bot token, comma-separated chat IDs, and sends a test alert
        $this->actingAs($admin)
            ->get(route('admin.telegram-settings.edit'))
            ->assertOk()
            ->assertSee('Telegram alerts');

        $this->actingAs($admin)->put(route('admin.telegram-settings.update'), [
            'is_enabled' => '1',
            'bot_token' => '123456:TEST-TOKEN',
            'chat_id' => '111222333, -100444555666',
            'notify_on_inquiry' => '1',
            'notify_on_booking' => '1',
            'notify_on_contract' => '1',
            'notify_on_payment' => '1',
            'notify_on_status_change' => '1',
        ])->assertRedirect();

        // Saved token must remain masked from HTML DOM and preserved on blank update
        $this->actingAs($admin)
            ->get(route('admin.telegram-settings.edit'))
            ->assertOk()
            ->assertSee('masked for security')
            ->assertDontSee('value="123456:TEST-TOKEN"', false);

        $this->actingAs($admin)->put(route('admin.telegram-settings.update'), [
            'is_enabled' => '1',
            'bot_token' => '',
            'chat_id' => '111222333, -100444555666',
            'notify_on_inquiry' => '1',
            'notify_on_booking' => '1',
            'notify_on_contract' => '1',
            'notify_on_payment' => '1',
            'notify_on_status_change' => '1',
        ])->assertRedirect();

        $this->assertSame('123456:TEST-TOKEN', TelegramSetting::current()->fresh()->bot_token);

        $this->actingAs($admin)->post(route('admin.telegram-settings.test'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSentCount(2);

        // 2. Inquiry submission notifies both Telegram chats with HTML-escaped content
        $this->post(route('inquiry.store'), [
            'name' => 'Ana & Ben <VIP>',
            'contact_no' => '0917-555-0101',
            'email' => 'ana@example.com',
            'subject' => 'Wigo Availability <Urgent>',
            'message' => 'Can we pick up tomorrow at 8am?',
            'vehicle_id' => $wigo->id,
        ])->assertRedirect(route('inquiry.create'));

        Http::assertSent(fn ($req) => str_contains($req->url(), 'bot123456:TEST-TOKEN/sendMessage')
            && str_contains($req['text'], 'New Customer Inquiry')
            && str_contains($req['text'], 'Ana &amp; Ben &lt;VIP&gt;')
            && str_contains($req['text'], 'Toyota Wigo CVT AT'));

        // 3. Checkout, Contract Sign, and Payment Proof each trigger Telegram notifications
        $pickup = now()->addDays(60)->setTime(9, 0)->format('Y-m-d\TH:i');
        $return = now()->addDays(62)->setTime(9, 0)->format('Y-m-d\TH:i');

        $this->post(route('booking.checkout.store', $wigo), [
            'renter_name' => 'Carlos Reyes',
            'contact_no' => '0917-888-9999',
            'email' => 'carlos@example.com',
            'drivers_license_no' => 'DL-778899',
            'drivers_license_image' => UploadedFile::fake()->image('dl.jpg'),
            'government_id_no' => 'ID-778899',
            'government_id_image' => UploadedFile::fake()->image('id.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'PPS Airport',
            'return_location' => 'PPS Airport',
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
        ])->assertRedirect();

        $booking = Booking::where('renter_name', 'Carlos Reyes')->firstOrFail();

        $this->post(route('booking.contract.accept', $booking), [
            'agree_terms' => '1',
            'contract_signature_name' => 'Carlos Reyes',
        ])->assertRedirect(route('booking.payment', $booking));

        $this->post(route('booking.payment.submit', $booking), [
            'reference_number' => 'GCASH-TG-999',
            'proof_image' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertRedirect(route('booking.confirmation', $booking));

        Http::assertSent(fn ($req) => str_contains($req['text'], 'New Booking Created') && str_contains($req['text'], $booking->booking_code));
        Http::assertSent(fn ($req) => str_contains($req['text'], 'Rental Agreement Signed') && str_contains($req['text'], 'Carlos Reyes'));
        Http::assertSent(fn ($req) => str_contains($req['text'], 'Payment Proof Uploaded') && str_contains($req['text'], 'GCASH-TG-999'));

        // 4. Admin status actions & inquiry update notify Telegram
        $payment = $booking->payments()->firstOrFail();
        $inquiry = Inquiry::where('name', 'Ana & Ben <VIP>')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.bookings.payments.approve', [$booking, $payment]))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.bookings.rented', $booking), [])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.bookings.extend.store', $booking), [
            'new_return_datetime' => now()->addDays(63)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'rate_per_day' => 1300,
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.bookings.completed', $booking), [])->assertRedirect();
        $this->actingAs($admin)->put(route('admin.inquiries.update', $inquiry), [
            'status' => 'replied',
            'admin_notes' => 'Replied on Viber.',
        ])->assertRedirect();

        Http::assertSent(fn ($req) => str_contains($req['text'], 'Payment Verified &amp; Booking Confirmed'));
        Http::assertSent(fn ($req) => str_contains($req['text'], 'Vehicle Released (Marked as Rented)'));
        Http::assertSent(fn ($req) => str_contains($req['text'], 'Rental Extended'));
        Http::assertSent(fn ($req) => str_contains($req['text'], 'Rental Completed &amp; Returned'));
        Http::assertSent(fn ($req) => str_contains($req['text'], 'Inquiry Status Updated: Replied'));

        // 5. Event toggle disables alerts & API outage never breaks inquiry submission
        TelegramSetting::current()->update(['notify_on_inquiry' => false]);
        $sentBeforeDisable = count(Http::recorded());

        $this->post(route('inquiry.store'), [
            'name' => 'Silent User',
            'contact_no' => '0917-123-0000',
            'subject' => 'Quiet inquiry',
            'message' => 'Should not send to Telegram.',
        ])->assertRedirect(route('inquiry.create'));

        $this->assertCount($sentBeforeDisable, Http::recorded());

        // Enable inquiry alerts again, simulate Telegram outage -> test button fails gracefully, customer form still succeeds
        TelegramSetting::current()->update(['notify_on_inquiry' => true]);
        $simulateFailure = true;

        $this->actingAs($admin)->post(route('admin.telegram-settings.test'))
            ->assertSessionHasErrors('telegram');

        $this->post(route('inquiry.store'), [
            'name' => 'Resilient Customer',
            'contact_no' => '0917-222-3333',
            'subject' => 'Still saves on outage',
            'message' => 'Must succeed even if Telegram rejects.',
        ])->assertRedirect(route('inquiry.create'));

        $this->assertDatabaseHas('inquiries', ['name' => 'Resilient Customer']);
    }

    private function makeTestBooking(
        Vehicle $vehicle,
        \Carbon\Carbon $pickup,
        \Carbon\Carbon $return,
        string $status,
        string $code
    ): Booking {
        return Booking::create([
            'booking_code' => $code,
            'vehicle_id' => $vehicle->id,
            'renter_name' => 'Tester ' . $code,
            'contact_no' => '0917-000-0000',
            'drivers_license_no' => 'DL-' . $code,
            'government_id_no' => 'ID-' . $code,
            'primary_driver_name' => 'Tester ' . $code,
            'primary_driver_license' => 'DL-' . $code,
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'daily_rate_snapshot' => $vehicle->daily_rate,
            'total_days' => 2,
            'base_amount' => (float) $vehicle->daily_rate * 2,
            'total_amount' => (float) $vehicle->daily_rate * 2,
            'down_payment_amount' => (float) $vehicle->daily_rate,
            'remaining_balance' => (float) $vehicle->daily_rate,
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
            'contract_accepted_at' => now(),
            'contract_signature_name' => 'Tester ' . $code,
            'status' => $status,
        ]);
    }

    public function test_security_and_qa_hardening_controls(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::where('email', 'admin@kalixrental.ph')->firstOrFail();
        $jimny = Vehicle::where('name', 'Jimny 3 door')->firstOrFail();

        // 1. Timezone & security response headers
        $this->assertSame('Asia/Manila', config('app.timezone'));
        $homeRes = $this->get(route('home'))->assertOk();
        $homeRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $homeRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        // 2. Invalid/disabled payment method rejected at checkout
        $pickup = now()->addDays(70)->setTime(9, 0)->format('Y-m-d\TH:i');
        $return = now()->addDays(72)->setTime(9, 0)->format('Y-m-d\TH:i');

        $this->post(route('booking.checkout.store', $jimny), [
            'renter_name' => '=CMD("calc")',
            'contact_no' => '+09170001111',
            'drivers_license_no' => 'DL-SEC-1',
            'drivers_license_image' => UploadedFile::fake()->image('dl.jpg'),
            'government_id_no' => 'ID-SEC-1',
            'government_id_image' => UploadedFile::fake()->image('id.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'payment_option' => 'down_payment',
            'payment_method' => 'fake_unapproved_method',
        ])->assertSessionHasErrors('payment_method');

        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->assertEmpty(Storage::disk('public')->allFiles());

        // 3. Valid checkout stores PII on private local disk (not public), and blocks unsigned payment submit
        $this->post(route('booking.checkout.store', $jimny), [
            'renter_name' => '=CMD("calc")',
            'contact_no' => '+09170001111',
            'drivers_license_no' => 'DL-SEC-1',
            'drivers_license_image' => UploadedFile::fake()->image('dl.jpg'),
            'government_id_no' => 'ID-SEC-1',
            'government_id_image' => UploadedFile::fake()->image('id.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
        ])->assertRedirect();

        $booking = Booking::where('drivers_license_no', 'DL-SEC-1')->firstOrFail();
        Storage::disk('local')->assertExists($booking->drivers_license_image_path);
        Storage::disk('local')->assertExists($booking->government_id_image_path);
        Storage::disk('public')->assertMissing($booking->drivers_license_image_path);

        // Cannot skip contract signature
        $this->post(route('booking.payment.submit', $booking), [
            'reference_number' => 'SKIP-CONTRACT',
            'proof_image' => UploadedFile::fake()->image('p.jpg'),
        ])->assertRedirect(route('booking.contract', $booking));

        // Guest cannot access private document or payment proof routes
        $this->get(route('admin.bookings.document', ['booking' => $booking, 'type' => 'license']))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($admin)
            ->get(route('admin.bookings.document', ['booking' => $booking, 'type' => 'license']))
            ->assertOk();

        // Complete contract + payment upload, then verify state guards prevent tampering
        $this->post(route('booking.contract.accept', $booking), [
            'agree_terms' => '1',
            'contract_signature_name' => 'Renter Sig',
        ])->assertRedirect(route('booking.payment', $booking));

        $this->post(route('booking.payment.submit', $booking), [
            'reference_number' => 'REF-SEC-1',
            'proof_image' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertRedirect(route('booking.confirmation', $booking));

        $payment = $booking->payments()->firstOrFail();
        Storage::disk('local')->assertExists($payment->proof_image_path);
        Storage::disk('public')->assertMissing($payment->proof_image_path);

        $this->actingAs($admin)
            ->get(route('admin.bookings.payment-proof', ['booking' => $booking, 'payment' => $payment]))
            ->assertOk();

        // Failed concurrent checkout on full Jimny must leave no orphan ID uploads
        $beforeCount = count(Storage::disk('local')->allFiles());
        $this->post(route('booking.checkout.store', $jimny), [
            'renter_name' => 'Blocked User',
            'contact_no' => '0917-111-2222',
            'drivers_license_no' => 'DL-BLOCK',
            'drivers_license_image' => UploadedFile::fake()->image('dl-block.jpg'),
            'government_id_no' => 'ID-BLOCK',
            'government_id_image' => UploadedFile::fake()->image('id-block.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
        ])->assertSessionHasErrors('pickup_datetime');

        $this->assertCount($beforeCount, Storage::disk('local')->allFiles());

        // Cross-booking scoped payment approval returns 404 & invalid booking status transitions fail
        $otherBooking = $this->makeTestBooking($jimny, now()->addDays(80), now()->addDays(82), 'confirmed', 'KLX-OTHER-99');
        $this->actingAs($admin)
            ->post(route('admin.bookings.payments.approve', [$otherBooking, $payment]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.bookings.completed', $otherBooking))
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->post(route('booking.contract.accept', $otherBooking), [
                'agree_terms' => '1',
                'contract_signature_name' => 'Tamper',
            ])->assertRedirect(route('booking.confirmation', $otherBooking));

        $this->assertNotEquals('Tamper', $otherBooking->fresh()->contract_signature_name);

        // 4. CSV export escapes formula injection prefixes
        $csvRes = $this->actingAs($admin)->get(route('admin.reports.export'))->assertOk();
        $csvBody = $csvRes->streamedContent();
        $this->assertStringContainsString("'=CMD", $csvBody);
        $this->assertStringContainsString("'+09170001111", $csvBody);

        // 5. Admin password update works and brute-force login throttle triggers after 5 failures
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('Change Password');

        $this->actingAs($admin)->put(route('admin.account.password.update'), [
            'current_password' => 'password',
            'password' => 'KalixSecure2026!',
            'password_confirmation' => 'KalixSecure2026!',
        ])->assertSessionHas('success');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertDontSee('default seeded password');

        $this->post(route('admin.logout'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => 'admin@kalixrental.ph',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@kalixrental.ph',
            'password' => 'KalixSecure2026!',
        ])->assertSessionHasErrors('email');
    }

    public function test_mandatory_addons_payment_details_and_admin_approval_race_guards(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::firstOrFail();

        // 1. Admin edits Delivery Fee rate to 650; verify Office Pickup = no delivery fee, Vehicle Delivery = mandatory 650 delivery fee
        $deliveryAddon = Addon::where('is_delivery_fee', true)->firstOrFail();
        $this->actingAs($admin)->put(route('admin.addons.update', $deliveryAddon), [
            'applies_to_scope' => 'all',
            'name' => $deliveryAddon->name,
            'description' => $deliveryAddon->description,
            'pricing_type' => 'flat',
            'price' => 650,
            'is_delivery_fee' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('admin.addons.index'));

        $moto = Vehicle::where('category', 'Motorcycle')->firstOrFail();
        $car = Vehicle::where('name', 'BYD SEAL 5 w sunroof')->firstOrFail(); // 1-unit 4-wheel car

        $pickup = now()->addDays(20)->setTime(9, 0)->format('Y-m-d\TH:i');
        $return = now()->addDays(22)->setTime(9, 0)->format('Y-m-d\TH:i');

        // Motorcycle Office Pickup -> 0 addons (no Carwash, no Delivery Fee even if tampered in addons[])
        $this->post(route('booking.checkout.store', $moto), [
            'renter_name' => 'Moto Pickup Rider',
            'contact_no' => '0917-111-0000',
            'drivers_license_no' => 'DL-MOTOP',
            'drivers_license_image' => UploadedFile::fake()->image('dlp.jpg'),
            'government_id_no' => 'ID-MOTOP',
            'government_id_image' => UploadedFile::fake()->image('idp.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'fulfillment_type' => 'pickup',
            'pickup_location' => 'Foton Tagburos, Puerto Princesa',
            'return_location' => 'Foton Tagburos, Puerto Princesa',
            'addons' => [$deliveryAddon->id],
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
        ]);
        $motoPickupBooking = Booking::where('renter_name', 'Moto Pickup Rider')->firstOrFail();
        $this->assertEquals(0.00, (float) $motoPickupBooking->addons_amount);

        // Motorcycle Vehicle Delivery -> enforces mandatory Delivery (650) and excludes 4-wheel Carwash
        $this->post(route('booking.checkout.store', $moto), [
            'renter_name' => 'Moto Rider',
            'contact_no' => '0917-111-2222',
            'drivers_license_no' => 'DL-MOTO',
            'drivers_license_image' => UploadedFile::fake()->image('dl.jpg'),
            'government_id_no' => 'ID-MOTO',
            'government_id_image' => UploadedFile::fake()->image('id.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'fulfillment_type' => 'delivery',
            'pickup_location' => 'Puerto Princesa Airport',
            'return_location' => 'PPS',
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
        ]);

        $motoBooking = Booking::where('renter_name', 'Moto Rider')->firstOrFail();
        $this->assertEquals(650.00, (float) $motoBooking->addons_amount);

        // 4-wheel Vehicle Delivery initially picks Credit Card (+6% fee), then switches to GCash on Step 3 with Sent From = BDO
        $this->post(route('booking.checkout.store', $car), [
            'renter_name' => 'Car Renter A',
            'contact_no' => '0917-333-4444',
            'drivers_license_no' => 'DL-CARA',
            'drivers_license_image' => UploadedFile::fake()->image('dl-a.jpg'),
            'government_id_no' => 'ID-CARA',
            'government_id_image' => UploadedFile::fake()->image('id-a.jpg'),
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'fulfillment_type' => 'delivery',
            'pickup_location' => 'Astoria Palawan Hotel',
            'return_location' => 'PPS',
            'payment_option' => 'down_payment',
            'payment_method' => 'credit_card',
        ]);

        $bookingA = Booking::where('renter_name', 'Car Renter A')->firstOrFail();
        $this->assertEquals(950.00, (float) $bookingA->addons_amount);
        $this->assertGreaterThan(0.0, (float) $bookingA->processing_fee);

        // 2. Sign contract, then switch payment method from credit_card -> gcash on Step 3 & submit Sent From details
        $this->post(route('booking.contract.accept', $bookingA), [
            'agree_terms' => '1',
            'contract_signature_name' => 'Car Renter A',
        ])->assertRedirect(route('booking.payment', $bookingA));

        $this->post(route('booking.payment.submit', $bookingA), [
            'payment_method' => 'gcash',
            'sender_method' => 'BDO',
            'sender_name' => 'Car Renter A',
            'reference_number' => 'GCASH-778899',
            'proof_image' => UploadedFile::fake()->image('proof-a.jpg'),
        ])
            ->assertRedirect(route('booking.confirmation', $bookingA))
            ->assertSessionHas('auto_download_contract', true);

        $bookingA->refresh();
        $this->assertEquals('gcash', $bookingA->payment_method);
        $this->assertEquals(0.00, (float) $bookingA->processing_fee);

        $this->get(route('booking.confirmation', $bookingA))
            ->assertOk()
            ->assertSee('BDO')
            ->assertSee('GCash')
            ->assertSee('0907-883-8861')
            ->assertSee('GCASH-778899');

        $this->actingAs($admin)->get(route('admin.bookings.show', $bookingA))
            ->assertOk()
            ->assertSee('Sent From:')
            ->assertSee('BDO')
            ->assertSee('Sent To:')
            ->assertSee('GCash')
            ->assertSee('0907-883-8861');

        // 3. Rejecting proof shows clear recovery state on confirmation & payment pages, and prevents double-confirming 1-unit car
        $paymentA = $bookingA->payments()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.bookings.payments.reject', [$bookingA, $paymentA]), [
            'rejection_reason' => 'Screenshot blurry, please re-upload.',
        ])->assertSessionHas('success');

        $this->get(route('booking.confirmation', $bookingA->fresh()))
            ->assertOk()
            ->assertSee('Payment proof required')
            ->assertSee('Screenshot blurry, please re-upload.')
            ->assertSee('Upload Payment Proof Now');

        $this->get(route('booking.payment', $bookingA->fresh()))
            ->assertOk()
            ->assertSee('Screenshot blurry, please re-upload.');

        // If another booking now occupies the 1-unit BYD Seal 5, approving an unverified payment on bookingA is blocked
        $pendingPaymentA = $bookingA->payments()->create([
            'payment_type' => 'down_payment',
            'payment_method' => 'gcash',
            'amount' => $bookingA->amount_due_now,
            'reference_number' => 'LATE-REF',
            'proof_image_path' => 'payment-proofs/fake.jpg',
            'status' => 'pending',
        ]);

        Booking::create([
            'booking_code' => Booking::generateCode(),
            'vehicle_id' => $car->id,
            'renter_name' => 'Confirmed Winner',
            'contact_no' => '0917-555-6666',
            'drivers_license_no' => 'DL-WIN',
            'government_id_no' => 'ID-WIN',
            'primary_driver_name' => 'Confirmed Winner',
            'primary_driver_license' => 'DL-WIN',
            'pickup_datetime' => $pickup,
            'return_datetime' => $return,
            'pickup_location' => 'PPS',
            'return_location' => 'PPS',
            'daily_rate_snapshot' => $car->daily_rate,
            'total_days' => 2,
            'base_amount' => 5600,
            'addons_amount' => 950,
            'processing_fee' => 0,
            'total_amount' => 6550,
            'down_payment_amount' => 3275,
            'remaining_balance' => 3275,
            'payment_option' => 'down_payment',
            'payment_method' => 'gcash',
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.payments.approve', [$bookingA, $pendingPaymentA]))
            ->assertSessionHasErrors('payment');

        $this->assertNotEquals('confirmed', $bookingA->fresh()->status);

        // 4. Cannot disable all payment methods when Credit Card is also disabled
        $methodsPayload = [];
        foreach (\App\Models\PaymentMethod::all() as $pm) {
            $methodsPayload[$pm->id] = [
                'name' => $pm->name,
                'account_name' => $pm->account_name,
                'account_number' => $pm->account_number,
                'instructions' => $pm->instructions,
                // is_enabled omitted (disabled)
            ];
        }

        $this->actingAs($admin)->put(route('admin.payment-settings.update'), [
            'credit_card_fee_percentage' => 6,
            'down_payment_type' => 'percentage',
            'down_payment_percentage' => 50,
            'down_payment_fixed_amount' => 5000,
            'methods' => $methodsPayload,
        ])->assertSessionHasErrors('methods');
    }

    public function test_admin_maintenance_break_switch_turns_public_site_off_and_back_on(): void
    {
        $this->seed();
        $admin = User::firstOrFail();

        // Guest cannot toggle maintenance break
        $this->put(route('admin.site-settings.maintenance'), [
            'maintenance_mode' => '1',
        ])->assertRedirect(route('admin.login'));

        // Public site is live initially
        $this->get(route('home'))->assertOk();

        // Admin turns ON Maintenance Break with custom message & ETA
        $this->actingAs($admin)->put(route('admin.site-settings.maintenance'), [
            'maintenance_mode' => '1',
            'maintenance_title' => 'Fleet Upgrade Break',
            'maintenance_message' => 'Updating 2026 fleet inventory. Call 0907-883-8861.',
            'maintenance_eta' => 'Back at 5:00 PM',
        ])->assertSessionHas('success');

        // Admin portal & robots.txt remain accessible
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Maintenance ON');
        $this->get(route('robots.txt'))->assertOk();

        // Logged-in Admin can preview live public site via ?preview=1
        $this->actingAs($admin)->get('/?preview=1')
            ->assertOk()
            ->assertSee('Admin Preview Mode');

        // Public visitors receive 503 Maintenance Break page across public routes
        $this->post(route('admin.logout'));

        $this->get(route('home'))
            ->assertStatus(503)
            ->assertHeader('Retry-After', '3600')
            ->assertSee('Fleet Upgrade Break')
            ->assertSee('Back at 5:00 PM')
            ->assertSee('0907-883-8861');

        $this->get(route('catalog.index'))->assertStatus(503);
        $this->get(route('inquiry.create'))->assertStatus(503);

        // Admin login remains accessible while site is offline
        $this->get(route('admin.login'))->assertOk();

        // Admin turns OFF Maintenance Break -> site returns 200 OK immediately
        $this->actingAs($admin)->put(route('admin.site-settings.maintenance'), [
            'maintenance_mode' => '0',
        ])->assertSessionHas('success');

        $this->post(route('admin.logout'));
        $this->get(route('home'))->assertOk();
    }
}
