<?php

test('guest can submit contact form successfully', function () {
    $response = $this->post(route('contact.submit'), [
        'name' => 'Nguyễn Minh Quân & Lê Hoàng Yến',
        'phone' => '0988776655',
        'email' => 'quan.yen@gmail.com',
        'wedding_date' => now()->addMonths(3)->toDateString(),
        'quantity' => '100-250',
        'need' => 'print-high-end',
        'message' => 'Mình cần in giấy mỹ thuật dập nổi viền ép kim sang trọng.',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('contact_success', true);

    $this->assertDatabaseHas('contacts', [
        'name' => 'Nguyễn Minh Quân & Lê Hoàng Yến',
        'phone' => '0988776655',
        'need' => 'print-high-end',
        'status' => 'new',
    ]);
});

test('contact form returns json when requested', function () {
    $response = $this->postJson(route('contact.submit'), [
        'name' => 'Phạm Hồng Đăng',
        'phone' => '0912345678',
        'need' => 'visit-studio',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $this->assertDatabaseHas('contacts', [
        'name' => 'Phạm Hồng Đăng',
        'phone' => '0912345678',
        'need' => 'visit-studio',
    ]);
});

test('contact submission validates required fields', function () {
    $response = $this->post(route('contact.submit'), [
        'name' => '',
        'phone' => '',
        'need' => '',
    ]);

    $response->assertSessionHasErrors(['name', 'phone', 'need']);
});

test('honeypot trap prevents spam bot without saving to database', function () {
    $response = $this->post(route('contact.submit'), [
        'name' => 'Spam Bot Lead',
        'phone' => '0999999999',
        'need' => 'print-fast',
        'company_fax_trap' => 'bot-filled-secret-field',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseMissing('contacts', [
        'name' => 'Spam Bot Lead',
    ]);
});
