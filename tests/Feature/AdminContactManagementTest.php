<?php

use App\Models\Contact;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'email' => 'admin_contact_test@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->manager = User::factory()->create([
        'email' => 'manager_contact_test@mayhen.vn',
        'role' => 'manager',
    ]);

    $this->staff = User::factory()->create([
        'email' => 'staff_contact_test@mayhen.vn',
        'role' => 'staff',
    ]);

    $this->customer = User::factory()->create([
        'email' => 'customer_contact_test@mayhen.vn',
        'role' => 'customer',
    ]);
});

test('unauthenticated or regular user cannot access admin contacts', function () {
    $response = $this->get(route('admin.contacts.index'));
    $response->assertRedirect(route('admin.login'));

    $response = $this->actingAs($this->customer)->get(route('admin.contacts.index'));
    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors('email');
});

test('admin can view contacts list and filter by status', function () {
    Contact::create([
        'name' => 'Lê Thanh Bình',
        'phone' => '0933221100',
        'need' => 'print-high-end',
        'status' => 'new',
    ]);

    Contact::create([
        'name' => 'Trần Ngọc Trâm',
        'phone' => '0977665544',
        'need' => 'visit-studio',
        'status' => 'converted',
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.contacts.index'));

    $response->assertStatus(200);
    $response->assertSee('Lê Thanh Bình');
    $response->assertSee('Trần Ngọc Trâm');

    // Lọc chỉ lead mới
    $filterResponse = $this->actingAs($this->admin)->get(route('admin.contacts.index', ['status' => 'new']));
    $filterResponse->assertStatus(200);
    $filterResponse->assertSee('Lê Thanh Bình');
    $filterResponse->assertDontSee('Trần Ngọc Trâm');
});

test('manager can update contact status, assigned staff and notes', function () {
    $contact = Contact::create([
        'name' => 'Võ Đình Phong',
        'phone' => '0911223344',
        'need' => 'combo-online',
        'status' => 'new',
    ]);

    $response = $this->actingAs($this->manager)->put(route('admin.contacts.update', $contact->id), [
        'status' => 'consulting',
        'assigned_to' => $this->staff->id,
        'admin_notes' => 'Khách đã hẹn chiều thứ 7 đến showroom xem bản in dập nổi.',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('contacts', [
        'id' => $contact->id,
        'status' => 'consulting',
        'assigned_to' => $this->staff->id,
        'admin_notes' => 'Khách đã hẹn chiều thứ 7 đến showroom xem bản in dập nổi.',
    ]);

    $fresh = $contact->fresh();
    expect($fresh->contacted_at)->not->toBeNull();
});

test('manager can delete contact lead', function () {
    $contact = Contact::create([
        'name' => 'Spam Test Lead',
        'phone' => '0900000000',
        'need' => 'partner',
        'status' => 'new',
    ]);

    $response = $this->actingAs($this->manager)->delete(route('admin.contacts.destroy', $contact->id));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('contacts', [
        'id' => $contact->id,
    ]);
});
