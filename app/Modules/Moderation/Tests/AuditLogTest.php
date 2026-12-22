<?php

use App\Models\User;
use App\Modules\Accounts\Actions\DeleteAccount;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Actions\RecordAudit;
use App\Modules\Moderation\Enums\AuditAction;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Moderation\Models\AuditLog;
use App\Modules\Moderation\Models\Report;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// Issue #12: the audit log. Role changes (from #4) are recorded, only admins can see it,
// nobody can change or delete an entry, and entries stay when an account is deleted,
// showing "deleted user".

beforeEach(function () {
    fakePostcodesIo();
    $this->admin = User::factory()->role(Role::Admin)->create(['name' => 'Ada Admin']);
});

// --- Role changes ---

// Changing someone's role adds an entry with who, whose, the old and new role, and when.
it('records role changes', function () {
    $user = User::factory()->create(['name' => 'Sam Smith']);

    $this->travelTo(now()->setTime(9, 30));
    $this->actingAs($this->admin)->patch(route('admin.users.role', $user), ['role' => 'moderator']);

    $entry = AuditLog::sole();
    expect($entry->action)->toBe(AuditAction::RoleChanged)
        ->and($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_user_id)->toBe($user->id)
        ->and($entry->details)->toBe(['from' => 'Individual', 'to' => 'Moderator'])
        ->and($entry->created_at->format('H:i'))->toBe('09:30');

    $this->actingAs($this->admin)->get(route('admin.audit-log'))
        ->assertOk()
        ->assertSee('Ada Admin')
        ->assertSee('Changed role')
        ->assertSee('Individual → Moderator')
        ->assertSee('Sam Smith');
});

// A refused role change adds nothing.
it('does not record a refused role change', function () {
    $this->actingAs(User::factory()->create())->patch(route('admin.users.role', $this->admin), ['role' => 'individual']);

    expect(AuditLog::count())->toBe(0);
});

// --- Who can see it ---

// Only admins can open the audit log, not moderators or anyone else.
it('only lets admins see the audit log', function (Role $role, bool $allowed) {
    $response = $this->actingAs(User::factory()->role($role)->create())->get(route('admin.audit-log'));

    $allowed ? $response->assertOk() : $response->assertForbidden();
})->with([
    [Role::Individual, false],
    [Role::FoodBusiness, false],
    [Role::Moderator, false],
    [Role::Admin, true],
]);

// --- Nobody can change or delete an entry ---

// The model refuses to change or delete an entry.
it('does not let code change or delete an entry', function () {
    $entry = app(RecordAudit::class)
        ->handle($this->admin, AuditAction::RoleChanged, null, User::factory()->create());

    $entry->action = AuditAction::UserSuspended;

    expect(fn () => $entry->save())->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and(AuditLog::sole()->action)->toBe(AuditAction::RoleChanged);
});

// The database refuses too, even for plain SQL.
// Each attempt is inside its own transaction, so the failed one can be undone and the test carries on.
it('does not let plain SQL change or delete an entry', function () {
    app(RecordAudit::class)
        ->handle($this->admin, AuditAction::RoleChanged, null, User::factory()->create());

    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->update(['action' => 'user_suspended'])))
        ->toThrow(QueryException::class, 'Audit log entries cannot be changed')
        ->and(fn () => DB::transaction(fn () => DB::table('audit_logs')->update(['actor_id' => User::factory()->create()->id])))
        ->toThrow(QueryException::class, 'Audit log entries cannot be changed')
        ->and(fn () => DB::transaction(fn () => DB::table('audit_logs')->delete()))
        ->toThrow(QueryException::class, 'Audit log entries cannot be deleted')
        ->and(AuditLog::count())->toBe(1);
});

// There are no routes for changing or deleting entries.
it('has no route to change or delete entries', function () {
    $routes = collect(app('router')->getRoutes())->filter(fn ($route) => str_contains($route->uri(), 'audit-log'));

    expect($routes->flatMap->methods()->unique()->values()->all())->toBe(['GET', 'HEAD']);
});

// --- Deleted accounts ---

// When an account is deleted, its entries are kept and the page shows "deleted user".
it('keeps entries after an account is deleted, shown as deleted user', function () {
    $moderator = User::factory()->role(Role::Moderator)->create(['name' => 'Mo Moderator']);
    $listing = Listing::factory()->create();
    $report = new Report(['reason' => 'spam']);
    $report->user_id = User::factory()->create()->id;
    $report->reportable()->associate($listing);
    $report->status = ReportStatus::Open;
    $report->save();

    // The moderator dismisses the report, then both they and the donor delete their accounts.
    $this->actingAs($moderator)->patch(route('moderation.dismiss', $report));
    app(DeleteAccount::class)->handle($moderator);
    app(DeleteAccount::class)->handle($listing->donor);

    $entry = AuditLog::sole();
    expect($entry->actor_id)->toBeNull()
        ->and($entry->target_user_id)->toBeNull()
        ->and($entry->action)->toBe(AuditAction::ReportsDismissed)
        ->and($entry->subject_id)->toBe($listing->id);

    $this->actingAs($this->admin)->get(route('admin.audit-log'))
        ->assertSee('Dismissed reports')
        ->assertSee('deleted user')
        ->assertDontSee('Mo Moderator');
});
