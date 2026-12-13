<?php

namespace App\Services;

use App\Actions\Companies\AddMember;
use App\Authorization\CompanyContext;
use App\Authorization\CompanyContextResolver;
use App\Enums\RoleType;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use App\Notifications\CompanyInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pravila upravljanja zaposlenih (docs/zasnova/vloge-in-pravice.md, pogl. 6).
 * Kontrolerji preverijo members.*, tukaj so pravila glede na to, kdo ureja koga.
 */
final class MemberManager
{
    public function __construct(
        private AddMember $addMember,
        private CompanyContextResolver $contexts,
    ) {}

    /**
     * Vloge, ki jih akter sme dodeliti: lastnikovo samo lastnik/superadmin,
     * ostale le, če vse njihove pravice ima tudi akter.
     *
     * @return list<Role>
     */
    public function assignableRoles(CompanyContext $actor): array
    {
        return array_values($this->company($actor)->roles()->get()
            ->filter(fn (Role $role) => $this->canAssign($actor, $role))
            ->all());
    }

    public function canAssign(CompanyContext $actor, Role $role): bool
    {
        if ($role->isOwner()) {
            return RoleManager::actsAsOwner($actor);
        }

        return RoleManager::actsAsOwner($actor)
            || array_diff(RoleManager::effectivePermissions($role, $this->company($actor)), $actor->permissions()) === [];
    }

    /**
     * Akter ne ureja sebe (razen superadmin), lastnika ureja samo lastnik,
     * drugega zaposlenega le, če ima vse pravice njegove vloge.
     */
    public function canManage(CompanyContext $actor, Membership $member): bool
    {
        if ($member->user_id === $actor->user->id && ! $actor->user->is_superadmin) {
            return false;
        }

        return $this->canAssign($actor, $member->role);
    }

    public function changeRole(CompanyContext $actor, Membership $member, Role $role): void
    {
        $this->ensureCanManage($actor, $member);
        $this->ensureCanAssign($actor, $role);

        if ($member->role->isOwner() && ! $role->isOwner()) {
            $this->ensureAnotherActiveOwner($member);
        }

        if ($member->role_id === $role->id) {
            return;
        }

        $this->updateMembership($member, ['role_id' => $role->id]);

        Audit::record('member.role_changed', $this->company($actor),
            __(':member: vloga :role → :role2.', ['member' => $this->label($member), 'role' => $member->role->name, 'role2' => $role->name]), $member->user, [
                'role' => [$member->role->name, $role->name],
            ]);
    }

    public function setActive(CompanyContext $actor, Membership $member, bool $active): void
    {
        $this->ensureCanManage($actor, $member);

        if (! $active && $member->role->isOwner()) {
            $this->ensureAnotherActiveOwner($member);
        }

        if ($member->is_active === $active) {
            return;
        }

        $this->updateMembership($member, ['is_active' => $active]);

        Audit::record($active ? 'member.activated' : 'member.deactivated', $this->company($actor),
            $active
                ? __(':member: dostop omogočen.', ['member' => $this->label($member)])
                : __(':member: dostop onemogočen.', ['member' => $this->label($member)]), $member->user);
    }

    public function remove(CompanyContext $actor, Membership $member): void
    {
        $this->ensureCanManage($actor, $member);

        if ($member->role->isOwner()) {
            $this->ensureAnotherActiveOwner($member);
        }

        DB::transaction(function () use ($member) {
            Membership::query()
                ->where('company_id', $member->company_id)
                ->where('user_id', $member->user_id)
                ->delete();

            // Odstranjeni uporabnik bo ob naslednji zahtevi preklopljen v drugo podjetje
            User::query()
                ->whereKey($member->user_id)
                ->where('current_company_id', $member->company_id)
                ->update(['current_company_id' => null]);
        });

        $this->contexts->forget($member->user_id);

        Audit::record('member.removed', $this->company($actor),
            __(':member odstranjen iz podjetja (vloga :role).', ['member' => $this->label($member), 'role' => $member->role->name]), $member->user);
    }

    private function label(Membership $member): string
    {
        return "{$member->user->name} ({$member->user->email})";
    }

    /**
     * Povabi e-naslov z vlogo. Obstoječe čakajoče vabilo se obnovi (nov žeton in rok).
     */
    public function invite(CompanyContext $actor, string $email, Role $role): Invitation
    {
        $this->ensureCanAssign($actor, $role);

        return $this->inviteToCompany($this->company($actor), $email, $role, $actor->user);
    }

    /**
     * Vabilo brez preverjanja akterja (platforma: lastnik novega podjetja).
     */
    public function inviteToCompany(Company $company, string $email, Role $role, User $inviter): Invitation
    {
        $email = Str::lower(trim($email));

        if ($role->company_id !== $company->id) {
            throw ValidationException::withMessages(['role_id' => __('Vloga ne pripada podjetju.')]);
        }

        $alreadyMember = $company->members()->whereRaw('lower(users.email) = ?', [$email])->exists();

        if ($alreadyMember) {
            throw ValidationException::withMessages(['email' => __('Uporabnik s tem e-naslovom je že med zaposlenimi.')]);
        }

        $invitation = Invitation::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('email', $email)
            ->pending()
            ->first() ?? new Invitation(['company_id' => $company->id, 'email' => $email]);

        $renewed = $invitation->exists;

        if (! $renewed && ! $company->canAddMember()) {
            throw ValidationException::withMessages(['email' => __('Paket :plan dovoli največ :count zaposlenih (skupaj z odprtimi vabili).', ['plan' => $company->plan->name, 'count' => $company->plan->max_members])]);
        }

        $invitation = $this->send($invitation, $role, $inviter);

        Audit::record($renewed ? 'invitation.resent' : 'invitation.sent', $company,
            $renewed
                ? __('Vabilo za :email z vlogo :role poslano znova.', ['email' => $email, 'role' => $role->name])
                : __('Vabilo za :email z vlogo :role poslano.', ['email' => $email, 'role' => $role->name]), $invitation, actor: $inviter);

        return $invitation;
    }

    public function resend(CompanyContext $actor, Invitation $invitation): Invitation
    {
        $role = $invitation->role;
        $this->ensureCanAssign($actor, $role);

        $invitation = $this->send($invitation, $role, $actor->user);

        Audit::record('invitation.resent', $this->company($actor),
            __('Vabilo za :email z vlogo :role poslano znova.', ['email' => $invitation->email, 'role' => $role->name]), $invitation);

        return $invitation;
    }

    public function cancel(CompanyContext $actor, Invitation $invitation): void
    {
        $this->ensureCanAssign($actor, $invitation->role);

        $invitation->delete();

        Audit::record('invitation.cancelled', $this->company($actor),
            __('Preklicano vabilo za :email.', ['email' => $invitation->email]), $invitation);
    }

    /**
     * Prijavljen uporabnik sprejme vabilo: postane član in podjetje postane njegovo aktivno.
     */
    public function accept(Invitation $invitation, User $user): Company
    {
        $problem = self::acceptProblem($invitation, $user);

        if ($problem !== null) {
            throw ValidationException::withMessages(['invitation' => $problem]);
        }

        /** @var Company $company */
        $company = Company::findOrFail($invitation->company_id);

        DB::transaction(function () use ($invitation, $user, $company) {
            $this->addMember->handle($company, $user, $invitation->role);
            $invitation->forceFill(['accepted_at' => now()])->save();
            $user->forceFill(['current_company_id' => $company->id])->save();

            Audit::record('member.joined', $company,
                __(':user (:email) se je pridružil z vlogo :role.', ['user' => $user->name, 'email' => $user->email, 'role' => $invitation->role->name]), $user, actor: $user);
        });

        $this->contexts->forget($user);

        return $company;
    }

    /**
     * Zakaj vabila ni mogoče sprejeti (null = lahko ga sprejme).
     */
    public static function acceptProblem(Invitation $invitation, ?User $user): ?string
    {
        return match (true) {
            $invitation->accepted_at !== null => Lang::string('Vabilo je že bilo sprejeto.'),
            $invitation->isExpired() => Lang::string('Vabilo je poteklo. Prosite za novo vabilo.'),
            $user === null => null,
            Str::lower($user->email) !== $invitation->email => Lang::string('Vabilo je namenjeno naslovu :email. Prijavite se s tem naslovom.', ['email' => $invitation->email]),
            ! $user->hasVerifiedEmail() => Lang::string('Najprej potrdite svoj e-naslov.'),
            default => null,
        };
    }

    private function send(Invitation $invitation, Role $role, User $inviter): Invitation
    {
        $token = Str::random(48);

        $invitation->fill([
            'role_id' => $role->id,
            'token_hash' => Invitation::hashToken($token),
            'invited_by' => $inviter->id,
            'expires_at' => now()->addDays(Invitation::VALID_DAYS),
        ])->save();

        Notification::route('mail', $invitation->email)
            ->notify(new CompanyInvitation($invitation, $token));

        return $invitation;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function updateMembership(Membership $member, array $attributes): void
    {
        Membership::query()
            ->where('company_id', $member->company_id)
            ->where('user_id', $member->user_id)
            ->update([...$attributes, 'updated_at' => now()]);

        $this->contexts->forget($member->user_id);
    }

    private function ensureCanManage(CompanyContext $actor, Membership $member): void
    {
        if (! $this->canManage($actor, $member)) {
            throw ValidationException::withMessages(['member' => $member->user_id === $actor->user->id
                ? __('Sebe ne morete urejati.')
                : __('Tega zaposlenega ne morete urejati, ker ima pravice, ki jih vi nimate.')]);
        }
    }

    private function ensureCanAssign(CompanyContext $actor, Role $role): void
    {
        if ($role->company_id !== $this->company($actor)->id) {
            throw ValidationException::withMessages(['role_id' => __('Vloga ne pripada podjetju.')]);
        }

        if (! $this->canAssign($actor, $role)) {
            throw ValidationException::withMessages(['role_id' => $role->isOwner()
                ? __('Vlogo lastnika lahko dodeli samo lastnik.')
                : __('Te vloge ne morete dodeliti, ker ima pravice, ki jih vi nimate.')]);
        }
    }

    private function ensureAnotherActiveOwner(Membership $member): void
    {
        $others = Membership::query()
            ->where('company_id', $member->company_id)
            ->where('user_id', '!=', $member->user_id)
            ->where('is_active', true)
            ->whereIn('role_id', Role::withoutGlobalScopes()
                ->select('id')
                ->where('company_id', $member->company_id)
                ->where('type', RoleType::Owner->value))
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages(['member' => __('Podjetje mora imeti vsaj enega aktivnega lastnika.')]);
        }
    }

    private function company(CompanyContext $actor): Company
    {
        return $actor->company ?? throw new \LogicException(__('Ni aktivnega podjetja.'));
    }
}
