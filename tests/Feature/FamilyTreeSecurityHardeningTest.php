<?php

use App\Models\FamilyTree;
use App\Models\User;
use App\Services\FamilyTreeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create([
        'email' => 'family.security@mayhen.test',
        'password' => Hash::make('Secret123456'),
        'role' => 'customer',
    ]);
});

test('người dùng thật xuất bản gia phả hợp lệ hoạt động mượt mà và khử trùng lượt xem F5', function () {
    $validWebp = 'data:image/webp;base64,'.base64_encode('RIFFxxxxWEBPVP8 ');

    $res = $this->actingAs($this->user)->postJson(route('family_tree.publish'), [
        'title' => 'Gia Phả Họ Nguyễn Hợp Lệ',
        'family_surname' => 'Nguyễn',
        'template_style' => 'hoang-kim-tu-duong',
        'layout_mode' => 'vertical',
        'visibility' => 'public',
        'members' => [
            [
                'id' => 'm1',
                'name' => 'Nguyễn Văn Tổ',
                'gender' => 'M',
                'generation' => 1,
                'birth_order' => 1,
                'avatar_url' => $validWebp,
                'parent_ids' => [],
                'spouse_ids' => ['m2'],
            ],
            [
                'id' => 'm2',
                'name' => 'Trần Thị Mẫu',
                'gender' => 'F',
                'generation' => 1,
                'birth_order' => 2,
                'parent_ids' => [],
                'spouse_ids' => ['m1'],
            ],
            [
                'id' => 'm3',
                'name' => 'Nguyễn Văn Con',
                'gender' => 'M',
                'generation' => 2,
                'birth_order' => 1,
                'parent_ids' => ['m1', 'm2'],
                'spouse_ids' => [],
            ],
        ],
    ]);

    $res->assertOk()->assertJsonPath('success', true);
    $slug = $res->json('slug');
    $tree = FamilyTree::where('slug', $slug)->firstOrFail();

    expect($tree->members_json)->toHaveCount(3);
    expect($tree->members_json[0]['avatar_url'])->toBe($validWebp);

    // Spam F5 3 lần từ cùng IP chỉ tăng view_count đúng 1 lần
    $this->get(route('family_tree.show', $slug))->assertOk();
    $this->get(route('family_tree.show', $slug))->assertOk();
    $this->get(route('family_tree.show', $slug))->assertOk();

    expect($tree->fresh()->view_count)->toBe(1);
});

test('chặn ngay bom dung lượng payload vượt 2.5MB bằng HTTP 413', function () {
    $hugeBody = json_encode([
        'title' => 'Payload Bomb',
        'template_style' => 'hoang-kim-tu-duong',
        'members' => [['id' => 'm1', 'name' => 'A', 'bio' => str_repeat('X', 2_700_000)]],
    ]);

    $res = $this->actingAs($this->user)->call(
        'POST',
        route('family_tree.publish'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_LENGTH' => (string) strlen((string) $hugeBody),
        ],
        (string) $hugeBody
    );

    $res->assertStatus(413)->assertJsonPath('success', false);
});

test('từ chối gia phả vượt quá 500 thành viên bằng HTTP 422', function () {
    $members = [];
    for ($i = 1; $i <= FamilyTreeService::MAX_MEMBERS + 1; $i++) {
        $members[] = ['id' => 'm'.$i, 'name' => 'Thành viên '.$i, 'generation' => 1];
    }

    $res = $this->actingAs($this->user)->postJson(route('family_tree.publish'), [
        'title' => 'Gia Phả Spam Quá 500 Người',
        'template_style' => 'hoang-kim-tu-duong',
        'members' => $members,
    ]);

    $res->assertStatus(422)->assertJsonValidationErrors(['members']);
});

test('làm sạch tuyệt đối SVG XSS, ảnh quá cỡ, trùng ID, phình mảng parent_ids và phá vòng lặp cha con', function () {
    $service = app(FamilyTreeService::class);
    $svgXss = 'data:image/svg+xml;base64,'.base64_encode('<svg onload="alert(1)"></svg>');
    $oversizedAvatar = 'data:image/webp;base64,'.str_repeat('A', FamilyTreeService::MAX_AVATAR_BYTES + 2000);

    $sanitized = $service->sanitizeMembers([
        [
            'id' => 'a',
            'name' => '<b>Người A</b>',
            'avatar_url' => $svgXss,
            'parent_ids' => array_fill(0, 50, 'b'),
            'spouse_ids' => ['b', 'b', 'c', 'd', 'e', 'f', 'g', 'h'],
        ],
        [
            'id' => 'a', // Trùng ID phải bị loại
            'name' => 'Người A Giả Mạo',
        ],
        [
            'id' => 'b',
            'name' => 'Người B',
            'avatar_url' => $oversizedAvatar,
            'parent_ids' => ['a'], // Tạo vòng lặp a -> b -> a
            'spouse_ids' => [],
        ],
        ['id' => 'c', 'name' => 'Người C'],
        ['id' => 'd', 'name' => 'Người D'],
        ['id' => 'e', 'name' => 'Người E'],
        ['id' => 'f', 'name' => 'Người F'],
        ['id' => 'g', 'name' => 'Người G'],
        ['id' => 'h', 'name' => 'Người H'],
    ]);

    // Trùng ID 'a' bị bỏ -> còn 8 thành viên duy nhất
    expect($sanitized)->toHaveCount(8);

    $byId = collect($sanitized)->keyBy('id');
    expect($byId['a']['name'])->toBe('Người A');
    expect($byId['a']['avatar_url'])->toBe('');
    expect($byId['b']['avatar_url'])->toBe('');
    expect(count($byId['a']['parent_ids']))->toBeLessThanOrEqual(FamilyTreeService::MAX_PARENTS_PER_MEMBER);
    expect(count($byId['a']['spouse_ids']))->toBeLessThanOrEqual(FamilyTreeService::MAX_SPOUSES_PER_MEMBER);

    // Không còn vòng lặp giữa a và b
    $aHasB = in_array('b', $byId['a']['parent_ids'], true);
    $bHasA = in_array('a', $byId['b']['parent_ids'], true);
    expect($aHasB && $bHasA)->toBeFalse();
});

test('gia phả khóa mật khẩu không lộ thành viên trong HTML trước khi mở khóa và chống brute-force', function () {
    $tree = FamilyTree::create([
        'user_id' => $this->user->id,
        'slug' => 'gia-pha-mat-khau-test',
        'title' => 'Gia Phả Bảo Mật',
        'template_style' => 'hoang-kim-tu-duong',
        'layout_mode' => 'vertical',
        'intro_chronicle' => 'Nội dung bí mật nội bộ dòng họ',
        'visibility' => 'password',
        'access_password' => Hash::make('matkhau123'),
        'is_published' => true,
        'members_json' => [
            ['id' => 'm1', 'name' => 'Cụ Tổ Bí Mật 999', 'generation' => 1],
        ],
    ]);

    // Khách chưa mở khóa không thể thấy tên thành viên hay phả ký trong HTML source
    $this->get(route('family_tree.show', $tree->slug))
        ->assertOk()
        ->assertDontSee('Cụ Tổ Bí Mật 999')
        ->assertDontSee('Nội dung bí mật nội bộ dòng họ');

    // Thử sai mật khẩu 8 lần -> lần 9 bị chặn rate limit
    for ($i = 0; $i < 8; $i++) {
        $this->post(route('family_tree.unlock', $tree->slug), ['password' => 'sai-mat-khau'])
            ->assertSessionHasErrors('password');
    }

    $blockedRes = $this->post(route('family_tree.unlock', $tree->slug), ['password' => 'matkhau123']);
    $blockedRes->assertSessionHasErrors('password');
    expect(session('errors')->first('password'))->toContain('quá nhiều lần');
});

test('lưu và làm sạch chuẩn xác phả học Việt Nam đa thê, settings_json, 6 mẫu và bố cục quạt tròn fan', function () {
    $res = $this->actingAs($this->user)->postJson(route('family_tree.publish'), [
        'title' => 'Đại Tộc Phả Họ Hoàng V2',
        'family_surname' => 'Hoàng',
        'ancestral_hall' => 'Từ Đường Cổ • Huế',
        'template_style' => 'sac-phong-hoang-trieu',
        'layout_mode' => 'fan',
        'visibility' => 'public',
        'settings' => [
            'scroll_motto' => '<b>ĐỨC LƯU QUANG</b>',
            'scroll_sub' => 'Công đức tổ tiên',
            'couplet_left' => 'Tổ tông công đức thiên niên thịnh',
            'couplet_right' => 'Tử hiếu tôn hiền vạn đại vinh',
            'ancestral_hall_map' => 'javascript:alert(1)',
            'founded_year' => '1890',
            'compiler_name' => 'Trưởng tộc Hoàng Nam',
            'line_style' => 'curved',
            'node_density' => 'compact',
            'branches' => [
                ['name' => 'Chi Trưởng', 'color' => '#85182A'],
                ['name' => 'Chi Nhì', 'color' => 'not-a-color'],
            ],
        ],
        'members' => [
            [
                'id' => 't1',
                'name' => 'Hoàng Công Tổ',
                'courtesy_name' => 'Phúc Thiện',
                'posthumous_name' => 'Trung Đạo Phủ Quân',
                'title_role' => 'thuy_to',
                'lineage_type' => 'noi_toc',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'M',
                'generation' => 1,
                'birth_order' => 1,
                'is_alive' => false,
                'birth_solar' => '1900',
                'death_solar' => '1978',
                'death_anniversary' => '15/08',
                'burial_maps_url' => 'javascript:evil()',
                'spouse_ids' => ['t2', 't3'],
                'spouse_relations' => [
                    ['id' => 't2', 'type' => 'chinh_that', 'year' => '1922', 'note' => ''],
                    ['id' => 't3', 'type' => 'ke_that', 'year' => '1938', 'note' => ''],
                ],
            ],
            [
                'id' => 't2',
                'name' => 'Lê Thị Cả',
                'title_role' => 'chinh_that',
                'lineage_type' => 'dau_re',
                'gender' => 'F',
                'generation' => 1,
                'spouse_ids' => ['t1'],
            ],
            [
                'id' => 't3',
                'name' => 'Trần Thị Kế',
                'title_role' => 'ke_that',
                'lineage_type' => 'dau_re',
                'gender' => 'F',
                'generation' => 1,
                'spouse_ids' => ['t1'],
            ],
            [
                'id' => 't4',
                'name' => 'Hoàng Văn Dưỡng',
                'lineage_type' => 'con_nuoi',
                'child_relation' => 'nuoi',
                'clan_branch' => 'Chi Nhì',
                'gender' => 'M',
                'generation' => 2,
                'parent_ids' => ['t1', 't3'],
                'burial_maps_url' => 'https://maps.google.com/?q=Hue',
            ],
        ],
    ]);

    $res->assertOk()->assertJsonPath('success', true);
    $tree = FamilyTree::where('slug', $res->json('slug'))->firstOrFail();

    expect($tree->template_style)->toBe('sac-phong-hoang-trieu');
    expect($tree->layout_mode)->toBe('fan');
    expect($tree->settings_json['scroll_motto'])->toBe('ĐỨC LƯU QUANG');
    expect($tree->settings_json['ancestral_hall_map'])->toBe('');
    expect($tree->settings_json['line_style'])->toBe('curved');
    expect($tree->settings_json['branches'][1]['color'])->toBe('#85182A');

    $byId = collect($tree->members_json)->keyBy('id');
    expect($byId['t1']['courtesy_name'])->toBe('Phúc Thiện');
    expect($byId['t1']['title_role'])->toBe('thuy_to');
    expect($byId['t1']['burial_maps_url'])->toBe('');
    expect($byId['t1']['spouse_relations'])->toHaveCount(2);
    expect($byId['t4']['child_relation'])->toBe('nuoi');
    expect($byId['t4']['burial_maps_url'])->toBe('https://maps.google.com/?q=Hue');
});

test('studio gia phả và xem mẫu mới hoạt động chuẩn 200 OK cùng 6 mẫu phong cách', function () {
    $this->actingAs($this->user)
        ->get(route('family_tree.studio'))
        ->assertOk()
        ->assertSee('sac-phong-hoang-trieu')
        ->assertSee('thuy-mac-truc-lam')
        ->assertSee('mayhenFtBtnExportStudio')
        ->assertSee('mayhenFtBtnPreviewHeritage')
        ->assertSee('mayhenFtPreviewModal')
        ->assertSee('mayhenFtFanToggleHeritageBtn')
        ->assertSee('mayhenFtAutosaveStatus')
        ->assertSee('mayhenFtLeaveModal')
        ->assertSee('mayhenFtSidebarCollabBox')
        ->assertDontSee('is-heritage-view');

    $this->get(route('family_tree.template_preview', 'sac-phong-hoang-trieu'))
        ->assertOk()
        ->assertSee('Đại Tộc Phả Họ Hoàng Gia')
        ->assertSee('mayhenFtViewerPosterView')
        ->assertSee('mayhenFtViewerPosterStage')
        ->assertSee('mayhenFtViewerToggleCardsBtn')
        ->assertSee('mayhenFtViewerZoomIn')
        ->assertSee('mayhenFtFanToggleHeritageBtn')
        ->assertDontSee('mayhenFtWorld')
        ->assertDontSee('mayhenFtNodes');
});

test('chủ gia phả phân quyền tài khoản con cháu Xem | Sửa, bảo vệ chế độ nội bộ và chặn người xem sửa trái phép', function () {
    $viewerDescendant = User::factory()->create([
        'name' => 'Nguyễn Văn Cháu Xem',
        'email' => 'chau.xem@mayhen.test',
        'phone' => '0912345678',
        'password' => Hash::make('Secret123456'),
        'role' => 'customer',
    ]);

    $editorDescendant = User::factory()->create([
        'name' => 'Nguyễn Văn Con Sửa',
        'email' => 'con.sua@mayhen.test',
        'password' => Hash::make('Secret123456'),
        'role' => 'customer',
    ]);

    $stranger = User::factory()->create([
        'name' => 'Khách Lạ',
        'email' => 'stranger@mayhen.test',
        'password' => Hash::make('Secret123456'),
        'role' => 'customer',
    ]);

    $tree = FamilyTree::create([
        'user_id' => $this->user->id,
        'slug' => 'gia-pha-noi-bo-con-chau',
        'title' => 'Gia Phả Nội Bộ Họ Nguyễn',
        'template_style' => 'hoang-kim-tu-duong',
        'layout_mode' => 'vertical',
        'intro_chronicle' => 'Phả ký nội bộ mật của dòng họ',
        'visibility' => 'private',
        'is_published' => true,
        'members_json' => [
            ['id' => 'm1', 'name' => 'Cụ Thủy Tổ Nội Bộ', 'generation' => 1],
        ],
    ]);

    // 1. Khách chưa đăng nhập hoặc tài khoản lạ KHÔNG thấy bất kỳ dữ liệu nào của gia phả nội bộ
    $this->get(route('family_tree.show', $tree->slug))
        ->assertOk()
        ->assertSee('Gia Phả Nội Bộ Dòng Họ')
        ->assertDontSee('Cụ Thủy Tổ Nội Bộ')
        ->assertDontSee('Phả ký nội bộ mật của dòng họ');

    $this->actingAs($stranger)
        ->get(route('family_tree.show', $tree->slug))
        ->assertOk()
        ->assertDontSee('Cụ Thủy Tổ Nội Bộ');

    // 2. Kiểm tra API xác nhận Email tồn tại trong hệ thống trước khi thêm
    $this->actingAs($this->user)->postJson(route('family_tree.collaborators.check_email', $tree->slug), [
        'email' => 'khong.ton.tai@mayhen.test',
    ])->assertOk()
        ->assertJsonPath('exists', false)
        ->assertJsonPath('can_add', false);

    $this->actingAs($this->user)->postJson(route('family_tree.collaborators.check_email', $tree->slug), [
        'email' => $this->user->email,
    ])->assertOk()
        ->assertJsonPath('is_owner', true)
        ->assertJsonPath('can_add', false);

    $this->actingAs($this->user)->postJson(route('family_tree.collaborators.check_email', $tree->slug), [
        'email' => 'chau.xem@mayhen.test',
    ])->assertOk()
        ->assertJsonPath('exists', true)
        ->assertJsonPath('can_add', true)
        ->assertJsonPath('user.name', 'Nguyễn Văn Cháu Xem');

    // Không cho phép thêm email chưa đăng ký tài khoản trên hệ thống (422)
    $this->actingAs($this->user)->postJson(route('family_tree.collaborators.store', $tree->slug), [
        'email' => 'khong.ton.tai@mayhen.test',
        'phone' => '0988777666',
        'permission' => 'view',
        'relation_note' => 'Cháu chưa đăng ký',
    ])->assertStatus(422)
        ->assertJsonPath('code', 'EMAIL_NOT_FOUND');

    // Chủ gia phả thêm con cháu quyền Chỉ Xem (nhập kèm SĐT phụ) và quyền Xem & Sửa (bỏ trống SĐT phụ)
    $addViewerRes = $this->actingAs($this->user)->postJson(route('family_tree.collaborators.store', $tree->slug), [
        'email' => 'chau.xem@mayhen.test',
        'phone' => '0912345678',
        'permission' => 'view',
        'relation_note' => 'Cháu nội',
    ]);
    $addViewerRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('collaborator.permission', 'view')
        ->assertJsonPath('collaborator.phone', '0912345678')
        ->assertJsonPath('collaborator.is_registered', true);
    $viewerCollabId = $addViewerRes->json('collaborator.id');

    $this->actingAs($this->user)->postJson(route('family_tree.collaborators.store', $tree->slug), [
        'email' => 'con.sua@mayhen.test',
        'phone' => '',
        'permission' => 'edit',
        'relation_note' => 'Con trai trưởng',
    ])->assertOk()
        ->assertJsonPath('collaborator.permission', 'edit')
        ->assertJsonPath('collaborator.phone', '');

    // 3. Tài khoản quyền Chỉ Xem: mở xem được, KHÔNG có nút Chỉnh Sửa, KHÔNG được lưu sửa và KHÔNG được quản lý phân quyền
    $this->actingAs($viewerDescendant)
        ->get(route('family_tree.show', $tree->slug))
        ->assertOk()
        ->assertSee('Cụ Thủy Tổ Nội Bộ')
        ->assertSee('mayhenFtViewerPosterStage')
        ->assertDontSee('mayhenFtViewerEditLink')
        ->assertDontSee('mayhenFtBtnCollaborators');

    $this->actingAs($viewerDescendant)->postJson(route('family_tree.publish'), [
        'tree_id' => $tree->id,
        'title' => 'Cố tình sửa trái phép',
        'template_style' => 'hoang-kim-tu-duong',
        'members' => [['id' => 'm1', 'name' => 'Hack', 'generation' => 1]],
    ])->assertStatus(403);

    $this->actingAs($viewerDescendant)
        ->getJson(route('family_tree.collaborators.index', $tree->slug))
        ->assertStatus(403);

    $this->actingAs($viewerDescendant)
        ->postJson(route('family_tree.collaborators.check_email', $tree->slug), ['email' => 'con.sua@mayhen.test'])
        ->assertStatus(403);

    // 4. Tài khoản quyền Sửa: thấy nút Chỉnh Sửa, mở Studio & lưu cập nhật thành công, NHƯNG không đổi được visibility và không xóa/phân quyền được
    $this->actingAs($editorDescendant)
        ->get(route('family_tree.show', $tree->slug))
        ->assertOk()
        ->assertSee('Cụ Thủy Tổ Nội Bộ')
        ->assertSee('mayhenFtViewerEditLink')
        ->assertDontSee('mayhenFtBtnCollaborators');

    $this->actingAs($editorDescendant)
        ->get(route('family_tree.studio', ['tree' => $tree->slug]))
        ->assertOk()
        ->assertSee('Quyền Cộng Tác Chỉnh Sửa');

    $this->actingAs($editorDescendant)->postJson(route('family_tree.publish'), [
        'tree_id' => $tree->id,
        'title' => 'Gia Phả Nội Bộ Họ Nguyễn (Đã bổ sung đời 2)',
        'template_style' => 'hoang-kim-tu-duong',
        'visibility' => 'public', // Cố đổi sang public nhưng server phải giữ nguyên private của chủ cây
        'members' => [
            ['id' => 'm1', 'name' => 'Cụ Thủy Tổ Nội Bộ', 'generation' => 1],
            ['id' => 'm2', 'name' => 'Nguyễn Văn Đời 2', 'generation' => 2, 'parent_ids' => ['m1']],
        ],
    ])->assertOk()->assertJsonPath('success', true);

    $tree->refresh();
    expect($tree->title)->toBe('Gia Phả Nội Bộ Họ Nguyễn (Đã bổ sung đời 2)');
    expect($tree->visibility)->toBe('private');
    expect($tree->members_json)->toHaveCount(2);

    $this->actingAs($editorDescendant)->delete(route('family_tree.destroy', $tree->slug))->assertStatus(403);
    $this->actingAs($editorDescendant)->postJson(route('family_tree.collaborators.store', $tree->slug), [
        'email' => 'stranger@mayhen.test',
        'permission' => 'edit',
    ])->assertStatus(403);

    // 5. Trang Gia Phả Của Tôi hiển thị cây được chia sẻ với đúng quyền
    $this->actingAs($editorDescendant)
        ->get(route('family_tree.my_trees'))
        ->assertOk()
        ->assertSee('Gia Phả Dòng Họ Chia Sẻ Với Bạn')
        ->assertSee('Gia Phả Nội Bộ Họ Nguyễn (Đã bổ sung đời 2)')
        ->assertSee('Vào Chỉnh Sửa');

    // 6. Chủ gia phả đổi quyền Chỉ Xem -> Sửa và thu hồi quyền thành công
    $this->actingAs($this->user)->patchJson(route('family_tree.collaborators.update', [$tree->slug, $viewerCollabId]), [
        'permission' => 'edit',
    ])->assertOk()->assertJsonPath('collaborator.permission', 'edit');

    $this->actingAs($this->user)->deleteJson(route('family_tree.collaborators.destroy', [$tree->slug, $viewerCollabId]))
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->actingAs($viewerDescendant)
        ->get(route('family_tree.show', $tree->slug))
        ->assertOk()
        ->assertDontSee('Cụ Thủy Tổ Nội Bộ');
});
