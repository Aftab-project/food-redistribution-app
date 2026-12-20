<?php

use App\Models\User;
use App\Modules\Accounts\Models\AllergyProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

// Issue #5: the optional allergy profile, consent, withdrawal, export and deletion.

// The page opens, shows all 14 allergen groups and the consent wording.
it('shows the allergy profile page with the 14 allergen groups', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('allergy-profile.show'))
        ->assertOk()
        ->assertSee('Cereals containing gluten')
        ->assertSee('Sulphur dioxide and sulphites')
        ->assertSee('health data under UK GDPR');
});

// Someone who isn't logged in is sent to the login page.
it('needs the user to be logged in', function () {
    $this->get(route('allergy-profile.show'))->assertRedirect('/login');
});

// They tick milk and peanuts, and the consent box. Both allergens and the consent time are saved.
it('saves the allergens and the consent time when consent is given', function () {
    $this->freezeSecond();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('allergy-profile.update'), ['allergens' => ['milk', 'peanuts'], 'consent' => '1'])
        ->assertRedirect(route('allergy-profile.show'));

    $profile = $user->fresh()->allergyProfile;
    expect($profile->allergens)->toBe(['milk', 'peanuts'])
        ->and($profile->consented_at->equalTo(now()))->toBeTrue();
});

// They tick allergens but not the consent box. Nothing is saved at all.
it('does not save without consent', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('allergy-profile.update'), ['allergens' => ['milk']])
        ->assertSessionHasErrors('consent');

    expect(AllergyProfile::count())->toBe(0);
});

// An allergen that isn't one of the 14 UK groups is rejected.
it('rejects an allergen that is not one of the 14 groups', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('allergy-profile.update'), ['allergens' => ['chocolate'], 'consent' => '1'])
        ->assertSessionHasErrors('allergens.0');

    expect(AllergyProfile::count())->toBe(0);
});

// Saving again replaces the old choices instead of adding a second profile.
it('replaces the saved allergens when saved again', function () {
    $user = User::factory()->create();
    $user->allergyProfile()->create(['allergens' => ['milk'], 'consented_at' => now()]);

    $this->actingAs($user)
        ->put(route('allergy-profile.update'), ['allergens' => ['eggs'], 'consent' => '1']);

    expect(AllergyProfile::count())->toBe(1)
        ->and($user->fresh()->allergyProfile->allergens)->toBe(['eggs']);
});

// Withdrawing consent deletes their allergy profile straight away.
it('deletes the allergy data when consent is withdrawn', function () {
    $user = User::factory()->create();
    $user->allergyProfile()->create(['allergens' => ['milk'], 'consented_at' => now()]);

    $this->actingAs($user)
        ->delete(route('allergy-profile.destroy'))
        ->assertRedirect(route('allergy-profile.show'));

    expect(AllergyProfile::where('user_id', $user->id)->exists())->toBeFalse();
});

// The "Download my data" file includes their allergens and the consent date.
it('includes the allergy profile and consent date in the export', function () {
    $this->freezeSecond();
    $user = User::factory()->create();
    $user->allergyProfile()->create(['allergens' => ['sesame', 'soya'], 'consented_at' => now()]);

    $this->actingAs($user)
        ->get(route('account.export.download'))
        ->assertJsonPath('allergy_profile.allergens', ['sesame', 'soya'])
        ->assertJsonPath('allergy_profile.consented_at', now()->toIso8601String());
});

// Someone with no allergy profile gets an empty allergy section in the export.
it('shows an empty allergy section in the export when there is no profile', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('account.export.download'))
        ->assertJsonPath('allergy_profile', null);
});

// Deleting the account also deletes the allergy profile.
it('removes the allergy profile when the account is deleted', function () {
    $user = User::factory()->create();
    $user->allergyProfile()->create(['allergens' => ['fish'], 'consented_at' => now()]);

    $this->actingAs($user)->delete('/profile', ['password' => 'password']);

    expect(DB::table('allergy_profiles')->where('user_id', $user->id)->exists())->toBeFalse();
});

// Two users: each one only ever sees their own allergens on the page,
// and the permission rules say no to looking at someone else's.
it('only lets users see their own allergy profile', function () {
    $me = User::factory()->create();
    $me->allergyProfile()->create(['allergens' => ['milk'], 'consented_at' => now()]);

    $other = User::factory()->create();
    $other->allergyProfile()->create(['allergens' => ['lupin'], 'consented_at' => now()]);

    // My page is given my profile (milk), not the other person's (lupin).
    $this->actingAs($me)
        ->get(route('allergy-profile.show'))
        ->assertViewHas('profile', fn ($profile) => $profile->user_id === $me->id && $profile->allergens === ['milk']);

    expect($me->can('manageAllergyProfile', $other))->toBeFalse()
        ->and($me->can('manageAllergyProfile', $me))->toBeTrue();
});

// Saving an allergy profile never contacts any outside service (like Chatbase).
// Http::fake() catches any outgoing web request, and I check there were none.
it('does not send allergy data outside the app', function () {
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->put(route('allergy-profile.update'), ['allergens' => ['milk'], 'consent' => '1']);

    Http::assertNothingSent();
});
