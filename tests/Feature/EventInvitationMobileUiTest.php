<?php

declare(strict_types=1);

test('event invitation preview page renders responsive topbar, ambient layer, quick rail and quick action deck', function (): void {
    $response = $this->get('/thiep-su-kien/xem-thu/tet-doan-vien-sum-vay');

    $response->assertOk()
        ->assertSee('id="mayhenEventPreviewRoot"', false)
        ->assertSee('id="mayhenEventAmbientLayer"', false)
        ->assertSee('id="mayhenEventFloatingToast"', false)
        ->assertSee('mayhen_event_stage_quick_rail', false)
        ->assertSee('data-event-toggle-envelope', false)
        ->assertSee('data-event-toggle-ambient', false)
        ->assertSee('data-event-toggle-large-text', false)
        ->assertSee('mayhen_event_dock_quick_grid', false)
        ->assertSee('data-open-event-popup="rsvp"', false)
        ->assertSee('data-open-event-popup="gift"', false)
        ->assertSee('data-event-share-card', false)
        ->assertSee('calendar.google.com/calendar/render?action=TEMPLATE', false)
        ->assertSee('data-copy-event-bank', false);
});

test('event invitation without gift qr hides gift tile while keeping quick actions', function (): void {
    $response = $this->get('/thiep-su-kien/xem-thu/tot-nghiep-cham-toi-uoc-mo');

    $response->assertOk()
        ->assertSee('data-open-event-popup="rsvp"', false)
        ->assertSee('calendar.google.com/calendar/render?action=TEMPLATE', false)
        ->assertSee('data-event-share-card', false)
        ->assertSeeInOrder(['id="evtPreviewGiftQrBox"', 'style="display: none;"'], false);
});

test('event invitation studio renders 4-button mobile modebar and instant switcher search', function (): void {
    $response = $this->get('/thiep-su-kien/tao-thu/tet-doan-vien-sum-vay');

    $response->assertOk()
        ->assertSee('mayhen_event_studio_mobile_modebar', false)
        ->assertSee('data-mobile-view-btn="edit"', false)
        ->assertSee('data-mobile-view-btn="stage"', false)
        ->assertSee('data-event-toggle-envelope', false)
        ->assertSee('data-trigger-magic-shuffle', false)
        ->assertSee('id="evtSwitcherSearchInput"', false)
        ->assertSee('data-switcher-search=', false);
});

test('event invitation hub page renders cleanly', function (): void {
    $this->get('/thiep-su-kien')
        ->assertOk()
        ->assertSee('mayhen_event_hub_wrapper', false);
});

test('event invitation css enforces pure vanilla gpu animations, border-box and reduced motion support', function (): void {
    $css = file_get_contents(public_path('assets/client/css/pages/event-invitations.css'));

    expect($css)
        ->toContain('box-sizing: border-box;')
        ->toContain('@keyframes mayhenEventPaperSheen')
        ->toContain('@keyframes mayhenEventContentCascade')
        ->toContain('@keyframes mayhenEventParticleDrift')
        ->toContain('@media (prefers-reduced-motion: reduce)')
        ->not->toContain('box-shadow: 0 26px 56px');
});
