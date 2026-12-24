<?php

use Database\Seeders\InvitationTemplateSeeder;

test('giua muon ngan vi sao preview renders timeline repeater and section attributes', function () {
    $this->seed(InvitationTemplateSeeder::class);
    $response = $this->get('/xem-thu/giua-muon-ngan-vi-sao');

    $response->assertStatus(200);
    $response->assertSee('data-mayhen-section="timeline"', false);
    $response->assertSee('data-sync-target="timeline.0.time"', false);
    $response->assertSee('data-sync-target="timeline.0.title"', false);
    $response->assertSee('17:30');
    $response->assertSee('Đón khách');
    $response->assertSee('data-mayhen-section="hero,couple"', false);
    $response->assertSee('data-mayhen-section="album,gallery"', false);
    $response->assertSee('data-mayhen-section="gift"', false);
});

test('giua muon ngan vi sao editor renders timeline default values', function () {
    $this->seed(InvitationTemplateSeeder::class);
    $response = $this->get('/tao-thiep?template=giua-muon-ngan-vi-sao');

    $response->assertStatus(200);
    $response->assertSee('17:30');
    $response->assertSee('Đón khách');
    $response->assertSee('18:00');
    $response->assertSee('Cử hành hôn lễ');
});
