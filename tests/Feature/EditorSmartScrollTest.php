<?php

use Database\Seeders\InvitationTemplateSeeder;

test('invitation editor renders 10 canonical stepper tabs and dual channel scroll script', function () {
    $this->seed(InvitationTemplateSeeder::class);
    $response = $this->get('/tao-thiep?template=giua-muon-ngan-vi-sao');

    $response->assertStatus(200);
    $response->assertSee('data-mayhen-step="1"', false);
    $response->assertSee('data-mayhen-step="2"', false);
    $response->assertSee('data-mayhen-step="10"', false);
    $response->assertSee('data-section-id="hero"', false);
    $response->assertSee('data-section-id="story"', false);
    $response->assertSee('data-section-id="gift"', false);
    $response->assertSee('assets/client/js/pages/editor.js', false);
    $response->assertSee('mayhen_editor_preview_iframe', false);
});

test('invitation template embed mode includes realtime editor bridge and scroll APIs', function () {
    $this->seed(InvitationTemplateSeeder::class);
    $response = $this->get('/xem-thu/giua-muon-ngan-vi-sao?embed=1&mode=editor');

    $response->assertStatus(200);
    $response->assertSee('mayhen_embed_mode', false);
    $response->assertSee('window.__mayhenScrollToSection', false);
    $response->assertSee('window.__mayhenScrollToTarget', false);
    $response->assertSee('window.__mayhenSmoothScroll', false);
    $response->assertSee('MAYHEN_SCROLL_TO_SECTION', false);
    $response->assertSee('MAYHEN_SCROLL_TO_TARGET', false);
    $response->assertSee('mayhen_editor_target_highlight', false);

    // Bắt buộc tuân thủ 100% Hệ thống Class BEM chuẩn theo SKILL.md
    $response->assertSee('mayhen_invitation_hero', false);
    $response->assertSee('mayhen_invitation_story', false);
    $response->assertSee('mayhen_invitation_parents', false);
    $response->assertSee('mayhen_invitation_countdown_calendar', false);
    $response->assertSee('mayhen_invitation_events', false);
    $response->assertSee('mayhen_invitation_timeline', false);
    $response->assertSee('mayhen_invitation_dresscode', false);
    $response->assertSee('mayhen_invitation_gallery', false);
    $response->assertSee('mayhen_invitation_gift', false);
    $response->assertSee('mayhen_invitation_interactive_ending', false);

    // Tuyệt đối không chứa các class rác, class băm tự chế
    $response->assertDontSee('ladoifji894yfv', false);
    $response->assertDontSee('ladjihe38udhd', false);
    $response->assertDontSee('jeowinids483fr', false);
    $response->assertDontSee('ksnvo949dudf', false);
});
