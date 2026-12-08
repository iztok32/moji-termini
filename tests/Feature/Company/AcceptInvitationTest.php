<?php

namespace Tests\Feature\Company;

use App\Authorization\RoleTemplates;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use App\Notifications\CompanyInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class AcceptInvitationTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->company = $this->createCompany(name: 'Salon');
    }

    /**
     * Pošlje vabilo in vrne žeton iz e-pošte.
     */
    private function invite(string $email = 'nova@example.com'): string
    {
        $this->actingAs($this->ownerOf($this->company))->post(route('company.invitations.store'), [
            'email' => $email,
            'role_id' => $this->company->roles()->where('name', RoleTemplates::STAFF)->value('id'),
        ])->assertSessionHasNoErrors();

        $token = null;
        Notification::assertSentTo(new AnonymousNotifiable, CompanyInvitation::class, function (CompanyInvitation $n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->app['auth']->forgetGuards();

        return (string) $token;
    }

    public function test_guest_sees_invitation_and_returns_to_it_after_login(): void
    {
        $token = $this->invite();

        $this->get(route('invitations.show', $token))
            ->assertInertia(fn ($page) => $page
                ->component('auth/invitation')
                ->where('invitation.company', 'Salon')
                ->where('invitation.role', RoleTemplates::STAFF)
                ->where('invitation.has_account', false)
                ->where('problem', null))
            ->assertSessionHas('url.intended', route('invitations.show', $token));
    }

    public function test_invited_user_accepts_and_the_company_becomes_active(): void
    {
        $token = $this->invite();
        $user = User::factory()->create(['email' => 'nova@example.com']);
        $this->createCompany(owner: $user);

        $this->actingAs($user)->post(route('invitations.accept', $token))->assertRedirect(route('dashboard'));

        $this->assertTrue(Membership::query()->where('company_id', $this->company->id)->where('user_id', $user->id)->exists());
        $this->assertSame($this->company->id, $user->refresh()->current_company_id);
        $this->assertNotNull(Invitation::withoutGlobalScopes()->firstOrFail()->accepted_at);

        // Drugič ne gre
        $this->actingAs($user)->post(route('invitations.accept', $token))->assertSessionHasErrors('invitation');
    }

    public function test_other_email_cannot_accept(): void
    {
        $token = $this->invite();
        $other = User::factory()->create(['email' => 'drug@example.com']);

        $this->actingAs($other)->get(route('invitations.show', $token))
            ->assertInertia(fn ($page) => $page->where('problem', 'Vabilo je namenjeno naslovu nova@example.com. Prijavite se s tem naslovom.'));
        $this->actingAs($other)->post(route('invitations.accept', $token))->assertSessionHasErrors('invitation');
    }

    public function test_unverified_user_must_verify_first(): void
    {
        $token = $this->invite();
        $user = User::factory()->unverified()->create(['email' => 'nova@example.com']);

        $this->actingAs($user)->post(route('invitations.accept', $token))->assertRedirect(route('verification.notice'));
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $token = $this->invite();
        Invitation::withoutGlobalScopes()->update(['expires_at' => now()->subMinute()]);
        $user = User::factory()->create(['email' => 'nova@example.com']);

        $this->actingAs($user)->post(route('invitations.accept', $token))->assertSessionHasErrors('invitation');
    }

    public function test_resend_invalidates_the_old_link_and_cancel_removes_it(): void
    {
        $old = $this->invite();
        $invitation = Invitation::withoutGlobalScopes()->firstOrFail();
        $owner = $this->ownerOf($this->company);

        $this->actingAs($owner)->post(route('company.invitations.resend', $invitation))->assertSessionHasNoErrors();
        $this->assertNull(Invitation::findByToken($old));

        $this->actingAs($owner)->delete(route('company.invitations.destroy', $invitation))->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();
        $this->get(route('invitations.show', $old))->assertInertia(fn ($page) => $page->where('invitation', null));
    }

    public function test_invitation_mail_links_to_the_invitation(): void
    {
        $token = $this->invite();
        $invitation = Invitation::withoutGlobalScopes()->firstOrFail();

        $mail = (new CompanyInvitation($invitation, $token))->toMail(new AnonymousNotifiable);

        $this->assertSame(route('invitations.show', $token), $mail->actionUrl);
        $this->assertSame('Vabilo v podjetje Salon', $mail->subject);
    }
}
