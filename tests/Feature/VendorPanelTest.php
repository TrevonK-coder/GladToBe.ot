<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VendorWithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_unapproved_vendor_is_redirected_to_pending_page(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'vendor_store_name' => 'Pending Vendor',
            'vendor_approved_at' => null,
        ]);

        $response = $this->actingAs($vendor)->get(route('vendor.dashboard'));

        $response->assertRedirect(route('vendor.pending'));
    }

    public function test_approved_vendor_with_incomplete_profile_is_redirected_to_profile_before_dashboard(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'vendor_store_name' => 'Incomplete Vendor',
            'vendor_approved_at' => now(),
            'vendor_profile_image' => null,
            'vendor_cover_image' => null,
            'vendor_shop_location' => null,
            'vendor_payout_method' => null,
            'vendor_payout_phone' => null,
        ]);

        $response = $this->actingAs($vendor)->get(route('vendor.dashboard'));

        $response->assertRedirect(route('vendor.profile'));
    }

    public function test_vendor_profile_update_persists_shop_location(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'vendor_store_name' => 'Vendor A',
            'vendor_approved_at' => now(),
            'vendor_profile_image' => 'storage/vendors/profile/a.jpg',
            'vendor_cover_image' => 'storage/vendors/cover/a.jpg',
            'vendor_shop_location' => 'Old',
            'vendor_payout_method' => 'mpesa',
            'vendor_payout_phone' => '254700000000',
        ]);

        $response = $this->actingAs($vendor)->put(route('vendor.profile.update'), [
            'name' => 'Vendor A',
            'vendor_store_name' => 'Vendor A Store',
            'vendor_shop_location' => 'Nairobi CBD',
            'vendor_tagline' => 'Tagline',
            'vendor_bio' => 'Bio',
            'vendor_instagram' => '@vendor',
            'vendor_whatsapp' => '254700000000',
            'vendor_website' => 'https://example.com',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'id' => $vendor->id,
            'vendor_shop_location' => 'Nairobi CBD',
        ]);
    }

    public function test_wallet_rejects_withdrawal_when_amount_exceeds_available_balance(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'vendor_store_name' => 'Vendor B',
            'vendor_approved_at' => now(),
            'vendor_profile_image' => 'storage/vendors/profile/b.jpg',
            'vendor_cover_image' => 'storage/vendors/cover/b.jpg',
            'vendor_shop_location' => 'Nairobi',
            'vendor_payout_method' => 'mpesa',
            'vendor_payout_phone' => '254711111111',
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.wallet.withdrawals.store'), [
            'amount' => 1000,
            'note' => 'Withdraw now',
        ]);

        $response->assertSessionHasErrors('amount');
    }

    public function test_vendor_can_mark_notifications_read_and_read_all(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'vendor_store_name' => 'Vendor C',
            'vendor_approved_at' => now(),
        ]);

        $notificationId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notificationId,
            'type' => 'TestNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $vendor->id,
            'data' => json_encode(['title' => 'Test', 'message' => 'Hello'], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $single = $this->actingAs($vendor)->postJson(route('vendor.notifications.read', ['notification' => $notificationId]));
        $single->assertOk()->assertJson(['success' => true]);

        $notificationId2 = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notificationId2,
            'type' => 'TestNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $vendor->id,
            'data' => json_encode(['title' => 'Test2', 'message' => 'Hello2'], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $all = $this->actingAs($vendor)->postJson(route('vendor.notifications.readAll'));
        $all->assertOk()->assertJson(['success' => true, 'unread_count' => 0]);
    }

    public function test_admin_must_provide_payout_reference_on_withdrawal_approval(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $vendor = User::factory()->create([
            'role' => 'vendor',
            'vendor_store_name' => 'Vendor D',
            'vendor_approved_at' => now(),
        ]);

        $withdrawal = VendorWithdrawalRequest::query()->create([
            'user_id' => $vendor->id,
            'amount' => 5000,
            'payout_method' => 'mpesa',
            'payout_phone' => '254722222222',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.withdrawals.status.update', ['withdrawalRequest' => $withdrawal->id]), [
            'status' => 'approved',
            'payout_reference' => '',
        ]);

        $response->assertSessionHasErrors('payout_reference');
    }
}
