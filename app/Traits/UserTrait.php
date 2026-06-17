<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Jenssegers\Agent\Agent;

trait UserTrait
{

    // IF USE STATIC LEVEL 
    // public $list_color = [
    //     'danger',
    //     'warning',
    //     'success',
    //     'info',
    //     'primary',
    //     'secondary',
    //     'azure',
    //     'blue',
    //     'pink',
    //     'indigo',
    //     'dark',
    //     'gray',
    //     'orange',
    //     'teal',
    //     'purple',
    //     'lighter',
    // ];
    public $list_level = [
        [
            'value' => 1,
            'level_text' => 'Administrator',
            'level_color' => 'red',
        ],
        [
            'value' => 2,
            'level_text' => 'Operator',
            'level_color' => 'yellow',
        ],
    ];
    function get_level(int $level)
    {
        $keyOption = array_search($level, array_column($this->list_level, 'value'));
        if ($keyOption !== false)
            return $this->list_level[$keyOption]['level_text'];
        else
            return false;
    }
    // IF USE STATIC LEVEL 

    // User Model
    protected function getProfilePhotoUrlAttribute()
    {
        if ($this->profile_photo_path) {
            /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
            $disk = Storage::disk($this->profilePhotoDisk());
            $url = $disk->url($this->profile_photo_path);
            return $url;
        }
        return null;
    }

    protected function defaultProfilePhotoUrl()
    {
        $name = trim(collect(explode(' ', $this->name))->map(function ($segment) {
            return mb_substr($segment, 0, 1);
        })->join(' '));
        return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&color=7F9CF5&background=EBF4FF';
    }
    protected function profilePhotoDisk()
    {
        return env('VAPOR_ARTIFACT_NAME') ? 's3' : 'public';
    }

    public function updateProfilePhoto(UploadedFile $photo, $storagePath = 'profile-photos')
    {
        tap($this->profile_photo_path, function ($previous) use ($photo, $storagePath) {
            $this->forceFill([
                'profile_photo_path' => $photo->storePublicly(
                    $storagePath,
                    ['disk' => $this->profilePhotoDisk()]
                ),
            ])->save();

            if ($previous) {
                Storage::disk($this->profilePhotoDisk())->delete($previous);
            }
        });
    }

    public function detectDevice(Agent $agent, Request $request)
    {
        return $agent->device() ?: 'Unknown';
    }

    public function detectPlatform(Agent $agent, Request $request)
    {
        return $agent->platform() ?: 'Unknown';
    }

    public function detectBrowser(Agent $agent, Request $request)
    {
        return $agent->browser() ?: 'Unknown';
    }
}
