# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

# EF Seating Reservation Admin Panel

## Architecture

This application uses **Laravel 13 + Inertia.js 3 + Vue 3** with **shadcn/vue** components. The core domain models represent a hierarchical seating structure:

- **Room** → contains multiple **Blocks** (seating sections)
- **Block** → contains multiple **Rows** (with positioning/rotation)
- **Row** → contains multiple **Seats** 
- **Seat** → can be booked for **Events**

## Development Commands

### Frontend Development
```bash
npm run dev            # Development with HMR
npm run build          # Production build
```

### Backend Development
```bash
php artisan serve      # Start Laravel development server
php artisan test       # Run PHPUnit tests
php artisan test --filter="TestClass" # Run specific test class
php artisan test --filter="test_method_name" # Run specific test method
vendor/bin/pint        # Format PHP code with Laravel Pint

# Route management
php artisan route:list # View all routes with names, methods, and URIs
php artisan route:list --name=admin # Filter routes by name pattern
php artisan route:list --path=admin # Filter routes by URI pattern
php artisan route:list --method=GET # Filter routes by HTTP method
php artisan route:clear # Clear route cache
```

### Database
```bash
php artisan migrate    # Run migrations
php artisan migrate:fresh --seed  # Fresh database with seeding
```

## Request Handling Patterns

### ✅ Correct Inertia.js Patterns

#### Navigation with Link Component
Always use Inertia's Link component for navigation:

```vue
<script setup>
import { Link } from '@inertiajs/vue3'
</script>

<template>
  <!-- Correct: Use Link with route helper -->
  <Link :href="route('admin.rooms.layout', room.id)">
    <Button as="span">Floor Plan</Button>
  </Link>
  
  <!-- For programmatic navigation, use router -->
  <Button @click="router.visit(route('admin.rooms.edit', room.id))">Edit</Button>
</template>
```

#### Form Submissions
Always use the Inertia.js `useForm` helper for form operations:

```javascript
import { useForm } from '@inertiajs/vue3'

const form = useForm({
  name: '',
  email: ''
})

// Submit
form.post(route('admin.users.store'), {
  onSuccess: () => form.reset()
})

// Update
form.put(route('admin.users.update', user.id))

// Delete
const deleteForm = useForm({})
deleteForm.delete(route('admin.users.destroy', user.id))
```

### ❌ Avoid These Patterns

- Don't use `/api` routes with Inertia.js - use named routes
- Don't use `router.post()` directly for forms - use `form.post()`
- Don't use `fetch()` for form submissions - use Inertia forms
- Don't use `window.open()` or `window.location` for navigation - use Link component
- Don't use `<a>` tags directly - use Inertia's Link component

## Laravel Controller Patterns

```php
// Form submissions - redirect with flash message
public function store(Request $request)
{
    $user = User::create($request->validated());
    return redirect()->route('admin.users.index')
        ->with('success', 'User created successfully!');
}

// Page loads - return Inertia render
public function index()
{
    return Inertia::render('Admin/Users/Index', [
        'users' => User::all(),
        'title' => 'Users',
        'breadcrumbs' => []
    ]);
}
```

### Breadcrumbs

Breadcrumbs are passed as an array of `{title, route?, params?}` items. `AdminLayout` resolves links client-side with Ziggy `route()`

```php
'breadcrumbs' => [
    ['title' => 'Events', 'route' => 'admin.events.index'], // link
    ['title' => $event->name, 'route' => 'admin.events.show', 'params' => $event->id], // link with param
    ['title' => 'Import Preview'], // plaintext
],
```

- Omit `route` for so it renders as a `<span>`, instead of a link.
- The admin layout always adds an "Admin" breadcrumb linking to `admin.dashboard` to the start.
- `params` accepts anything Ziggy's `route()` does.

## Toast Notifications

The admin layout uses shadcn/vue toast notifications that automatically display Laravel flash messages:

### Laravel Controller Usage
```php
// Success message
return redirect()->route('admin.rooms.index')
    ->with('success', 'Room created successfully!');

// Error message
return back()->with('error', 'Something went wrong.');

// Warning message
return back()->with('warning', 'Please review your input.');

// Info message
return back()->with('info', 'Processing may take a few moments.');
```

### Manual Toast Usage in Vue (if needed)
```javascript
import { useToast } from '@/Components/ui/toast'

const { success, error, warning, info } = useToast()

// Show different toast types
success('Success', 'Operation completed!')
error('Error', 'An error occurred')
warning('Warning', 'Please be careful')
info('Info', 'Just letting you know')

// With options
toast.success('Saved!', {
  duration: 4000,
  description: 'Your changes have been saved.'
})
```

Flash messages are automatically displayed as toasts on:
- Page load
- After Inertia navigation
- After form submissions

## Route Structure

### Admin Routes
All admin routes use `admin.` prefix with middleware for authentication and shared admin data:

```php
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin', \App\Http\Middleware\ShareAdminData::class])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    // Routes are declared explicitly (no Route::resource) — see routes/web.php.
    // Single-action endpoints (import/export/cards/booking management) use
    // invokable controllers in app/Http/Controllers/Admin/.
});
```

### Actual Route Names (from web.php)
- `admin.dashboard` - Admin dashboard
- `admin.lookup-booking-code` - Booking code lookup
- `admin.events.index/store/update/destroy/show` - Event management
- `admin.events.export` / `admin.events.export-all` - CSV export (per event / all events)
- `admin.events.seating-cards` - Seating card PDF
- `admin.events.manual-booking` / `admin.events.toggle-pickup` / `admin.events.update-booking` / `admin.events.delete-booking` - Booking management
- `admin.events.import-bookings.template/propose/preview/confirm` - Bulk CSV import (single event)
- `admin.import-bookings.template/propose` - Global (cross-event) CSV import
- `admin.rooms.index/store/edit/update/destroy` - Room management
- `admin.rooms.layout` / `admin.rooms.layout.update` - Room floor plan editor
- `admin.rooms.blocks.create/delete` - Block management within rooms

## UI Components & TypeScript

### Layout System
Uses `defineOptions({ layout: AdminLayout })` for automatic layout wrapping:

```vue
<script setup lang="ts">
import AdminLayout from '@/Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })
</script>

<template>
  <Head :title="title" />
  <!-- Page content only - no layout wrapper needed -->
</template>
```

### TypeScript Configuration
- Uses strict TypeScript with path mapping: `@/*` → `./resources/js/*`
- Types defined in `resources/js/types`
- All Vue components should use `<script setup lang="ts">`

### shadcn/vue Components
Import from component folders using destructuring:
```vue
<script setup lang="ts">
// Import multiple components from the same folder
import { Card, CardHeader, CardTitle, CardContent } from '@/Components/ui/card'
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Table } from '@/Components/ui/table'
</script>
```

Each component now lives in its own folder with an `index.ts` export file. Always use destructured imports from the folder path, not individual `.vue` files.

## Domain Model Relationships

### Seating Hierarchy
```
Room (stage_x, stage_y positioning)
├── Block[] (positioned sections with rotation, sorted)
    ├── Row[] (named rows, sorted)
        ├── Seat[] (numbered seats with labels, sorted)
```

### Key Model Methods
- `Seat::isBookedForEvent($eventId)` - Check seat availability
- `Seat::getFullLabel()` - Returns "Block-Row-Label" format
- Models use `$guarded = []` and explicit `$fillable` arrays
- Most models disable timestamps with `$timestamps = false`

## File Structure

### Vue Components
- `resources/js/Pages/Admin/` - Admin page components
- `resources/js/Layouts/AdminLayout.vue` - Main admin layout
- `resources/js/Components/ui/` - shadcn/vue components
- `resources/js/lib/utils.ts` - Utility functions

### Controllers
- `app/Http/Controllers/Admin/` - Admin-specific controllers (single-action endpoints are invokable one-class-per-endpoint controllers, e.g. `ManualBookingController`, `SeatingCardsController`, `ExportBookingsController`, the `*Import*` controllers)
- `app/Booking/` - Shared plain-PHP booking logic the controllers call (`RoomLayoutLoader`, `SeatAssigner`, `ImportCsvParser`, `ImportProposalBuilder`, `ImportBookingWriter`, `BookingCsvExporter`, `EventMatcher`, `GlobalImportSession`)
- `app/Http/Middleware/ShareAdminData.php` - Shares data with admin views

## Common Issues

### Route 404s
- Ensure routes don't have `/api` prefix for Inertia pages
- Use `route()` helper in JavaScript instead of hardcoded URLs
- Check route names match between PHP and JavaScript

### TypeScript Errors
- Run `npm run build` to check for TypeScript compilation errors
- Ensure proper typing for props and component imports

### Layout Issues
- Don't manually wrap templates in layout components
- Use `defineOptions({ layout: AdminLayout })` only
- Flash messages are handled globally in AdminLayout

## Booking Code System

### Architecture
- 3-character alphanumeric booking codes (A-Z, 0-9) for easy ticket pickup
- Generated for **ALL** user interface bookings (regular users and admins)
- **NOT** generated for admin manual bookings (type: 'admin')
- Session-unique codes with collision detection

### Implementation Patterns

#### Code Generation
```php
// Booking::generateUniqueCode() (static, on the model)
public static function generateUniqueCode(): string
{
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    do {
        $code = $characters[random_int(0, 35)].$characters[random_int(0, 35)].$characters[random_int(0, 35)];
    } while (static::where('booking_code', $code)->exists());

    return $code;
}
```

#### User Interface vs Admin Manual Bookings
```php
// User interface bookings (through BookingController) - GET booking codes
$bookingCode = Booking::generateUniqueCode();
foreach ($data['seats'] as $seatData) {
    $event->bookings()->create([
        'booking_code' => $bookingCode,  // Same code for all seats in one booking
        'type' => 'online'
    ]);
}

// Admin manual bookings (through ManualBookingController) - NO booking codes
$bookings[] = [
    'type' => 'admin',    // Mark as admin booking
    'user_id' => null,    // No user association
    'booking_code' => null // No booking code for manual bookings
];
```

#### Admin Dashboard Lookup
```php
// AdminController::lookupBookingCode()
public function lookupBookingCode(Request $request)
{
    $request->validate(['booking_code' => 'required|string|size:3']);
    $bookingCode = strtoupper($request->booking_code);
    
    $booking = Booking::where('booking_code', $bookingCode)
        ->with('event')
        ->first();
        
    if (!$booking) {
        return back()->withErrors(['booking_code' => 'No booking found with this code.']);
    }
    
    // Redirect to event with booking code as a query-string filter
    return redirect()->route('admin.events.show', [
        'event' => $booking->event_id,
        'bookingcode' => $bookingCode,
    ]);
}
```

## Seat Card Printing

### Print-time toggle: `?include_unpicked`
The seating cards URL accepts an `include_unpicked` query parameter to control whether unpicked reservations are included.

- **Default (omitted):** only bookings with `picked_up_at != null` are printed
- **`?include_unpicked=1`:** all bookings are printed; unpicked ones display a visible **"Not Picked Up"** marker on the card

The checkbox in the "Print Seat Cards" button in `EventShow.vue` sets this param at print time.

```php
// SeatingCardsController (invokable)
if (! request()->boolean('include_unpicked')) {
    $bookingsQuery->whereNotNull('picked_up_at');
}
```

The marker is rendered in `resources/views/pdf/seating-card-single.blade.php`:
```blade
@if(is_null($booking->picked_up_at))
    <div class="not-picked-up">Not Picked Up</div>
@endif
```

## Performance Optimization Patterns

### Database Query Optimization
The codebase implements careful query optimization to avoid N+1 problems:

```php
// EventAdminController::show - Only load essential fields
$bookingsQuery = Booking::where('event_id', $id)
    ->select('id', 'event_id', 'user_id', 'seat_id', 'name', 'comment', 'picked_up_at', 'created_at', 'booking_code')
    ->withSeatDetails() // Booking scope: seat + row + block with minimal fields
    ->with('user:id,name');
```

### Manual Booking Controller Pattern
Admin manual bookings use different validation and field names:

```php
// ManualBookingController (invokable) validates 'guest_name'
$request->validate([
    'guest_name' => 'required|string|max:255',  // Note: guest_name, not name
    'comment' => 'nullable|string|max:1000',
    'seat_ids' => 'required|array|min:1',
    'seat_ids.*' => 'required|integer|exists:seats,id'
]);

// Vue component sends guest_name field  
const form = useForm({
    guest_name: manualBookingForm.value.guestName,
    comment: manualBookingForm.value.comment,
    seat_ids: selectedSeats.value
})
```

## Testing Patterns

### Inertia.js Test Data Access
```php
// Correct way to access Inertia props in tests
$props = $response->getOriginalContent()->getData()['page']['props'];
$bookings = $props['bookings'] ?? null;

// Handle paginated results
if (is_object($bookings) && method_exists($bookings, 'items')) {
    $bookingItems = $bookings->items();
} elseif (is_object($bookings) && isset($bookings->data)) {
    $bookingItems = $bookings->data;
}
```

### PDF Generation Testing
```php
// Picked-up bookings are always printed.
// Unpicked bookings are printed only when include_unpicked=1,
// and will display a visible 'Not Picked Up' marker on the seat card.
$booking = Booking::factory()->create([
    'event_id' => $event->id,
    'seat_id' => $seat->id,
    'picked_up_at' => now(), // omit or set null for unpicked
]);
```

## graphify

This project can keep a local knowledge graph at `graphify-out/` with god nodes, community structure, and cross-file relationships. Graphify outputs are generated locally and gitignored; do not stage or commit them or include them in pull requests.

Rules:
- When graphify-out/graph.json exists, run `graphify query "<question>"` before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. Read raw files only for lines the graph or an earlier read already located. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
