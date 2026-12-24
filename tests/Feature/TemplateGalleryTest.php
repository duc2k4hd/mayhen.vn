<?php

use Database\Seeders\InvitationTemplateSeeder;

test('template gallery page renders successfully with preview modal and pan elements', function () {
    $this->seed(InvitationTemplateSeeder::class);

    $response = $this->get(route('templates.index'));

    $response->assertStatus(200);
    $response->assertSee('mayhen_templates_grid', false);
    $response->assertSee('mayhen_home_showcase_pan_wrap', false);
    $response->assertSee('data-mayhen-showcase-peek-btn', false);
    $response->assertSee('mayhen_home_showcase_modal', false);
    $response->assertSee('mayhen_home_showcase_modal_iframe', false);
});
