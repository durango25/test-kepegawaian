<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Auth\MustVerifyEmail;

use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

use Jenssegers\Agent\Agent;
use App\Models\User;
use App\Models\LoginHistory;
use App\Traits\UserTrait;

class AuthController extends Controller
{

    use UserTrait;

    public function __construct() {}

    // ACT LOGIN
    public function login(Request $request)
    {
        DB::beginTransaction();
        try {
            $validator = Validator::make(request()->all(), [
                'login' => ['required', 'string', 'max:255'],
                'password' => ['required'],
            ], [
                'required' => ':attribute mohon diisi !',
                'string' => 'Tipe :attribute harus berupa string !',
                'max' => ':attribute max :max karakter !',
                'email' => 'Format :attribute tidak valid !',
            ], [
                'login' => 'Email / Username',
                'password' => 'Password',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat beberapa isian form yang tidak valid !',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $remember = $request->input('remember');
            $loginType = filter_var($request->input('login'), FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
            $credentials = [
                $loginType => $request->input('login'),
                'password' => $request->input('password'),
            ];
            if (!Auth::attempt($credentials, $remember)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email/Username dan Password salah !',
                ], 403);
            }

            /** @var \App\Models\User $user */
            $user = Auth::user();

            // Check 2FA enabled
            if ($user->two_factor_confirmed_at) {
                if (!($request->filled('code') or $request->filled('recovery_code'))) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Kode verifikasi 2FA dibutuhkan !',
                        'requires_2fa' => true,
                    ], 202);
                }

                $validator = Validator::make(request()->all(), [
                    'code' => ['nullable', 'required_without:recovery_code', 'size:6'],
                    'recovery_code' => ['nullable', 'required_without:code', 'size:21'],
                ], [
                    'required' => ':attribute mohon diisi !',
                    'size' => ':attribute harus :size digit !',
                ], [
                    'code' => 'Auth Code',
                    'recovery_code' => 'Recovery Code',
                ]);
                if ($validator->fails()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Terdapat beberapa isian form yang tidak valid !',
                        'errors' => $validator->errors(),
                    ], 422);
                }

                $this->verifyTwoFactor(
                    $user,
                    $request->code,
                    $request->recovery_code
                );
            }

            // Check User Status
            if ($user->active_status != 1) {
                $message = 'Maaf, akun Anda telah di-suspend. Silahkan hubungi Administrator !';
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            // Create log login sessions
            $agent = new Agent();
            $xForwardedFor = explode(',', $request->header('X-Forwarded-For'))[0];
            $currentIP = $xForwardedFor ? $xForwardedFor : ($request->getClientIp() ?? $request->ip());
            $currentUserAgent = $request->userAgent() ?? $request->header('User-Agent');
            $tokenName = $currentUserAgent;
            $respondWithToken = $this->respondWithToken($user, $tokenName, $remember);
            LoginHistory::create([
                'user_id' => $user->id,
                'ip_address' => $currentIP,
                'user_agent' => $currentUserAgent,
                'device' => $this->detectDevice($agent, $request),
                'platform' => $this->detectPlatform($agent, $request),
                'browser' => $this->detectBrowser($agent, $request),
                'login_time' => now(),
                'token_id' => $respondWithToken['token_id'],
            ]);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil login !',
                'requires_2fa' => false,
                'data' => array_merge(
                    [
                        'user' => [
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'email_verified_at' => $user->email_verified_at,
                            'username' => $user->username,
                            'phone_number' => $user->phone_number,
                            'phone_number_verified_at' => $user->phone_number_verified_at,
                            'profile_photo_path' => $user->profile_photo_path,
                            'profile_photo_url' => $user->profile_photo_url,
                            'is_change_password' => $user->is_change_password,
                            'active_status' => $user->active_status,
                            'status_text' => $user->status_text,
                            'two_factor_confirmed_at' => $user->two_factor_confirmed_at,
                            'level' => $user->level,
                            'level_text' => $user->level_text,
                            'level_color' => $user->level_color,
                        ],
                        'ip' => $currentIP,
                        'userAgent' => $currentUserAgent,
                    ],
                    array_diff_key($respondWithToken, array_flip(['token_id']))
                ),
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (ValidationException $ex) {
            DB::rollback();
            return response()->json(['message' => 'Terdapat beberapa isian form yang tidak valid !', 'errors' => $ex->errors()], 422);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal melakukan autentikasi, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // VERIFY TWO FACTOR FUNCTION
    protected function verifyTwoFactor(User $user, ?string $code, ?string $recoveryCode)
    {
        if ($code) {
            $google2fa = new Google2FA(); // app('pragmarx.google2fa') // app(Google2FA::class);
            $valid = $google2fa->verifyKey(
                decrypt($user->two_factor_secret),
                $code
            );
            if (!$valid) {
                throw ValidationException::withMessages(['code' => 'Kode 2FA tidak valid !']);
            }
            return;
        } elseif ($recoveryCode) {
            $rcCodes = json_decode(
                decrypt($user->two_factor_recovery_codes),
                true
            );
            $index = array_search($recoveryCode, $rcCodes);
            if ($index === false) {
                throw ValidationException::withMessages(['recovery_code' => 'Recovery Code tidak valid !']);
            }

            // Remove used recovery code
            unset($rcCodes[$index]);
            $user->two_factor_recovery_codes = encrypt(json_encode(array_values($rcCodes)));
            $user->save();
        }
    }

    // ACT LOGOUT
    public function logout(Request $request)
    {
        try {
            // Find current token session
            $accessToken = $request->user()->currentAccessToken();
            // Delete login history based on token_id
            LoginHistory::where('token_id', $accessToken->id)->delete();
            // Delete the current login session token
            $accessToken->delete();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil logout !'
            ]);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal melakukan autentikasi, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT REFRESH TOKEN
    public function refresh_token(Request $request)
    {
        DB::beginTransaction();
        try {
            // Find current token session
            $accessToken = $request->user()->currentAccessToken();

            // Update login history based on token_id
            $agent = new Agent();
            $xForwardedFor = explode(',', $request->header('X-Forwarded-For'))[0];
            $currentIP = $xForwardedFor ? $xForwardedFor : ($request->getClientIp() ?? $request->ip());
            $currentUserAgent = $request->userAgent() ?? $request->header('User-Agent');
            $tokenName = $currentUserAgent;
            $respondWithToken = $this->respondWithToken(Auth::user(), $tokenName);
            LoginHistory::where('token_id', $accessToken->id)->update([
                'ip_address' => $currentIP,
                'user_agent' => $currentUserAgent,
                'device' => $this->detectDevice($agent, $request),
                'platform' => $this->detectPlatform($agent, $request),
                'browser' => $this->detectBrowser($agent, $request),
                'token_id' => $respondWithToken['token_id'],
            ]);

            // Delete the current login session token
            $accessToken->delete();

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil refresh token !',
                'data' => array_diff_key($respondWithToken, array_flip(['token_id']))
            ], 200);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal refresh token, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT GET PROFILE
    public function profile(Request $request)
    {
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil get profil !',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'username' => $user->username,
                    'phone_number' => $user->phone_number,
                    'phone_number_verified_at' => $user->phone_number_verified_at,
                    'profile_photo_path' => $user->profile_photo_path,
                    'profile_photo_url' => $user->profile_photo_url,
                    'is_change_password' => $user->is_change_password,
                    'active_status' => $user->active_status,
                    'status_text' => $user->status_text,
                    'two_factor_confirmed_at' => $user->two_factor_confirmed_at,

                    'level' => $user->level,
                    'level_text' => $user->level_text,
                    'level_color' => $user->level_color,
                    'sessions' => $user->user_sessions,
                ]
            ], 200);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get profil, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT CHANGE PROFILE
    public function change_profile(Request $request)
    {
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            $validator = Validator::make(request()->all(), [
                'name' => ['required', 'regex:/^[a-zA-Z.\s]+$/', 'max:255'],
                'phone_number' => ['required', 'numeric', 'regex:/^62[0-9]{9,14}$/'], // 'digits_between:10,15',
                'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
                'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:1024'],
            ], [
                'required' => ':attribute mohon diisi !',
                'string' => 'Tipe :attribute harus berupa string !',
                'numeric' => ':attribute hanya boleh mengandung angka !',
                'max' => ':attribute maksimal :max karakter !',
                'email' => 'Format :attribute tidak valid !',
                'unique' => ':attribute sudah terdaftar, silahkan ganti dan ulangi !',
                'file' => ':attribute harus diisi melalui input tipe file !',
                'mimes' => 'Ekstensi :attribute yang diperbolehkan hanya : :values !',
                'mimetypes' => 'Mimetype :attribute tidak valid !',
                'alpha_num' => ':attribute hanya boleh mengandung huruf dan angka !',
                'regex' => 'Format :attribute tidak valid !',
                'photo.max' => 'Max ukuran :attribute adalah :max kb !',
                'phone_number.regex' => ':attribute harus diawali dengan 62 + xxxxx, (9-14 Digit) !',
            ], [
                'name' => 'Nama',
                'phone_number' => 'No. HP',
                'email' => 'Email',
                'photo' => 'Foto',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat beberapa isian form yang tidak valid !',
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Change Profile
            $data = [
                'name' => $request->name,
                'email' => $request->email,
                'phone_number' => $request->phone_number,
                'updated_by' => $user->id,
            ];

            if ($user instanceof MustVerifyEmail) {
                if ($request->email !== $user->email) {
                    $data['email_verified_at'] = null;
                    // $user->sendEmailVerificationNotification(); // Route not already
                }
            }

            if ($user->phone_number_verified_at) {
                if ($request->phone_number !== $user->phone_number) {
                    $data['phone_number_verified_at'] = null;
                }
            }

            // Change Photo
            if (isset($request->photo)) {
                $user->updateProfilePhoto($request->photo);
            }

            $user->forceFill($data)->save();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengubah profil !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal mengubah profil, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT CHANGE PASSWORD
    public function change_password(Request $request)
    {
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            $validator = Validator::make(request()->all(), [
                'current_password' => ['required', 'string', 'current_password:sanctum'],
                'password' => ['required', 'string', Password::min(6)->mixedCase()->numbers()->symbols(), 'confirmed'],
                'password_confirmation' => ['required'],
            ], [
                'required' => ':attribute mohon diisi !',
                'min' => ':attribute minimal :min karakter !',
                'string' => 'Tipe :attribute harus berupa string !',
                'confirmed' => 'Konfirmasi password tidak sama !',
                'current_password.current_password' => 'Password yang dimasukkan tidak cocok dengan password saat ini !',

                'password.mixed' => ':attribute membutuhkan setidaknya satu huruf besar dan satu huruf kecil !',
                'password.symbols' => ':attribute membutuhkan setidaknya satu spesial karakter !',
                'password.numbers' => ':attribute membutuhkan setidaknya satu angka !',
            ], [
                'current_password' => 'Password Saat Ini',
                'password' => 'Password',
                'password_confirmation' => 'Konfirmasi Password',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat beberapa isian form yang tidak valid !',
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Change Password
            $user->forceFill([
                'password' => Hash::make($request->password),
                'is_change_password' => 1,
                'updated_by' => $user->id,
            ])->save();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengubah password !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal mengubah password, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT DELETE PROFILE PHOTO
    public function delete_profile_photo()
    {
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            $photo_old = $user->profile_photo_path;
            // Delete Profile Photo
            if ($photo_old) {
                $user->forceFill([
                    'profile_photo_path' => null
                ])->save();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus foto profil !',
                    'errors' => [
                        'photo' => ['Tidak ada foto profil !']
                    ]
                ], 422);
            }

            // Delete old photo
            if ($photo_old)
                if (Storage::disk('public')->exists($photo_old)) Storage::disk('public')->delete($photo_old);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil menghapus foto profil !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal menghapus foto profil, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT LOGOUT OTHER TOKEN SESSION
    public function logout_other_devices(Request $request)
    {
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            $currentToken = $request->user()->currentAccessToken();
            $tokenID = $currentToken->id;

            // Delete all personal access token except current token
            $user->tokens()->where('id', '!=', $tokenID)->delete();
            // Delete all history for current user except current token
            LoginHistory::where('user_id', $user->id)->where('token_id', '!=', $tokenID)->delete();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil logout perangkat lain !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal logout perangkat lain, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // RESPON TOKEN USER FUNCTION
    protected function respondWithToken(User $user, ?string $tokenName = null, ?bool $remember = false)
    {
        $expirationMinutes = 24 * 60; // 1 days //config('sanctum.expiration');
        if ($remember)
            $expiresAt = null;
        else
            $expiresAt = now()->addMinutes($expirationMinutes); // now()->addDay()

        // $tokenName = $tokenName ?? 'api-token-' . $user->id;
        $tokenName = 'api-token-' . $user->id;
        $token = $user->createToken($tokenName, expiresAt: $expiresAt);

        return [
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_at' => $expiresAt,
            'expires_in' => !$remember ? $expirationMinutes * 60 : null,
            'token_id' => $token->accessToken->id,
        ];
    }

    // --- TWO FACTOR ACTION --- //

    // ACT GENERATE SECRET 2FA
    public function generate_2fa_secret()
    {
        DB::beginTransaction();
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            if ($user->two_factor_confirmed_at) {
                return response()->json([
                    'message' => '2FA sudah pernah diaktifkan !'
                ], 400);
            }

            $google2fa = new Google2FA();

            // Generate secret key
            $secret = $google2fa->generateSecretKey();
            // Generate recovery codes
            $recoveryCodes = $this->generateRecoveryCodes();

            // Save secret to user (not enabled yet)
            $user->two_factor_secret = encrypt($secret);
            $user->two_factor_recovery_codes = encrypt($recoveryCodes->toJson());
            $user->save();

            // Generate QR Code URL
            $qrCodeUrl = $google2fa->getQRCodeUrl(
                config('app.name'),
                $user->email,
                $secret
            );

            // Generate QR Code SVG
            $renderer = new ImageRenderer(
                new RendererStyle(200),
                new SvgImageBackEnd()
            );
            $writer = new Writer($renderer);
            $qrCodeSvg = $writer->writeString($qrCodeUrl);

            $data = [
                'secret' => $secret,
                'qr_code' => base64_encode($qrCodeSvg),
                'qr_code_url' => $qrCodeUrl,
                'recovery_codes' => $recoveryCodes
            ];

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil generate 2FA secret, silahkan lanjutkan untuk mengaktifkan 2FA !',
                'data' => $data
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal generate 2FA secret, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT ENABLE 2FA
    public function enable_2fa(Request $request)
    {
        DB::beginTransaction();
        try {
            $validator = Validator::make(request()->all(), [
                'code' => ['required', 'string', 'size:6'],
            ], [
                'required' => ':attribute mohon diisi !',
                'string' => 'Tipe :attribute harus berupa string !',
                'size' => ':attribute harus :size digit !',
            ], [
                'code' => 'Kode',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat beberapa isian form yang tidak valid !',
                    'errors' => $validator->errors(),
                ], 422);
            }

            /** @var \App\Models\User $user */
            $user = Auth::user();
            if ($user->two_factor_confirmed_at) {
                return response()->json([
                    'success' => false,
                    'message' => '2FA sudah pernah diaktifkan !'
                ], 400);
            }
            if (!$user->two_factor_secret) {
                return response()->json([
                    'success' => false,
                    'message' => 'Harap generate 2FA secret terlebih dahulu !'
                ], 400);
            }

            // Verify code
            $google2fa = new Google2FA();
            $valid = $google2fa->verifyKey(
                decrypt($user->two_factor_secret),
                $request->code
            );
            if (!$valid) {
                throw ValidationException::withMessages([
                    'code' => 'Invalid verification code !',
                ]);
            }

            // Enable 2FA
            $user->two_factor_confirmed_at = now();
            $user->save();

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengaktifkan 2FA !'
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (ValidationException $ex) {
            DB::rollback();
            return response()->json(['message' => 'Terdapat beberapa isian form yang tidak valid !', 'errors' => $ex->errors()], 422);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal mengaktifkan 2FA, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT DISABLE 2FA
    public function disable_2fa()
    {
        DB::beginTransaction();
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            if (!$user->two_factor_secret) {
                return response()->json([
                    'success' => false,
                    'message' => 'Harap generate 2FA secret terlebih dahulu !'
                ], 400);
            }

            $user->two_factor_secret = null;
            $user->two_factor_recovery_codes = null;
            $user->two_factor_confirmed_at = null;
            $user->save();

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil menonaktifkan 2FA !'
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal menonaktifkan 2FA, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT SHOW RECOVERY CODES 2FA
    public function show_recovery_codes()
    {
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            // Show / decrypt recovery codes to user
            $recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes));
            $data = [
                'recovery_codes' => $recoveryCodes
            ];

            return response()->json([
                'success' => true,
                'message' => 'Berhasil get recovery code !',
                'data' => $data
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get 2FA secret, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT GENERATE RECOVERY CODES 2FA
    public function generate_recovery_codes()
    {
        DB::beginTransaction();
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            // Generate recovery codes
            $recoveryCodes = $this->generateRecoveryCodes();

            // Save recovery codes to user
            $user->two_factor_recovery_codes = encrypt($recoveryCodes->toJson());
            $user->save();

            $data = [
                'recovery_codes' => $recoveryCodes
            ];

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil generate recovery code !',
                'data' => $data
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal generate 2FA secret, ' . addslashes($ex->getMessage())], 500);
        }
    }

    // GENERATE RECOVERY CODES FUNCTION
    protected function generateRecoveryCodes($count = 8)
    {
        $recoveryCodes = collect(range(1, $count))
            ->map(fn() => str()->random(10) . '-' . str()->random(10)) // 10+10 character random string
            ->values();
        return $recoveryCodes; // Store as JSON in the database
    }
}
