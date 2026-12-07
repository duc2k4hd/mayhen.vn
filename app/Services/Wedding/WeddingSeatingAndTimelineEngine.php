<?php

declare(strict_types=1);

namespace App\Services\Wedding;

/**
 * Wedding 3D Banquet Hall / 2D Seating Validator, Auto-Seating Engine & 3-Session Day Timeline Engine.
 *
 * - Sảnh tiệc chuẩn kiến trúc 3D: Sân khấu, Lối đi lễ đường, Cổng hoa, Bàn lễ tân/tiền mừng, Photobooth Backdrop & Bàn tiệc phân màu theo nhóm.
 * - "Mây Tự Xếp Bàn Thông Minh" (Auto-Seat): gom nhóm khách theo Nhà Trai / Nhà Gái / VIP / Bạn bè / Đồng nghiệp, không tách lẻ hộ gia đình đi cùng.
 * - Kiểm tra xung đột lịch trình ngày cưới 3 buổi (Vu Quy sáng -> Rước dâu/Tân hôn trưa -> Tiệc nhà hàng) & danh sách 7 đầu mối ngày cưới.
 */
class WeddingSeatingAndTimelineEngine
{
    /** @var array<string, array{label: string, color: string, side: string}> */
    public const TABLE_GROUPS = [
        'vip' => ['label' => 'VIP Hai Họ', 'color' => '#C5A880', 'side' => 'joint'],
        'groom_family' => ['label' => 'Họ Hàng Nhà Trai', 'color' => '#3B5B7E', 'side' => 'groom'],
        'bride_family' => ['label' => 'Họ Hàng Nhà Gái', 'color' => '#C97A7E', 'side' => 'bride'],
        'friends' => ['label' => 'Bạn Bè Thân Thiết', 'color' => '#4E8A6E', 'side' => 'joint'],
        'colleagues' => ['label' => 'Đồng Nghiệp & Đối Tác', 'color' => '#B88446', 'side' => 'joint'],
        'reserve' => ['label' => 'Bàn Dự Phòng', 'color' => '#8A8178', 'side' => 'joint'],
    ];

    /** @var array<string, string> */
    public const HALL_THEMES = [
        'royal_champagne' => 'Hoàng Gia Champagne & Ivory',
        'crimson_tradition' => 'Đỏ Son Hỷ Sự Truyền Thống',
        'garden_sage' => 'Sân Vườn Sage Green & Gỗ Ấm',
        'minimal_pearl' => 'Tối Giản Ngọc Trai Hiện Đại',
    ];

    /**
     * Kiểm tra tính hợp lệ của sơ đồ mặt bằng & xếp chỗ bàn tiệc 2D/3D.
     *
     * @param  array<string, mixed>  $floorplan
     * @return array{valid: bool, total_tables: int, total_capacity: int, total_assigned: int, issues: list<array{type: string, severity: 'error'|'warning', message: string}>}
     */
    public function validateFloorPlan(array $floorplan): array
    {
        $roomW = max(200, (int) ($floorplan['room_width'] ?? 960));
        $roomH = max(200, (int) ($floorplan['room_height'] ?? 620));
        $tables = (array) ($floorplan['tables'] ?? []);

        $issues = [];
        $totalCapacity = 0;
        $totalAssigned = 0;
        $guestPlacement = [];

        $count = count($tables);
        for ($i = 0; $i < $count; $i++) {
            $t = $tables[$i];
            $label = (string) ($t['label'] ?? ('Bàn '.($i + 1)));
            $x = (float) ($t['x'] ?? 100);
            $y = (float) ($t['y'] ?? 100);
            $radius = max(20.0, (float) ($t['radius'] ?? 38));
            $capacity = max(1, (int) ($t['capacity'] ?? 10));
            $guests = array_values(array_filter(array_map(
                static fn ($g) => trim((string) $g),
                (array) ($t['guests'] ?? [])
            )));

            $seatUsed = 0;
            foreach ($guests as $guestEntry) {
                $seatUsed += $this->extractGuestSeatCount($guestEntry);
            }

            $totalCapacity += $capacity;
            $totalAssigned += $seatUsed;

            if ($x - $radius < 0 || $y - $radius < 0 || $x + $radius > $roomW || $y + $radius > $roomH) {
                $issues[] = [
                    'type' => 'out_of_bounds',
                    'severity' => 'error',
                    'message' => "{$label} đang nằm vượt ra ngoài phạm vi sảnh tiệc ({$roomW}×{$roomH}).",
                ];
            }

            if ($seatUsed > $capacity) {
                $issues[] = [
                    'type' => 'capacity_exceeded',
                    'severity' => 'error',
                    'message' => "{$label} đang xếp {$seatUsed} khách nhưng sức chứa tối đa chỉ có {$capacity} ghế.",
                ];
            }

            foreach ($guests as $guestName) {
                $normalizedKey = mb_strtolower($this->stripSeatSuffix($guestName), 'UTF-8');
                if ($normalizedKey === '') {
                    continue;
                }
                if (isset($guestPlacement[$normalizedKey])) {
                    $issues[] = [
                        'type' => 'duplicate_guest',
                        'severity' => 'error',
                        'message' => "Khách mời \"{$this->stripSeatSuffix($guestName)}\" đang bị xếp trùng ở cả {$guestPlacement[$normalizedKey]} và {$label}.",
                    ];
                } else {
                    $guestPlacement[$normalizedKey] = $label;
                }
            }

            for ($j = $i + 1; $j < $count; $j++) {
                $t2 = $tables[$j];
                $label2 = (string) ($t2['label'] ?? ('Bàn '.($j + 1)));
                $x2 = (float) ($t2['x'] ?? 100);
                $y2 = (float) ($t2['y'] ?? 100);
                $r2 = max(20.0, (float) ($t2['radius'] ?? 38));
                $dist = hypot($x - $x2, $y - $y2);

                if ($dist < ($radius + $r2)) {
                    $issues[] = [
                        'type' => 'table_overlap',
                        'severity' => 'error',
                        'message' => "{$label} và {$label2} đang bị chồng lấn vị trí trên mặt bằng.",
                    ];
                } elseif ($dist < ($radius + $r2 + 12)) {
                    $issues[] = [
                        'type' => 'tight_aisle',
                        'severity' => 'warning',
                        'message' => "Lối đi giữa {$label} và {$label2} khá hẹp, nên kéo giãn thêm để phục vụ thuận tiện.",
                    ];
                }
            }
        }

        $hasError = count(array_filter($issues, static fn ($it) => $it['severity'] === 'error')) > 0;

        return [
            'valid' => ! $hasError,
            'total_tables' => $count,
            'total_capacity' => $totalCapacity,
            'total_assigned' => $totalAssigned,
            'issues' => $issues,
        ];
    }

    /**
     * Thuật toán "Mây Tự Xếp Bàn Thông Minh" — Gom khách theo cánh Nhà Trai (trái), Nhà Gái (phải), VIP (hàng đầu), Bạn bè/Đồng nghiệp.
     * Không tách rời khách đi theo hộ/cặp đôi (`attendees > 1`) sang 2 bàn khác nhau.
     *
     * @param  array<string, mixed>  $floorplan
     * @param  list<array<string, mixed>>  $guestsPool
     * @return array{floorplan: array<string, mixed>, seated_guests: int, seated_seats: int, added_tables: int}
     */
    public function autoSeatGuests(array $floorplan, array $guestsPool, int $defaultCapacity = 10, bool $resetExisting = true): array
    {
        $defaultCapacity = max(6, min(16, $defaultCapacity));
        if (empty($floorplan['tables']) || ! is_array($floorplan['tables'])) {
            $floorplan = $this->createDefaultFloorPlan(max(80, count($guestsPool) * 10));
        }

        $roomW = max(840, (int) ($floorplan['room_width'] ?? 960));
        $roomH = max(480, (int) ($floorplan['room_height'] ?? 620));
        $floorplan['room_width'] = $roomW;
        $floorplan['room_height'] = $roomH;

        $tables = array_values($floorplan['tables']);
        $alreadySeatedKeys = [];

        foreach ($tables as $idx => &$table) {
            $table['capacity'] = max(2, (int) ($table['capacity'] ?? $defaultCapacity));
            if ($resetExisting) {
                $table['guests'] = [];
            } else {
                $table['guests'] = array_values(array_filter((array) ($table['guests'] ?? [])));
                foreach ($table['guests'] as $gStr) {
                    $alreadySeatedKeys[mb_strtolower($this->stripSeatSuffix((string) $gStr), 'UTF-8')] = true;
                }
            }
            if (empty($table['group'])) {
                $table['group'] = $idx < 2 ? 'vip' : ($table['x'] < ($roomW / 2) ? 'groom_family' : 'bride_family');
            }
        }
        unset($table);

        // Sắp xếp khách ưu tiên: VIP trước -> hộ đi đông ghế trước (first-fit decreasing)
        $normalizedPool = [];
        foreach ($guestsPool as $g) {
            $name = trim((string) ($g['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $normKey = mb_strtolower($name, 'UTF-8');
            if (isset($alreadySeatedKeys[$normKey])) {
                continue;
            }
            $seats = max(1, min($defaultCapacity, (int) ($g['attendees'] ?? 1)));
            $group = $this->normalizeGuestGroup((string) ($g['group'] ?? ''), (string) ($g['side'] ?? 'joint'));
            $normalizedPool[] = [
                'name' => $name,
                'seats' => $seats,
                'group' => $group,
                'side' => (string) ($g['side'] ?? 'joint'),
                'label' => $seats > 1 ? "{$name} ({$seats} khách)" : $name,
            ];
            $alreadySeatedKeys[$normKey] = true;
        }

        usort($normalizedPool, static function (array $a, array $b): int {
            $vipA = $a['group'] === 'vip' ? 1 : 0;
            $vipB = $b['group'] === 'vip' ? 1 : 0;
            if ($vipA !== $vipB) {
                return $vipB <=> $vipA;
            }

            return $b['seats'] <=> $a['seats'];
        });

        $addedTables = 0;
        $seatedGuests = 0;
        $seatedSeats = 0;

        foreach ($normalizedPool as $guest) {
            $placed = false;

            // 1. Tìm bàn cùng group còn đủ ghế
            foreach ($tables as &$t) {
                if (($t['group'] ?? '') === 'reserve') {
                    continue;
                }
                $used = $this->countUsedSeats($t['guests'] ?? []);
                if (($t['group'] ?? '') === $guest['group'] && ($used + $guest['seats']) <= (int) $t['capacity']) {
                    $t['guests'][] = $guest['label'];
                    $placed = true;
                    break;
                }
            }
            unset($t);

            // 2. Nếu chưa có, tìm bàn đang trống hoàn toàn ở đúng cánh (trái = nhà trai, phải = nhà gái) và đổi nhãn group bàn đó
            if (! $placed) {
                $preferLeft = $guest['side'] === 'groom' || $guest['group'] === 'groom_family';
                $preferRight = $guest['side'] === 'bride' || $guest['group'] === 'bride_family';

                foreach ($tables as &$t) {
                    if (($t['group'] ?? '') === 'reserve' || ($t['group'] ?? '') === 'vip') {
                        continue;
                    }
                    if (! empty($t['guests'])) {
                        continue;
                    }
                    $isLeft = ((float) ($t['x'] ?? 0)) < ($roomW / 2);
                    if (($preferLeft && ! $isLeft) || ($preferRight && $isLeft)) {
                        continue;
                    }
                    if ($guest['seats'] <= (int) $t['capacity']) {
                        $t['group'] = $guest['group'];
                        $t['zone'] = self::TABLE_GROUPS[$guest['group']]['label'] ?? 'Khách mời';
                        $t['guests'][] = $guest['label'];
                        $placed = true;
                        break;
                    }
                }
                unset($t);
            }

            // 3. Nếu vẫn chưa có, tìm bất kỳ bàn không phải dự phòng còn đủ ghế cùng cánh hoặc chung
            if (! $placed) {
                foreach ($tables as &$t) {
                    if (($t['group'] ?? '') === 'reserve') {
                        continue;
                    }
                    $used = $this->countUsedSeats($t['guests'] ?? []);
                    if (($used + $guest['seats']) <= (int) $t['capacity']) {
                        $t['guests'][] = $guest['label'];
                        $placed = true;
                        break;
                    }
                }
                unset($t);
            }

            // 4. Nếu kín toàn bộ bàn hiện có -> tự động tạo thêm bàn mới đặt gọn trên mặt bằng
            if (! $placed) {
                $newIdx = count($tables) + 1;
                [$nx, $ny] = $this->findNextFreeTableCoordinate($tables, $roomW, $roomH, $guest['side']);
                if ($ny + 50 > $roomH) {
                    $roomH = $ny + 90;
                    $floorplan['room_height'] = $roomH;
                }
                $groupMeta = self::TABLE_GROUPS[$guest['group']] ?? self::TABLE_GROUPS['friends'];
                $tables[] = [
                    'id' => 'T'.$newIdx.'_'.substr(md5((string) $newIdx.$guest['name']), 0, 4),
                    'label' => 'Bàn '.$newIdx,
                    'x' => $nx,
                    'y' => $ny,
                    'radius' => 38,
                    'shape' => 'round',
                    'capacity' => $defaultCapacity,
                    'group' => $guest['group'],
                    'zone' => $groupMeta['label'],
                    'guests' => [$guest['label']],
                ];
                $addedTables++;
            }

            $seatedGuests++;
            $seatedSeats += $guest['seats'];
        }

        $floorplan['tables'] = $tables;

        return [
            'floorplan' => $floorplan,
            'seated_guests' => $seatedGuests,
            'seated_seats' => $seatedSeats,
            'added_tables' => $addedTables,
        ];
    }

    /**
     * Kiểm tra xung đột lịch trình ngày cưới (Wedding Day Timeline Conflict Detector).
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{valid: bool, conflicts: list<array{type: string, severity: 'error'|'warning', message: string}>, sorted_items: list<array<string, mixed>>}
     */
    public function detectTimelineConflicts(array $items): array
    {
        $parsed = [];
        $conflicts = [];

        foreach ($items as $idx => $item) {
            $title = trim((string) ($item['title'] ?? ('Mục #'.($idx + 1))));
            $startMin = $this->parseTimeToMinutes((string) ($item['start_time'] ?? ''));
            $endMin = $this->parseTimeToMinutes((string) ($item['end_time'] ?? ''));

            if ($startMin === null || $endMin === null) {
                $conflicts[] = [
                    'type' => 'invalid_time',
                    'severity' => 'error',
                    'message' => "Mục \"{$title}\" có định dạng giờ không hợp lệ (cần HH:MM).",
                ];

                continue;
            }

            if ($endMin <= $startMin) {
                $conflicts[] = [
                    'type' => 'negative_duration',
                    'severity' => 'error',
                    'message' => "Mục \"{$title}\" có giờ kết thúc ({$item['end_time']}) nhỏ hơn hoặc bằng giờ bắt đầu ({$item['start_time']}).",
                ];
            }

            $parsed[] = array_merge($item, [
                'title' => $title,
                '_start_min' => $startMin,
                '_end_min' => $endMin,
                'duration_min' => max(0, $endMin - $startMin),
            ]);
        }

        usort($parsed, static fn ($a, $b) => $a['_start_min'] <=> $b['_start_min']);

        $n = count($parsed);
        for ($i = 0; $i < $n; $i++) {
            $a = $parsed[$i];
            $assigneeA = mb_strtolower(trim((string) ($a['assignee'] ?? '')), 'UTF-8');
            $locA = mb_strtolower(trim((string) ($a['location'] ?? '')), 'UTF-8');

            if ($i + 1 < $n) {
                $next = $parsed[$i + 1];
                $locNext = mb_strtolower(trim((string) ($next['location'] ?? '')), 'UTF-8');
                $gap = $next['_start_min'] - $a['_end_min'];
                if ($locA !== '' && $locNext !== '' && $locA !== $locNext && $gap < 15) {
                    $conflicts[] = [
                        'type' => 'missing_travel_buffer',
                        'severity' => 'warning',
                        'message' => "Chuyển địa điểm từ \"{$a['location']}\" ({$a['title']}) sang \"{$next['location']}\" ({$next['title']}) chỉ có {$gap} phút đệm; nên bố trí tối thiểu 15–30 phút di chuyển.",
                    ];
                }
            }

            for ($j = $i + 1; $j < $n; $j++) {
                $b = $parsed[$j];
                if ($b['_start_min'] >= $a['_end_min']) {
                    break;
                }
                $assigneeB = mb_strtolower(trim((string) ($b['assignee'] ?? '')), 'UTF-8');
                if ($assigneeA !== '' && $assigneeA === $assigneeB) {
                    $conflicts[] = [
                        'type' => 'assignee_overlap',
                        'severity' => 'error',
                        'message' => "\"{$a['assignee']}\" đang bị trùng lịch giữa \"{$a['title']}\" ({$a['start_time']}–{$a['end_time']}) và \"{$b['title']}\" ({$b['start_time']}–{$b['end_time']}).",
                    ];
                }
            }
        }

        $hasError = count(array_filter($conflicts, static fn ($c) => $c['severity'] === 'error')) > 0;

        return [
            'valid' => ! $hasError,
            'conflicts' => $conflicts,
            'sorted_items' => array_map(static function (array $row): array {
                unset($row['_start_min'], $row['_end_min']);

                return $row;
            }, $parsed),
        ];
    }

    /**
     * Sinh sơ đồ Sảnh Tiệc 3D/2D chuẩn kiến trúc đối xứng hai cánh Nhà Trai – Nhà Gái & lối đi lễ đường ở giữa.
     *
     * @return array<string, mixed>
     */
    public function createDefaultFloorPlan(int $guestTarget = 120): array
    {
        $desiredTables = max(8, min(16, (int) ceil(max(80, $guestTarget) / 10)));
        if ($desiredTables % 2 !== 0) {
            $desiredTables++;
        }

        $leftCols = [155, 315];
        $rightCols = [645, 805];
        $rows = [170, 290, 410, 510];

        $slots = [];
        foreach ($rows as $rIdx => $y) {
            // Đảo thứ tự gần lối đi trung tâm trước cho hàng VIP đầu tiên
            $slots[] = ['x' => $leftCols[1], 'y' => $y, 'side' => 'groom', 'row' => $rIdx];
            $slots[] = ['x' => $rightCols[0], 'y' => $y, 'side' => 'bride', 'row' => $rIdx];
            $slots[] = ['x' => $leftCols[0], 'y' => $y, 'side' => 'groom', 'row' => $rIdx];
            $slots[] = ['x' => $rightCols[1], 'y' => $y, 'side' => 'bride', 'row' => $rIdx];
        }

        $tables = [];
        $selectedSlots = array_slice($slots, 0, min(count($slots), $desiredTables));

        foreach ($selectedSlots as $idx => $slot) {
            $isVip = $idx < 2;
            if ($isVip) {
                $group = 'vip';
                $label = $slot['side'] === 'groom' ? 'VIP Nhà Trai' : 'VIP Nhà Gái';
            } elseif ($slot['row'] <= 1) {
                $group = $slot['side'] === 'groom' ? 'groom_family' : 'bride_family';
                $label = 'Bàn '.($idx + 1);
            } elseif ($slot['row'] === 2) {
                $group = 'friends';
                $label = 'Bàn '.($idx + 1);
            } else {
                $group = 'colleagues';
                $label = 'Bàn '.($idx + 1);
            }

            $tables[] = [
                'id' => 'T'.($idx + 1),
                'label' => $label,
                'x' => $slot['x'],
                'y' => $slot['y'],
                'radius' => 38,
                'shape' => $isVip ? 'vip_round' : 'round',
                'capacity' => 10,
                'group' => $group,
                'zone' => self::TABLE_GROUPS[$group]['label'],
                'guests' => [],
            ];
        }

        return [
            'room_width' => 960,
            'room_height' => 620,
            'theme' => 'royal_champagne',
            'stage' => [
                'x' => 300,
                'y' => 20,
                'width' => 360,
                'height' => 72,
                'label' => 'Sân Khấu Lễ Thành Hôn',
            ],
            'aisle' => [
                'x' => 444,
                'y' => 94,
                'width' => 72,
                'height' => 436,
                'label' => 'Lối Đi Lễ Đường',
            ],
            'arch' => [
                'x' => 425,
                'y' => 544,
                'width' => 110,
                'height' => 44,
                'label' => 'Cổng Hoa Đón Khách',
                'visible' => true,
            ],
            'reception' => [
                'x' => 88,
                'y' => 544,
                'width' => 195,
                'height' => 44,
                'label' => 'Bàn Lễ Tân & Tiền Mừng',
                'visible' => true,
            ],
            'photobooth' => [
                'x' => 677,
                'y' => 544,
                'width' => 195,
                'height' => 44,
                'label' => 'Backdrop Chụp Ảnh',
                'visible' => true,
            ],
            'tables' => $tables,
        ];
    }

    /**
     * Kịch bản mẫu 3 buổi Ngày Cưới chuẩn Việt Nam (có sẵn khoảng đệm di chuyển hợp lệ 100%).
     *
     * @return list<array<string, mixed>>
     */
    public function getDefaultThreeSessionTimeline(): array
    {
        return [
            [
                'event_group' => '1. Buổi sáng — Lễ Vu Quy & Xin Dâu (Nhà Gái)',
                'title' => 'Trang điểm cô dâu, mẹ cô dâu & chuẩn bị bàn thờ gia tiên nhà gái',
                'start_time' => '05:30',
                'end_time' => '07:30',
                'location' => 'Tư gia Nhà Gái',
                'assignee' => 'MUA & Cô dâu',
                'notes' => 'Cô dâu ăn sáng nhẹ trước khi đánh nền môi; ekip chụp phóng sự ghi hình hậu trường.',
            ],
            [
                'event_group' => '1. Buổi sáng — Lễ Vu Quy & Xin Dâu (Nhà Gái)',
                'title' => 'Đoàn nhà trai tập trung, kiểm tra tráp lễ, nhẫn cưới & xuất phát sang nhà gái',
                'start_time' => '07:45',
                'end_time' => '08:30',
                'location' => 'Di chuyển sang Nhà Gái',
                'assignee' => 'Chú rể & Trưởng đoàn Nhà Trai',
                'notes' => 'Kiểm tra đủ tráp, phong bì lễ đen và phong bì lì xì trao duyên bê tráp.',
            ],
            [
                'event_group' => '1. Buổi sáng — Lễ Vu Quy & Xin Dâu (Nhà Gái)',
                'title' => 'Trao tráp, phát biểu hai họ, Lễ Gia Tiên Nhà Gái & chú rể đón cô dâu',
                'start_time' => '08:45',
                'end_time' => '09:50',
                'location' => 'Tư gia Nhà Gái',
                'assignee' => 'Đại diện Hai Họ',
                'notes' => 'Thắp hương tổ tiên, trao nữ trang cho cô dâu và chụp ảnh kỷ niệm đại gia đình nhà gái.',
            ],
            [
                'event_group' => '2. Buổi trưa — Rước Dâu & Lễ Tân Hôn (Nhà Trai)',
                'title' => 'Đoàn xe hoa rước dâu di chuyển về tư gia nhà trai đúng giờ Hoàng Đạo',
                'start_time' => '10:00',
                'end_time' => '10:45',
                'location' => 'Lộ trình Rước Dâu',
                'assignee' => 'Điều phối đoàn xe',
                'notes' => 'Nhà gái chia quà lại quả cho đoàn nhà trai trước khi xe lăn bánh.',
            ],
            [
                'event_group' => '2. Buổi trưa — Rước Dâu & Lễ Tân Hôn (Nhà Trai)',
                'title' => 'Lễ Gia Tiên Nhà Trai, dâng trà kính cha mẹ, trao nhẫn & ra mắt họ hàng',
                'start_time' => '11:00',
                'end_time' => '12:00',
                'location' => 'Tư gia Nhà Trai',
                'assignee' => 'Đại diện Nhà Trai & Cặp đôi',
                'notes' => 'Mời cơm thân mật họ hàng gần và cô dâu chú rể nghỉ trưa lấy sức cho tiệc chiều tối.',
            ],
            [
                'event_group' => '3. Tiệc Cưới Nhà Hàng — Đón Khách & Khai Tiệc',
                'title' => 'Kiểm tra bàn gallery, thùng tiền mừng, test âm thanh màn LED & dặm lại makeup',
                'start_time' => '16:15',
                'end_time' => '17:15',
                'location' => 'Trung tâm Tiệc cưới',
                'assignee' => 'Điều phối sảnh & Phù dâu',
                'notes' => 'Lễ tân mở sẵn Link Sơ Đồ Bàn 3D Mây Hẹn trên điện thoại/iPad để tra bàn cho khách.',
            ],
            [
                'event_group' => '3. Tiệc Cưới Nhà Hàng — Đón Khách & Khai Tiệc',
                'title' => 'Đón khách tại Photobooth Backdrop & hướng dẫn khách vào bàn theo sơ đồ 3D',
                'start_time' => '17:15',
                'end_time' => '18:15',
                'location' => 'Trung tâm Tiệc cưới',
                'assignee' => 'Cặp đôi, Hai Họ & Lễ tân',
                'notes' => 'Chụp ảnh giao lưu cùng khách mời theo từng nhóm gia đình – bạn bè – đồng nghiệp.',
            ],
            [
                'event_group' => '3. Tiệc Cưới Nhà Hàng — Đón Khách & Khai Tiệc',
                'title' => 'Khai mạc Lễ Thành Hôn trên sân khấu: Bước qua cổng hoa, phát biểu, rót rượu & cắt bánh',
                'start_time' => '18:15',
                'end_time' => '18:50',
                'location' => 'Trung tâm Tiệc cưới',
                'assignee' => 'MC & Cặp đôi',
                'notes' => 'Chiếu video Pre-wedding mở màn 3 phút trước khi chú rể cô dâu tiến vào lễ đường.',
            ],
            [
                'event_group' => '3. Tiệc Cưới Nhà Hàng — Đón Khách & Khai Tiệc',
                'title' => 'Khai tiệc ẩm thực, đi chào bàn cảm ơn từng dãy bàn, tung hoa cưới & tiễn khách',
                'start_time' => '18:50',
                'end_time' => '21:00',
                'location' => 'Trung tâm Tiệc cưới',
                'assignee' => 'Cặp đôi & Hai Họ',
                'notes' => 'Người phụ trách tài chính chốt số bàn mở thực tế và niêm phong thùng tiền mừng an toàn.',
            ],
        ];
    }

    /**
     * Danh sách 7 vai trò điều phối trọng yếu trong ngày cưới.
     *
     * @return list<array{role_key: string, role_label: string, assignee_name: string, phone: string, note: string}>
     */
    public function getDefaultCrewRoles(): array
    {
        return [
            [
                'role_key' => 'ring_keeper',
                'role_label' => 'Người giữ Nhẫn cưới & Khay nữ trang',
                'assignee_name' => '',
                'phone' => '',
                'note' => 'Luôn đi sát chú rể/phù rể lúc làm lễ gia tiên & trước giờ bước lên sân khấu.',
            ],
            [
                'role_key' => 'gift_box_groom',
                'role_label' => 'Người giữ Thùng tiền mừng Nhà Trai',
                'assignee_name' => '',
                'phone' => '',
                'note' => 'Trực bàn lễ tân nhà trai, chuẩn bị sẵn bút ký và phong bì dự phòng cho khách.',
            ],
            [
                'role_key' => 'gift_box_bride',
                'role_label' => 'Người giữ Thùng tiền mừng Nhà Gái',
                'assignee_name' => '',
                'phone' => '',
                'note' => 'Trực bàn lễ tân nhà gái và bàn giao thùng tiền mừng về phòng an toàn ngay khi khai mạc.',
            ],
            [
                'role_key' => 'seating_usher',
                'role_label' => 'Đội đón khách & Tra sơ đồ bàn 3D',
                'assignee_name' => '',
                'phone' => '',
                'note' => 'Cầm Link Chia Sẻ Sơ Đồ 3D Mây Hẹn để tìm tên dẫn khách vào đúng bàn hai cánh.',
            ],
            [
                'role_key' => 'time_fleet_lead',
                'role_label' => 'Điều phối đoàn xe & Giữ giờ Hoàng Đạo',
                'assignee_name' => '',
                'phone' => '',
                'note' => 'Nhắc giờ xuất phát trước 15 phút, nắm SĐT tài xế xe hoa và xe đưa đón hai họ.',
            ],
            [
                'role_key' => 'trays_red_envelope',
                'role_label' => 'Phụ trách Tráp lễ, Lại quả & Lì xì bê tráp',
                'assignee_name' => '',
                'phone' => '',
                'note' => 'Giữ sẵn phong bì lì xì trao duyên cho đội bê tráp và kiểm đủ số mâm lễ.',
            ],
            [
                'role_key' => 'banquet_settlement',
                'role_label' => 'Chốt số bàn phát sinh & Tất toán nhà hàng',
                'assignee_name' => '',
                'phone' => '',
                'note' => 'Ký xác nhận khi mở thêm bàn dự phòng/đồ uống và kiểm đối chiếu hóa đơn cuối tiệc.',
            ],
        ];
    }

    protected function extractGuestSeatCount(string $guestEntry): int
    {
        if (preg_match('/\((\d+)\s*(?:khách|ghế|người)\)\s*$/iu', trim($guestEntry), $m)) {
            return max(1, (int) $m[1]);
        }

        return 1;
    }

    protected function stripSeatSuffix(string $guestEntry): string
    {
        return trim((string) preg_replace('/\s*\(\d+\s*(?:khách|ghế|người)\)\s*$/iu', '', trim($guestEntry)));
    }

    /**
     * @param  list<string>  $guests
     */
    protected function countUsedSeats(array $guests): int
    {
        $sum = 0;
        foreach ($guests as $g) {
            $sum += $this->extractGuestSeatCount((string) $g);
        }

        return $sum;
    }

    protected function normalizeGuestGroup(string $group, string $side): string
    {
        $g = mb_strtolower(trim($group), 'UTF-8');
        if (isset(self::TABLE_GROUPS[$g])) {
            return $g;
        }
        if (str_contains($g, 'vip') || str_contains($g, 'gia đình') || str_contains($g, 'bố mẹ')) {
            return 'vip';
        }
        if (str_contains($g, 'đồng nghiệp') || str_contains($g, 'công ty') || str_contains($g, 'đối tác')) {
            return 'colleagues';
        }
        if (str_contains($g, 'bạn')) {
            return 'friends';
        }
        if ($side === 'groom' || str_contains($g, 'trai')) {
            return 'groom_family';
        }
        if ($side === 'bride' || str_contains($g, 'gái')) {
            return 'bride_family';
        }

        return 'friends';
    }

    /**
     * @param  list<array<string, mixed>>  $tables
     * @return array{0: int, 1: int}
     */
    protected function findNextFreeTableCoordinate(array $tables, int $roomW, int $roomH, string $side): array
    {
        $leftCols = [155, 315];
        $rightCols = [max(560, $roomW - 315), max(720, $roomW - 155)];
        $preferredCols = $side === 'bride'
            ? array_merge($rightCols, $leftCols)
            : array_merge($leftCols, $rightCols);

        for ($y = 170; $y <= $roomH + 240; $y += 115) {
            foreach ($preferredCols as $x) {
                $collision = false;
                foreach ($tables as $t) {
                    if (hypot($x - (float) ($t['x'] ?? 0), $y - (float) ($t['y'] ?? 0)) < 95) {
                        $collision = true;
                        break;
                    }
                }
                if (! $collision) {
                    return [$x, $y];
                }
            }
        }

        return [155, $roomH + 60];
    }

    protected function parseTimeToMinutes(string $hhmm): ?int
    {
        if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($hhmm), $m)) {
            return null;
        }

        return ((int) $m[1]) * 60 + (int) $m[2];
    }
}
