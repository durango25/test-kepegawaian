<?php

namespace App\Traits;

use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use App\Models\CoreSetting;
use App\Models\Version;
use App\Models\AccessVisit as Vst; // Model to Access Visitor
use App\Classes\VisitorClass;

trait AppTrait
{

    public function appSetup($withSite = true, $withLogo = true, $withLocation = true, $withContact = true, $withSocmed = true, $withOperatingHours = true, $withVisitor = true)
    {

        // Default info
        $site_name                      = config('app.name', 'Lumen');
        $short_name                     = ucwords(request()->getHttpHost());
        $logo_favicon                   = asset('assets/images/favicon-default.png');
        $logo_icon                      = asset('assets/images/logo-default.png');
        $logo_header                    = asset('assets/images/header-default.png');
        $logo_header_colorize           = asset('assets/images/header-default.png');
        // $logo_page                      = asset('assets/images/page-default.png');
        $version                        = '1.0';

        $operatingHours               = null;

        // Other Default Info
        $company                        = "Bim'sCodeZone";
        $sector                         = "Software House";
        $app_desc                       = "Bim'sCodeZone";
        $address                        = 'Jl. H. Guru Sulaiman, Gg. Mushalla 1';
        $city                           = 'Pekanbaru';
        $province                       = 'Riau';
        $postal_code                    = '28292';
        $latitude                       = '0.5176793786275431';
        $longitude                      = '101.44742529730271';
        $embed_maps                     = null;

        $email_name                     = null;
        $email                          = null;
        $phone_number_name              = null;
        $phone_number                   = null;
        $facsimile_name                 = null;
        $facsimile                      = null;
        $whatsapp_name                  = null;
        $whatsapp                       = null;

        $facebook_name                  = null;
        $facebook                       = null;
        $instagram_name                 = null;
        $instagram                      = null;
        $twitter_name                   = null;
        $twitter                        = null;
        $telegram_name                  = null;
        $telegram                       = null;
        $youtube_name                   = null;
        $youtube                        = null;
        $skype_name                     = null;
        $skype                          = null;
        $tiktok_name                    = null;
        $tiktok                         = null;
        $linkedin_name                  = null;
        $linkedin                       = null;

        // Core info 
        $core = CoreSetting::latest('id')->first();
        if ($core) {
            // Sitename
            $site_name                  = $core->site_name ?? null;
            // Shortname
            $short_name                 = $core->short_name ?? null;
            // Logo Favicon
            if ($core->logo_favicon)
                $logo_favicon           = asset('storage/' . $core->logo_favicon);
            // Logo Icon
            if ($core->logo_icon)
                $logo_icon              = asset('storage/' . $core->logo_icon);
            // Logo Header
            if ($core->logo_header) {
                $logo_header            = asset('storage/' . $core->logo_header);

                // Path old logo icon
                $exp_dir = explode('.', $core->logo_header);
                $logo_header_colorize       = asset('storage/' . $exp_dir[0] . '-colorize.' . $exp_dir[1]);
            }
            // Logo Page
            // if ($core->logo_page)
            //     $logo_page              = asset('storage/' . $core->logo_page);

            // Other Descriptiin
            $company                    = $core->company_name ?? null;
            $sector                     = $core->company_sector ?? null;
            $app_desc                   = $core->app_description ?? null;

            $operatingHours           = $core->operating_hours ?? null;

            $address                    = $core->address ?? null;
            $city                       = $core->city ?? null;
            $province                   = $core->province ?? null;
            $postal_code                = $core->postal_code ?? null;
            $latitude                   = $core->latitude ?? null;
            $longitude                  = $core->longitude ?? null;
            $embed_maps                 = $core->embed_maps ?? null;

            $email_name                 = $core->email_name ?? null;
            $email                      = $core->email ?? null;
            $phone_number_name          = $core->phone_number_name ?? null;
            $phone_number               = $core->phone_number ?? null;
            $facsimile_name             = $core->facsimile_name ?? null;
            $facsimile                  = $core->facsimile ?? null;
            $whatsapp_name              = $core->whatsapp_name ?? null;
            $whatsapp                   = $core->whatsapp ?? null;

            $facebook_name              = $core->facebook_name ?? null;
            $facebook                   = $core->facebook ?? null;
            $instagram_name             = $core->instagram_name ?? null;
            $instagram                  = $core->instagram ?? null;
            $twitter_name               = $core->twitter_name ?? null;
            $twitter                    = $core->twitter ?? null;
            $telegram_name              = $core->telegram_name ?? null;
            $telegram                   = $core->telegram ?? null;
            $youtube_name               = $core->youtube_name ?? null;
            $youtube                    = $core->youtube ?? null;
            $skype_name                 = $core->skype_name ?? null;
            $skype                      = $core->skype ?? null;
            $tiktok_name                = $core->tiktok_name ?? null;
            $tiktok                     = $core->tiktok ?? null;
            $linkedin_name              = $core->linkedin_name ?? null;
            $linkedin                   = $core->linkedin ?? null;
        }

        // Version info
        $rowVersion = Version::latest('id')->first(['version']);
        if ($rowVersion) {
            $version = $rowVersion->version;
        }

        // Visitor
        $model = Vst::find(1);
        if ($model) {
            $visit = new VisitorClass($model);
            $visitor = $visit->getVisitor();
        }

        $dataSite = [];
        if ($withSite === true or $withSite == 1) {
            $dataSite = [
                'site_name' => $site_name,
                'short_name' => $short_name,
                'description' => $app_desc,
                'organization' => $company,
                'sector' => $sector,
                'keywords' => 'kode lokal, kode lokal teknologi, bimscodezone, bcz pekanbaru, hanggara bima pramesti',
                'version' => $version
            ];
        }

        $dataLogo = [];
        if ($withLogo === true or $withLogo == 1) {
            $dataLogo = [
                'logo' => [
                    'favicon' => $logo_favicon,
                    'icon' => $logo_icon,
                    'header' => $logo_header,
                    // 'page' => $logo_page,
                ]
            ];
        }

        $dataLocation = [];
        if ($withLocation === true or $withLocation == 1) {
            $dataLocation = [
                'location' => [
                    'address' => $address,
                    'city' => $city,
                    'province' => $province,
                    'postal_code' => $postal_code,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'embed_maps' => $embed_maps,
                ]
            ];
        }

        $dataContact = [];
        if ($withContact === true or $withContact == 1) {
            $dataContact = [
                'contact' => [
                    'email' => [
                        'label' => $email_name,
                        'value' => $email,
                    ],
                    'phone_number' => [
                        'label' => $phone_number_name,
                        'value' => $phone_number,
                    ],
                    'facsimile' => [
                        'label' => $facsimile_name,
                        'value' => $facsimile,
                    ],
                    'whatsapp' => [
                        'label' => $whatsapp_name,
                        'value' => $whatsapp,
                    ],
                ]
            ];
        }

        $dataSocmed = [];
        if ($withSocmed === true or $withSocmed == 1) {
            $dataSocmed = [
                'socmed' => [
                    'facebook' => [
                        'label' => $facebook_name,
                        'value' => $facebook,
                    ],
                    'instagram' => [
                        'label' => $instagram_name,
                        'value' => $instagram,
                    ],
                    'twitter' => [
                        'label' => $twitter_name,
                        'value' => $twitter,
                    ],
                    'telegram' => [
                        'label' => $telegram_name,
                        'value' => $telegram,
                    ],
                    'youtube' => [
                        'label' => $youtube_name,
                        'value' => $youtube,
                    ],
                    'skype' => [
                        'label' => $skype_name,
                        'value' => $skype,
                    ],
                    'tiktok' => [
                        'label' => $tiktok_name,
                        'value' => $tiktok,
                    ],
                    'linkedin' => [
                        'label' => $linkedin_name,
                        'value' => $linkedin,
                    ],
                ]
            ];
        }

        $dataOperating = [];
        if ($withOperatingHours === true or $withOperatingHours == 1) {
            $dataOperating = [
                'operating_hours' => $operatingHours
            ];
        }

        $dataVisitor = [];
        if ($withVisitor === true or $withVisitor == 1) {
            $dataVisitor = [
                'visitor' => $visitor ?? null
            ];
        }

        $dataIP = [];
        $xForwardedFor = explode(',', request()->header('X-Forwarded-For'))[0];
        $currentIP = $xForwardedFor ? $xForwardedFor : request()->getClientIp();
        $dataIP = [
            // 'ip' => [
            //     'X-Forwarded-For' => $currentIP,
            //     'getClientIp' => request()->getClientIp(),
            //     'ip' => request()->ip(),
            //     'HTTP_X_REAL_IP' => request()->server('HTTP_X_REAL_IP'),
            //     'REMOTE_ADDR' => request()->server('REMOTE_ADDR'),
            //     'X-Forwarded-For-From-FE' => request()->header('X-Forwarded-For'),
            // ]
            'ip' => $currentIP
        ];

        $data = array_merge($dataSite, $dataLogo, $dataLocation, $dataContact, $dataSocmed, $dataOperating, $dataVisitor, $dataIP);
        return $data;
    }
}
