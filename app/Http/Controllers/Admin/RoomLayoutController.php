<?php

namespace App\Http\Controllers\Admin;

use App\Booking\RoomLayoutLoader;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Seat;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RoomLayoutController extends Controller
{
    public function edit(Room $room)
    {
        // Load block positioning data with row seat counts
        $blocks = $room->blocks()
            ->select('blocks.*')
            ->selectRaw('COUNT(DISTINCT rows.id) as rows_count')
            ->selectRaw('COUNT(seats.id) as total_seats')
            ->with(['rows' => function ($query) {
                $query->select('id', 'block_id', 'name', 'order', 'seats_count', 'custom_seat_count', 'alignment')
                    ->orderBy('order');
            }])
            ->leftJoin('rows', 'blocks.id', '=', 'rows.block_id')
            ->leftJoin('seats', 'rows.id', '=', 'seats.row_id')
            ->groupBy('blocks.id')
            ->orderBy('blocks.order')
            ->get();

        // Load stage blocks
        $stageBlocks = $room->stageBlocks()->get();

        $markerBlocks = $room->markerBlocks()->get();

        // If no stage blocks exist but old stage_x/stage_y exist, migrate them
        if ($stageBlocks->isEmpty() && ($room->stage_x !== null || $room->stage_y !== null)) {
            $stageBlocks = collect([
                $room->allBlocks()->create([
                    'name' => 'Stage',
                    'type' => 'stage',
                    'position_x' => $room->stage_x ?? 0,
                    'position_y' => $room->stage_y ?? 0,
                    'rotation' => 0,
                    'order' => 0,
                ]),
            ]);
        }

        // Bookings tied to this room (via its events). Editing the layout deletes rows and
        // seats, which cascades to these bookings, so the UI warns/guards when > 0.
        //
        // TEMPORARY: this destructive behaviour is a stopgap. Until layout edits can
        // preserve/re-map existing bookings, we surface a warning banner and a typed
        // confirmation in the editor. Remove the warning/guard once bookings survive edits.
        $bookingsCount = Booking::whereHas('event', function ($query) use ($room) {
            $query->where('room_id', $room->id);
        })->count();

        return Inertia::render('Admin/RoomLayout/Edit', [
            'room' => $room->only(['id', 'name']),
            'bookingsCount' => $bookingsCount,
            'blocks' => $blocks,
            'stageBlocks' => $stageBlocks,
            'markerBlocks' => $markerBlocks,
            'blockIdMap' => session('blockIdMap', []),
            'title' => 'Floor Plan Editor',
            'breadcrumbs' => [
                ['title' => 'Rooms', 'url' => route('admin.rooms.index')],
                ['title' => $room->name, 'url' => null],
                ['title' => 'Floor Plan Editor', 'url' => null],
            ],
        ]);
    }

    public function update(Request $request, Room $room)
    {
        $ownedId = fn ($scope, string $message) => function (string $_attribute, $value, $fail) use ($scope, $message) {
            if ($value === null || (is_string($value) && str_starts_with($value, 'temp-'))) {
                return;
            }
            if (! $scope->clone()->where('id', $value)->exists()) {
                $fail($message);
            }
        };

        $spanFits = function (string $_attribute, $value, $fail) {
            $x = isset($value['position_x']) ? (int) $value['position_x'] : null;
            $y = isset($value['position_y']) ? (int) $value['position_y'] : null;
            $colspan = isset($value['colspan']) ? (int) $value['colspan'] : 1;
            $rowspan = isset($value['rowspan']) ? (int) $value['rowspan'] : 1;

            if ($x !== null && $x !== -1 && $x + $colspan > 12) {
                $fail('The block extends past the right edge of the grid.');
            }
            if ($y !== null && $y !== -1 && $y + $rowspan > 8) {
                $fail('The block extends past the bottom edge of the grid.');
            }
        };

        $request->validate([
            'stageBlocks' => 'sometimes|array',
            'stageBlocks.*.id' => ['nullable', $ownedId($room->stageBlocks(), 'The selected stage block id is invalid for this room.')],
            'stageBlocks.*.name' => 'required|string|max:255',
            'stageBlocks.*.position_x' => 'required|integer|min:-1|max:11',
            'stageBlocks.*.position_y' => 'required|integer|min:-1|max:7',
            'stageBlocks.*.colspan' => 'nullable|integer|min:1|max:12',
            'stageBlocks.*.rowspan' => 'nullable|integer|min:1|max:8',
            'stageBlocks.*' => [$spanFits],
            'markerBlocks' => 'sometimes|array',
            'markerBlocks.*.id' => ['nullable', $ownedId($room->markerBlocks(), 'The selected marker block id is invalid for this room.')],
            'markerBlocks.*.type' => 'required|string|in:entrance,comment',
            'markerBlocks.*.name' => 'required|string|max:255',
            'markerBlocks.*.position_x' => 'required|integer|min:-1|max:11',
            'markerBlocks.*.position_y' => 'required|integer|min:-1|max:7',
            'markerBlocks.*.rotation' => 'nullable|integer|in:0,90,180,270',
            'markerBlocks.*.colspan' => 'nullable|integer|min:1|max:12',
            'markerBlocks.*.rowspan' => 'nullable|integer|min:1|max:8',
            'markerBlocks.*' => [
                $spanFits,
                function (string $_attribute, $value, $fail) {
                    $type = $value['type'] ?? null;
                    $x = isset($value['position_x']) ? (int) $value['position_x'] : null;
                    $y = isset($value['position_y']) ? (int) $value['position_y'] : null;
                    if ($type === 'comment' && ($x === -1 || $y === -1)) {
                        $fail('Comment markers must have valid grid coordinates.');
                    }
                    if ($type === 'entrance' && ($x === -1) === ($y === -1)) {
                        $fail('Entrance markers must be placed on a row or column.');
                    }
                },
            ],
            'blocks' => 'required|array',
            'blocks.*.id' => ['required', $ownedId($room->blocks(), 'The selected block id is invalid for this room.')],
            'blocks.*.name' => 'required|string|max:255',
            'blocks.*.position_x' => 'required|integer|min:-1|max:11',
            'blocks.*.position_y' => 'required|integer|min:-1|max:7',
            'blocks.*.rotation' => 'required|integer|in:0,90,180,270',
            'blocks.*.colspan' => 'nullable|integer|min:1|max:12',
            'blocks.*.rowspan' => 'nullable|integer|min:1|max:8',
            'blocks.*' => [$spanFits],
            'blocks.*.rowsData' => 'nullable|array',
            'blocks.*.rowsData.*.rowNumber' => 'integer|min:1|max:50',
            'blocks.*.rowsData.*.seatCount' => 'integer|min:1|max:100',
            'blocks.*.rowsData.*.isCustom' => 'nullable|boolean',
            'blocks.*.rowsData.*.alignment' => 'nullable|string|in:left,center,right',
        ]);

        $this->validateNoOverlaps($request);

        $blockIdMap = [];

        DB::transaction(function () use ($request, $room, &$blockIdMap) {
            if ($request->has('stageBlocks')) {
                $this->reconcileBlocks($room, $room->stageBlocks(), $request->stageBlocks, function ($data, $index) {
                    return [
                        'name' => $data['name'],
                        'type' => 'stage',
                        'position_x' => $data['position_x'],
                        'position_y' => $data['position_y'],
                        'rotation' => 0,
                        'colspan' => $data['colspan'] ?? 1,
                        'rowspan' => $data['rowspan'] ?? 1,
                        'order' => $index,
                    ];
                }, $blockIdMap);
            }

            if ($request->has('markerBlocks')) {
                $this->reconcileBlocks($room, $room->markerBlocks(), $request->markerBlocks, function ($data, $index) {
                    return [
                        'name' => $data['name'],
                        'type' => $data['type'],
                        'position_x' => $data['position_x'],
                        'position_y' => $data['position_y'],
                        'rotation' => $data['rotation'] ?? 0,
                        'colspan' => $data['colspan'] ?? 1,
                        'rowspan' => $data['rowspan'] ?? 1,
                        'order' => $index,
                    ];
                }, $blockIdMap);
            }

            $nextBlockOrder = ($room->blocks()->max('order') ?? -1) + 1;

            // Update blocks
            foreach ($request->blocks as $blockData) {
                $isTempId = is_string($blockData['id']) && str_starts_with($blockData['id'], 'temp-');

                if ($isTempId) {
                    $block = $room->allBlocks()->create([
                        'name' => $blockData['name'],
                        'type' => 'seating',
                        'position_x' => $blockData['position_x'],
                        'position_y' => $blockData['position_y'],
                        'rotation' => $blockData['rotation'],
                        'colspan' => $blockData['colspan'] ?? 1,
                        'rowspan' => $blockData['rowspan'] ?? 1,
                        'order' => $nextBlockOrder++,
                    ]);
                    $blockIdMap[$blockData['id']] = $block->id;
                } else {
                    $block = $room->blocks()->where('id', $blockData['id'])->first();
                }

                if ($block) {
                    // Update block position, rotation, and name
                    $block->update([
                        'name' => $blockData['name'],
                        'position_x' => $blockData['position_x'],
                        'position_y' => $blockData['position_y'],
                        'rotation' => $blockData['rotation'],
                        'colspan' => $blockData['colspan'] ?? 1,
                        'rowspan' => $blockData['rowspan'] ?? 1,
                    ]);

                    // If rowsData is provided, update the block structure
                    if (isset($blockData['rowsData']) && is_array($blockData['rowsData'])) {
                        // Delete existing rows (this will cascade to seats)
                        $block->rows()->delete();

                        $seats = [];

                        // Create new rows with specified seat counts and custom seat counts
                        foreach ($blockData['rowsData'] as $rowData) {
                            $customSeatCount = isset($rowData['isCustom']) && $rowData['isCustom'] ? $rowData['seatCount'] : null;
                            $alignment = $rowData['alignment'] ?? 'center';

                            $row = $block->rows()->create([
                                'name' => "Row {$rowData['rowNumber']}",
                                'order' => $rowData['rowNumber'],
                                'seats_count' => $rowData['seatCount'],
                                'custom_seat_count' => $customSeatCount,
                                'alignment' => $alignment,
                            ]);

                            for ($seatIndex = 1; $seatIndex <= $rowData['seatCount']; $seatIndex++) {
                                $seats[] = [
                                    'row_id' => $row->id,
                                    'label' => $this->numberToLetter($seatIndex),
                                    'number' => $seatIndex,
                                ];
                            }
                        }

                        foreach (array_chunk($seats, 500) as $chunk) {
                            Seat::insert($chunk);
                        }
                    }
                }
            }
        });

        // Seat::insert and the query-builder writes above skip the model hooks.
        RoomLayoutLoader::invalidate();

        return back()
            ->with('success', 'Room layout updated successfully!')
            ->with('blockIdMap', $blockIdMap);
    }

    // Checks placed footprints (stage/marker/seating blocks) for overlaps after field validation has
    // passed. Items with an unplaced axis (position_x or position_y === -1) are skipped, mirroring the
    // $spanFits bounds check above: unplaced blocks and axis-band entrance markers have no footprint
    // to compare here.
    private function validateNoOverlaps(Request $request): void
    {
        $rects = [];

        foreach (['stageBlocks', 'markerBlocks', 'blocks'] as $collection) {
            foreach ($request->input($collection, []) as $index => $item) {
                $x = isset($item['position_x']) ? (int) $item['position_x'] : -1;
                $y = isset($item['position_y']) ? (int) $item['position_y'] : -1;
                if ($x === -1 || $y === -1) {
                    continue;
                }

                $colspan = isset($item['colspan']) ? (int) $item['colspan'] : 1;
                $rowspan = isset($item['rowspan']) ? (int) $item['rowspan'] : 1;

                $rects[] = [
                    'attribute' => "{$collection}.{$index}.position_x",
                    'x1' => $x,
                    'y1' => $y,
                    'x2' => $x + $colspan - 1,
                    'y2' => $y + $rowspan - 1,
                ];
            }
        }

        $errors = [];
        for ($i = 0; $i < count($rects); $i++) {
            for ($j = $i + 1; $j < count($rects); $j++) {
                $a = $rects[$i];
                $b = $rects[$j];
                $overlaps = $a['x1'] <= $b['x2'] && $a['x2'] >= $b['x1'] && $a['y1'] <= $b['y2'] && $a['y2'] >= $b['y1'];
                if ($overlaps) {
                    $errors[$a['attribute']] = 'This block overlaps another block.';
                    $errors[$b['attribute']] = 'This block overlaps another block.';
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function createBlock(Request $request, Room $room)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        // Get the next sort order
        $nextSort = $room->blocks()->max('order') + 1;

        $block = $room->allBlocks()->create([
            'name' => $request->name,
            'type' => 'seating',
            'position_x' => 0,  // Default position 0,0
            'position_y' => 0,
            'rotation' => 0,
            'order' => $nextSort,
        ]);

        return back()->with('success', 'Block created successfully!');
    }

    public function deleteBlock(Room $room, $blockId)
    {
        $block = $room->blocks()->where('id', $blockId)->first();

        if (! $block) {
            return back()->with('error', 'Block not found.');
        }

        // Delete the block (this will cascade to rows and seats)
        $block->delete();

        return back()->with('success', 'Block deleted successfully!');
    }

    /**
     * Delete blocks in $scope absent from $submitted, then update-or-create the rest.
     *
     * @param  HasMany  $scope
     * @param  array<int,array<string,mixed>>  $submitted
     */
    private function reconcileBlocks(Room $room, $scope, array $submitted, callable $attributes, array &$blockIdMap = []): void
    {
        $isTempId = fn ($id) => is_string($id) && str_starts_with($id, 'temp-');

        $submittedIds = collect($submitted)
            ->pluck('id')
            ->filter(fn ($id) => $id !== null && ! $isTempId($id))
            ->all();
        $toDelete = array_diff($scope->clone()->pluck('id')->all(), $submittedIds);

        if (! empty($toDelete)) {
            $scope->clone()->whereIn('id', $toDelete)->delete();
        }

        foreach ($submitted as $index => $data) {
            $values = $attributes($data, $index);
            $id = $data['id'] ?? null;

            if ($id !== null && ! $isTempId($id)) {
                $scope->clone()->where('id', $id)->update($values);
            } else {
                $block = $room->allBlocks()->create($values);
                if ($id !== null) {
                    $blockIdMap[$id] = $block->id;
                }
            }
        }
    }

    private function numberToLetter(int $number): string
    {
        $result = '';
        while ($number > 0) {
            $number--; // Make it 0-based
            $result = chr(65 + ($number % 26)).$result;
            $number = intval($number / 26);
        }

        return $result;
    }
}
