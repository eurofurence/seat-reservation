# Graph Report - seat-reservation  (2026-11-29)

## Corpus Check
- 328 files · ~123,706 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 26 file(s) not represented in the graph (top: (none) 17, .csv 3, .disabled 1)

## Summary
- 2337 nodes · 4506 edges · 162 communities (85 shown, 77 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 140 edges (avg confidence: 0.86)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `82a1b7f1`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- EventShow.vue
- DateTimePicker.vue
- ImportGuestList.vue
- ShowBooking.vue
- vue
- PopoverContent.vue
- SeatAssigner
- Controller
- @lucide/vue
- IndexBooking.vue
- @inertiajs/vue3
- TestCase
- Bulk Booking Import — Usage Guide
- EventForm.vue
- BookingImportTest
- Calendar.vue
- ImportProposalBuilder
- config/app.php
- IndexEvent.vue
- AuthController
- Bulk Booking Import — Usage Guide
- devDependencies
- RoomIndex.vue
- AdminControllerTest
- AdminDashboardTest
- RoomLayoutController2Test
- BookingCodeGenerationTest
- button/index.ts
- saveLayout
- BookingManagementTest
- updates
- Booking
- BookingUnitTest
- Textarea.vue
- BookingCsvExporter
- EventMatcher
- BlockTest
- Badge.vue
- Edit.vue
- BookingCodeIntegrationTest
- Getting Started
- SvgUtilities
- Authenticate
- Domain Model Relationships
- Testing Patterns
- ImportSessionStore
- EventIndex.vue
- wf
- BookingControllerTest
- Calendar.vue
- fm
- laravel.test
- Room
- useToast
- EventForm.vue
- RoomLayoutControllerTest
- Illuminate\Database\Eloquent\Factories\Factory
- dialog/index.ts
- Event
- ConfirmImportController.php
- with
- Handler.php
- TelegramNotificationService
- SeatLayout.vue
- @playwright/test
- BookingSecurityTest
- layout.ts
- compilerOptions
- Illuminate\Database\Schema\Blueprint
- RoomAdminControllerTest
- components.json
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- 2026_07_26_113314_add_colspan_and_rowspan_to_blocks_table.php
- Input.vue
- ColspanRowspanMigrationTest
- with
- canPlaceEntrance
- require
- Closure
- 2026_07_23_151046_convert_event_datetimes_to_utc.php
- createExtensionManager
- layoutGrid.ts
- span
- require-dev
- composer.json
- beforeLayout
- config
- Illuminate\Database\Seeder
- Command.vue
- Kernel
- compilerOptions
- r
- EF Seating Reservation Admin Panel
- psr-4
- scripts
- 2025_08_18_025621_add_max_tickets_to_events_table.php
- 2025_08_20_222357_add_seats_count_to_rows_table.php
- 2025_08_21_005435_add_type_to_blocks_table.php
- 2025_08_21_052055_update_bookings_table_for_manual_bookings.php
- 2025_08_21_084639_add_custom_seat_count_to_rows_table.php
- 2025_08_25_073040_remove_ticket_given_from_bookings_table.php
- 2025_08_25_090646_add_alignment_to_rows_table.php
- 2025_08_25_115813_update_booking_code_length_to_three.php
- 2026_07_10_000000_add_booking_starts_at_to_events_table.php
- 2026_07_28_132443_add_created_by_to_bookings_table.php
- beforeLayout
- TrustHosts
- 2014_10_12_000000_create_users_table.php
- 2024_01_24_094812_create_blocks_table.php
- 2024_01_24_094812_create_events_table.php
- 2024_01_24_094928_create_rows_table.php
- 2024_01_24_095019_create_seats_table.php
- 2024_01_24_095132_create_bookings_table.php
- 2024_09_15_200817_create_job_batches_table.php
- autoload-dev
- extra
- inertia.d.ts
- master-page.blade.php
- order-card.blade.php
- seating-card-single.blade.php
- SidebarMenuButton.vue
- fQ
- scripts
- ImportProposalBuilder.php
- E2E tests (Playwright)
- EF Seating Reservation
- Route Structure
- redis
- environment
- Implementation Patterns
- environment
- healthcheck
- volumes
- ✅ Correct Inertia.js Patterns
- depends_on
- mysql
- Development Commands
- Common Issues
- UI Components & TypeScript
- .claude/CLAUDE.md
- copilot-instructions.md

## God Nodes (most connected - your core abstractions)
1. `BookingImportTest` - 90 edges
2. `vue` - 82 edges
3. `Event` - 67 edges
4. `Room` - 65 edges
5. `Booking` - 55 edges
6. `cn()` - 55 edges
7. `TestCase` - 54 edges
8. `Block` - 52 edges
9. `BookingControllerTest` - 50 edges
10. `Controller` - 44 edges

## Surprising Connections (you probably didn't know these)
- `Ready-made test files` --references--> `Block`  [INFERRED]
  docs/booking-import/README.md → app/Models/Block.php
- `Troubleshooting` --references--> `Block`  [INFERRED]
  docs/booking-import/README.md → app/Models/Block.php
- `Controllers` --references--> `BookingCsvExporter`  [INFERRED]
  CLAUDE.md → app/Booking/BookingCsvExporter.php
- `Controllers` --references--> `EventMatcher`  [INFERRED]
  CLAUDE.md → app/Booking/EventMatcher.php
- `Controllers` --references--> `GlobalImportSession`  [INFERRED]
  CLAUDE.md → app/Booking/GlobalImportSession.php

## Import Cycles
- 2-file cycle: `resources/js/Components/ui/badge/Badge.vue -> resources/js/Components/ui/badge/index.ts -> resources/js/Components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/Components/ui/calendar/Calendar.vue -> resources/js/Components/ui/calendar/index.ts -> resources/js/Components/ui/calendar/Calendar.vue`
- 2-file cycle: `resources/js/Components/ui/button/Button.vue -> resources/js/Components/ui/button/index.ts -> resources/js/Components/ui/button/Button.vue`
- 2-file cycle: `resources/js/Components/ui/alert/Alert.vue -> resources/js/Components/ui/alert/index.ts -> resources/js/Components/ui/alert/Alert.vue`

## Communities (162 total, 77 thin omitted)

### Community 0 - "EventShow.vue"
Cohesion: 0.06
Nodes (19): debouncedSearch(), deleteOpen, deletingBooking, { download }, editingBooking, editOpen, EventProp, handleSearch() (+11 more)

### Community 1 - "DateTimePicker.vue"
Cohesion: 0.08
Nodes (17): date, emit, parseDateTime(), parseTime(), Props, props, time, timeValue (+9 more)

### Community 2 - "ImportGuestList.vue"
Cohesion: 0.10
Nodes (16): activeIndex, expandedIndices, ImportGuest, isCollapsedAlreadyBooked(), isCollapsible(), props, renamePending(), selectGuest() (+8 more)

### Community 3 - "ShowBooking.vue"
Cohesion: 0.09
Nodes (11): bookingCodeForm, form, props, bookingStatus, canModify, form, props, showRoomPlan (+3 more)

### Community 4 - "vue"
Cohesion: 0.09
Nodes (26): vue, props, props, props, props, props, props, props (+18 more)

### Community 5 - "PopoverContent.vue"
Cohesion: 0.14
Nodes (9): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+1 more)

### Community 6 - "SeatAssigner"
Cohesion: 0.20
Nodes (3): {closure#1}(), SeatAssigner, {closure#4}()

### Community 7 - "Controller"
Cohesion: 0.04
Nodes (23): AdminController, AutoPlaceSeatsController, ConfirmImportController, DeleteBookingController, EventAdminController, ExportAllBookingsController, ExportBookingsController, GlobalImportTemplateController (+15 more)

### Community 8 - "@lucide/vue"
Cohesion: 0.08
Nodes (22): dependencies, dayjs@^1.11.23, @lucide/vue@^1.61.0, @panzoom/panzoom@^4.6.2, reka-ui@^2.11.0, tailwindcss@^4.3.3, tw-animate-css@^1.4.0, ziggy-js@^2.6.5 (+14 more)

### Community 9 - "IndexBooking.vue"
Cohesion: 0.16
Nodes (15): info, props, getBookerName(), getBookerType(), getGuestName(), getSeatInfo(), BookingStatus, Booking (+7 more)

### Community 10 - "@inertiajs/vue3"
Cohesion: 0.11
Nodes (11): @inertiajs/vue3, FlashMessages, page, removeListener, showFlashMessages(), { success, error, warning, info }, page, props (+3 more)

### Community 11 - "TestCase"
Cohesion: 0.05
Nodes (11): Row, Seat, User, DevOnlyRoutesTest, BookingCoreTest, EventBookingWindowUpdateTest, FlashMessageTest, PreventStaleCacheTest (+3 more)

### Community 12 - "Bulk Booking Import — Usage Guide"
Cohesion: 0.10
Nodes (15): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#3}(), {closure#4}(), {closure#5}() (+7 more)

### Community 13 - "EventForm.vue"
Cohesion: 0.14
Nodes (10): cancel(), emit, Event, EventFormFields, form, isEditMode, Props, props (+2 more)

### Community 15 - "Calendar.vue"
Cohesion: 0.12
Nodes (4): delegatedProps, emits, forwarded, props

### Community 17 - "config/app.php"
Cohesion: 0.09
Nodes (4): AppServiceProvider, AuthServiceProvider, EventServiceProvider, RouteServiceProvider

### Community 18 - "IndexEvent.vue"
Cohesion: 0.21
Nodes (9): props, alertVariants, AlertVariants, formatDateTime(), getTicketAvailabilityStatus(), getTicketBadgeText(), openEvents, props (+1 more)

### Community 20 - "Bulk Booking Import — Usage Guide"
Cohesion: 0.17
Nodes (12): Bulk Booking Import — Usage Guide, Collecting submissions via Nextcloud Forms, Global import (all events at once), If someone else books a seat while you're reviewing, Limits, Re-importing a CSV, Ready-made test files, Step-by-step usage (+4 more)

### Community 21 - "devDependencies"
Cohesion: 0.09
Nodes (29): devDependencies, autoprefixer@^10.6.1, axios@^1.20.0, class-variance-authority@^0.7.1, clsx@^2.1.1, @inertiajs/vue3@^3.9.1, laravel-vite-plugin@^3.2.0, @playwright/test@^1.64.1 (+21 more)

### Community 22 - "RoomIndex.vue"
Cohesion: 0.17
Nodes (6): createForm, deleteForm, props, roomToDelete, showCreateModal, showDeleteDialog

### Community 27 - "button/index.ts"
Cohesion: 0.15
Nodes (13): Props, props, buttonVariants, ButtonVariants, delegatedProps, forwardedProps, props, delegatedProps (+5 more)

### Community 28 - "saveLayout"
Cohesion: 0.20
Nodes (9): applyBlockIdMap(), confirmDeleteBookingsAndSave(), requestSaveLayout(), saveLayout(), showSaveError(), toBlockPayload(), toMarkerPayload(), toRowPayload() (+1 more)

### Community 31 - "updates"
Cohesion: 0.25
Nodes (7): interval, updates, directory, open-pull-requests-limit, package-ecosystem, schedule, version

### Community 34 - "Textarea.vue"
Cohesion: 0.21
Nodes (5): emits, modelValue, props, vue, ComponentCustomProperties

### Community 39 - "Badge.vue"
Cohesion: 0.47
Nodes (4): delegatedProps, props, badgeVariants, BadgeVariants

### Community 40 - "Edit.vue"
Cohesion: 0.04
Nodes (35): addMarker(), addStageBlock(), BlockPayload, canConfirmDelete, CellType, closeNewBlockDialog(), collapsedPanels, createNewBlock() (+27 more)

### Community 42 - "Getting Started"
Cohesion: 0.40
Nodes (5): Docker development, Getting Started, Local development, Production image, Useful commands

### Community 43 - "SvgUtilities"
Cohesion: 0.09
Nodes (3): MasterCardSvgGenerator, OrderCardSvgGenerator, SvgUtilities

### Community 45 - "Domain Model Relationships"
Cohesion: 0.50
Nodes (3): Domain Model Relationships, Key Model Methods, Seating Hierarchy

### Community 46 - "Testing Patterns"
Cohesion: 0.67
Nodes (3): Inertia.js Test Data Access, PDF Generation Testing, Testing Patterns

### Community 47 - "ImportSessionStore"
Cohesion: 0.32
Nodes (3): GlobalImportSession, ImportBookingWriter, ImportSessionStore

### Community 49 - "EventIndex.vue"
Cohesion: 0.05
Nodes (30): isProcessing, open, props, form, nameChanged, open, originalName, props (+22 more)

### Community 56 - "Calendar.vue"
Cohesion: 0.07
Nodes (23): @vueuse/core, delegatedProps, forwardedProps, props, delegatedProps, forwardedProps, props, props (+15 more)

### Community 62 - "laravel.test"
Cohesion: 0.18
Nodes (11): WWWGROUP, args, context, dockerfile, build, extra_hosts, image, networks (+3 more)

### Community 64 - "Room"
Cohesion: 0.13
Nodes (3): {closure#7}(), RoomLayoutController, Room

### Community 66 - "useToast"
Cohesion: 0.19
Nodes (14): Props, { toasts, removeToast }, state, Toast, ToastState, useToast(), addToast(), error() (+6 more)

### Community 70 - "EventForm.vue"
Cohesion: 0.06
Nodes (27): reka-ui, props, emits, forwarded, props, delegatedProps, emits, forwarded (+19 more)

### Community 74 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (7): BlockFactory, BookingFactory, EventFactory, RoomFactory, RowFactory, SeatFactory, UserFactory

### Community 81 - "dialog/index.ts"
Cohesion: 0.09
Nodes (16): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+8 more)

### Community 82 - "Event"
Cohesion: 0.15
Nodes (5): RoomLayoutLoader, BookingController, {closure#1}(), Event, Fixtures

### Community 92 - "with"
Cohesion: 0.06
Nodes (38): needs, runs-on, steps, needs, runs-on, steps, PLAYWRIGHT_BASE_URL, jobs (+30 more)

### Community 96 - "TelegramNotificationService"
Cohesion: 0.05
Nodes (8): CheckFullyBookedRooms, CheckReservationPeriods, SeedE2EData, {closure#1}(), HandleInertiaRequests, SocialiteIdentityProvider, TelegramNotificationService, TelegramNotificationServiceTest

### Community 104 - "SeatLayout.vue"
Cohesion: 0.10
Nodes (24): Props, blockBounds, emit, GridCell, GridCellBlock, GridCellCovered, GridCellEntrance, GridCellNamed (+16 more)

### Community 106 - "@playwright/test"
Cohesion: 0.07
Nodes (5): @playwright/test, cases, dateTimeField(), pickDate(), setDateTime()

### Community 112 - "layout.ts"
Cohesion: 0.11
Nodes (18): emit, getBlockNameClasses, getLayoutClasses, handleSeatClick(), handleSeatHover(), handleSeatLeave(), props, Alignment (+10 more)

### Community 115 - "compilerOptions"
Cohesion: 0.09
Nodes (21): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+13 more)

### Community 116 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.13
Nodes (8): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}()

### Community 122 - "components.json"
Cohesion: 0.12
Nodes (16): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+8 more)

### Community 125 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 126 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.13
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 130 - "2026_07_26_113314_add_colspan_and_rowspan_to_blocks_table.php"
Cohesion: 0.19
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), mergeAdjacentBlocks(), mergeRoomType(), roomIds(), splitSpannedBlocks()

### Community 133 - "Input.vue"
Cohesion: 0.14
Nodes (9): coerceInputValue(), commit(), composing, emits, inputRef, onCompositionEnd(), onInput(), props (+1 more)

### Community 138 - "with"
Cohesion: 0.06
Nodes (32): permissions, runs-on, steps, jobs, build-docker, name, on, push (+24 more)

### Community 141 - "canPlaceEntrance"
Cohesion: 0.29
Nodes (13): blockRect(), canPlace(), canPlaceEntrance(), commitSpan(), entranceBand(), entranceRects(), getMarkerPlacementStatus(), handleCellClick() (+5 more)

### Community 142 - "require"
Cohesion: 0.17
Nodes (12): require, guzzlehttp/guzzle, inertiajs/inertia-laravel, laravel/framework, laravel/octane, laravel/socialite, laravel/tinker, league/flysystem-aws-s3-v3 (+4 more)

### Community 143 - "Closure"
Cohesion: 0.33
Nodes (3): AdminMiddleware, PreventStaleCache, RedirectIfAuthenticated

### Community 144 - "2026_07_23_151046_convert_event_datetimes_to_utc.php"
Cohesion: 0.36
Nodes (9): alreadyConverted(), assertMysql(), assertTimezoneTablesLoaded(), assertWithinTimestampRange(), changeColumnTypes(), {closure#2}(), convertValues(), down() (+1 more)

### Community 148 - "layoutGrid.ts"
Cohesion: 0.36
Nodes (9): blockRect(), canPlace(), others, clampSpan(), inGrid(), Rect, rectOnGrid(), rectsOverlap() (+1 more)

### Community 153 - "span"
Cohesion: 0.27
Nodes (10): span(), blockFromProp(), inGrid(), layoutGrid, markerCells(), markerFromProp(), markerOrientation(), placeSpanned() (+2 more)

### Community 154 - "require-dev"
Cohesion: 0.25
Nodes (8): require-dev, fakerphp/faker, laravel/pint, laravel/sail, mockery/mockery, nunomaduro/collision, phpunit/phpunit, spatie/laravel-ignition

### Community 159 - "composer.json"
Cohesion: 0.25
Nodes (7): description, keywords, license, minimum-stability, name, prefer-stable, type

### Community 162 - "config"
Cohesion: 0.33
Nodes (6): php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 166 - "Command.vue"
Cohesion: 0.38
Nodes (6): file, inputRef, isDragging, onChange(), onDrop(), setFile()

### Community 168 - "compilerOptions"
Cohesion: 0.33
Nodes (5): compilerOptions, baseUrl, paths, exclude, ziggy-js

### Community 170 - "EF Seating Reservation Admin Panel"
Cohesion: 0.14
Nodes (14): Architecture, Database Query Optimization, EF Seating Reservation Admin Panel, File Structure, graphify, Laravel Controller Patterns, Laravel Controller Usage, Manual Booking Controller Pattern (+6 more)

### Community 171 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 172 - "scripts"
Cohesion: 0.40
Nodes (5): scripts, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd

### Community 197 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 198 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 233 - "scripts"
Cohesion: 0.25
Nodes (8): scripts, build, dev, pretest:e2e, test:build-version, test:e2e, test:e2e:ui, type-check

### Community 236 - "E2E tests (Playwright)"
Cohesion: 0.20
Nodes (5): Before every run, E2E tests (Playwright), One-time setup per environment, Running, What's covered

### Community 237 - "EF Seating Reservation"
Cohesion: 0.18
Nodes (11): About, Admin, Booking Behavior and Limits, EF Seating Reservation, End-to-end tests (Playwright), Features, License, Public (+3 more)

### Community 238 - "Route Structure"
Cohesion: 0.67
Nodes (3): Actual Route Names (from web.php), Admin Routes, Route Structure

### Community 239 - "redis"
Cohesion: 0.20
Nodes (9): networks, sail, image, networks, ports, volumes, driver, services (+1 more)

### Community 243 - "environment"
Cohesion: 0.29
Nodes (7): MYSQL_ALLOW_EMPTY_PASSWORD, MYSQL_DATABASE, MYSQL_PASSWORD, MYSQL_ROOT_HOST, MYSQL_ROOT_PASSWORD, MYSQL_USER, environment

### Community 251 - "Implementation Patterns"
Cohesion: 0.33
Nodes (6): Admin Dashboard Lookup, Architecture, Booking Code System, Code Generation, Implementation Patterns, User Interface vs Admin Manual Bookings

### Community 252 - "environment"
Cohesion: 0.33
Nodes (6): IGNITION_LOCAL_SITES_PATH, LARAVEL_SAIL, WWWUSER, XDEBUG_CONFIG, XDEBUG_MODE, environment

### Community 253 - "healthcheck"
Cohesion: 0.47
Nodes (6): interval, retries, test, timeout, healthcheck, healthcheck

### Community 254 - "volumes"
Cohesion: 0.33
Nodes (6): driver, driver, volumes, sail-mysql, sail-playwright-browsers, sail-redis

### Community 258 - "✅ Correct Inertia.js Patterns"
Cohesion: 0.40
Nodes (5): ❌ Avoid These Patterns, ✅ Correct Inertia.js Patterns, Form Submissions, Navigation with Link Component, Request Handling Patterns

### Community 259 - "depends_on"
Cohesion: 0.40
Nodes (5): mysql, redis, depends_on, condition, condition

### Community 260 - "mysql"
Cohesion: 0.40
Nodes (5): image, networks, ports, volumes, mysql

### Community 262 - "Development Commands"
Cohesion: 0.50
Nodes (4): Backend Development, Database, Development Commands, Frontend Development

### Community 263 - "Common Issues"
Cohesion: 0.50
Nodes (4): Common Issues, Layout Issues, Route 404s, TypeScript Errors

### Community 264 - "UI Components & TypeScript"
Cohesion: 0.50
Nodes (4): Layout System, shadcn/vue Components, TypeScript Configuration, UI Components & TypeScript

## Knowledge Gaps
- **3 isolated node(s):** `pdf.card-layout`, `pdf.card-layout`, `pdf.card-layout`
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1204 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **77 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `vue` connect `vue` to `EventShow.vue`, `DateTimePicker.vue`, `ImportGuestList.vue`, `ShowBooking.vue`, `Input.vue`, `PopoverContent.vue`, `@lucide/vue`, `IndexBooking.vue`, `@inertiajs/vue3`, `EventForm.vue`, `Calendar.vue`, `IndexEvent.vue`, `devDependencies`, `RoomIndex.vue`, `button/index.ts`, `Textarea.vue`, `Command.vue`, `Badge.vue`, `Edit.vue`, `EventIndex.vue`, `Calendar.vue`, `useToast`, `EventForm.vue`, `dialog/index.ts`, `SeatLayout.vue`, `layout.ts`?**
  _High betweenness centrality (0.058) - this node is a cross-community bridge._
- **What connects `pdf.card-layout`, `pdf.card-layout`, `pdf.card-layout` to the rest of the system?**
  _3 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `EventShow.vue` be split into smaller, more focused modules?**
  _Cohesion score 0.0625 - nodes in this community are weakly interconnected._
- **Why does `Event` connect `Event` to `Booking`, `TelegramNotificationService`, `Room`, `2024_01_24_095132_create_bookings_table.php`, `BookingCsvExporter`, `EventMatcher`, `SeatAssigner`, `Controller`, `BookingImportTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `TestCase`, `Bulk Booking Import — Usage Guide`, `SvgUtilities`, `BookingImportTest`, `BookingSecurityTest`, `ImportProposalBuilder`, `ImportProposalBuilder.php`?**
  _High betweenness centrality (0.051) - this node is a cross-community bridge._
- **Should `DateTimePicker.vue` be split into smaller, more focused modules?**
  _Cohesion score 0.07956989247311828 - nodes in this community are weakly interconnected._
- **Why does `Booking` connect `Booking` to `Room`, `BookingUnitTest`, `BookingImportTest.php`, `BookingCsvExporter`, `Controller`, `Illuminate\Database\Eloquent\Factories\Factory`, `TestCase`, `Bulk Booking Import — Usage Guide`, `SvgUtilities`, `BookingSecurityTest`, `Event`, `ImportProposalBuilder.php`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `ImportGuestList.vue` be split into smaller, more focused modules?**
  _Cohesion score 0.09655172413793103 - nodes in this community are weakly interconnected._