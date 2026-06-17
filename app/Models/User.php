<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;
use App\Traits\UserTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Jenssegers\Agent\Agent;

#[Guarded(['id'])]
// #[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'profile_photo_url', 'two_factor_secret', 'two_factor_recovery_codes', 'status_text', 'level_text', 'level_color', 'user_sessions'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    use HasApiTokens, SoftDeletes;
    use UserTrait;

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
            'is_change_password' => 'boolean',
            'active_status' => 'boolean',
        ];
    }

    // Additional Method
    public function getTextIdAttribute()
    {
        return 'USER - ' . $this->id;
    }

    public function getStatusTextAttribute()
    {
        $status = $this->active_status;
        if ($status == 1)
            $text = "Aktif";
        else
            $text = "Tidak Aktif";
        return $text;
    }



    public function getLevelTextAttribute()
    {
        $level = $this->level;
        if ($level == 1)
            $text_level = "Administrator";
        elseif ($level == 2)
            $text_level = "User";
        else
            $text_level = "-";
        return $text_level;
    }

    public function getLevelColorAttribute()
    {
        $level = $this->level;
        if ($level == 1)
            $text_class = "red";
        elseif ($level == 2)
            $text_class = "yellow";
        else
            $text_class = "gray";
        return $text_class;
    }

    // To Get Other User Sessions
    public function getUserSessionsAttribute()
    {
        // Find current token session
        // $currentTokenId = $this->currentAccessToken()?->id;

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $currentToken = $user->currentAccessToken();
        $currentTokenId = $currentToken?->id;

        Carbon::setLocale('id');
        $histories = $this->login_histories;
        $sessions = [];
        foreach ($histories as $history) {
            $agent = new Agent();
            $agent->setUserAgent($history->user_agent);

            $sessions[] = [
                'isDesktop' => $agent->isDesktop(),
                'isPhone' => $agent->isPhone(),
                'isRobot' => $agent->isRobot(),
                'robot' => $agent->robot(),
                'device' => $agent->isDesktop() ? 'desktop' : ($agent->isPhone() ? 'mobile' : 'robot'),
                'platform' => $agent->platform() ?: 'Unknown',
                'browser' => $agent->browser() ?: 'Unknown',
                'ip_address' => $history->ip_address,
                'is_current_device' => $history->token_id === $currentTokenId,
                'desc_current_time' => $history->token_id === $currentTokenId
                    ? 'Perangkat saat ini'
                    : 'Aktif terakhir ' . Carbon::parse($history->updated_at)->diffForHumans(),
                'login_time' => $history->login_time,
                'token_id' => $history->token_id, // untuk hapus sesi lain
            ];
        }
        return $sessions;
    }

    // RELATION
    // GET LOGIN HISTORIES
    public function login_histories(): HasMany
    {
        return $this->hasMany('App\Models\LoginHistory', 'user_id')->latest(); // ->orderBy('login_time', 'desc');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }

    public function user_created_by(): BelongsTo
    {
        return $this->belongsTo('App\Models\User', 'created_by')->withTrashed();
    }
    public function user_updated_by(): BelongsTo
    {
        return $this->belongsTo('App\Models\User', 'updated_by')->withTrashed();
    }
    public function user_deleted_by(): BelongsTo
    {
        return $this->belongsTo('App\Models\User', 'deleted_by')->withTrashed();
    }
}
