<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Language;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Emails and the portal use this language; null means the browser decides. */
    public function preferredLocale(): ?string
    {
        return in_array($this->locale, Language::enabled(), true) ? $this->locale : null;
    }

    /**
     * Languages a site translator may edit in Translations; empty for everyone else.
     *
     * @return list<string>
     */
    public function siteLanguages(): array
    {
        return $this->admin || $this->translates === null ? [] : array_values(array_intersect(explode(',', $this->translates), Language::translations()));
    }

    /** Site translators only edit interface texts: no posts, media or people. */
    public function isSiteTranslator(): bool
    {
        return ! $this->admin && $this->translates !== null;
    }

    /** Translators add and edit the non-English versions of every school's posts; they never edit English. */
    public function isTranslator(): bool
    {
        return ! $this->admin && (bool) $this->translator;
    }

    public function roleName(): string
    {
        return $this->admin ? 'Administrator' : ($this->isSiteTranslator() ? 'Site translator' : ($this->isTranslator() ? 'Translator' : 'Teacher'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
