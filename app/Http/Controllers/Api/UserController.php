<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Codedge\Fpdf\Fpdf\Fpdf;
use App\Classes\FPDF_AutoWrapTable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\User;
use App\Http\Requests\UserRequest;
use App\Exports\UserExport;
use App\Traits\UserTrait;

class UserController extends Controller
{

    use UserTrait;

    public $module = 'pengguna';
    public $url_view = "views_admin/users";
    public $dir = 'profile-photos'; // (14 dir)

    public function __construct() {}

    // GET COUNT DATA
    public function get_count_data()
    {
        try {
            if (request()->input('data') == 'trashed') {
                $countTrashed = User::onlyTrashed()->count('id');
                return response()->json([
                    'success' => true,
                    'message' => 'Jumlah data arsip ' . $this->module . ' !',
                    'data' => $countTrashed
                ], 200);
            } else {
                $countActive = User::count('id');
                return response()->json([
                    'success' => true,
                    'message' => 'Jumlah data aktif ' . $this->module . ' !',
                    'data' => $countActive
                ], 200);
            }
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get jumlah data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // GET DATA SHOW IT TO DATATABLES 
    public function get_data(Request $request)
    {
        try {
            // Pagination
            $page = $request->page ?? 1;
            $limit = $request->limit ?? 10;
            if ($limit > 100) $limit = 10;
            // if (!in_array($limit, [1, 10, 25, 50, 100])) $limit = 10; // For debugging
            $offset = ($page - 1) * $limit;
            // Sorting
            $sort = $request->sort ?? [];
            $sortCol = $sort['column'] ?? null;
            $sortType = $sort['type'] ?? 'asc';
            // Filter
            $filter = $request->filter ?? [];
            $filterQuick = $filter['quick'] ?? [];
            $filterItem = $filter['items'] ?? [];

            $arrAvailableCol = ['name', 'phone_number', 'email', 'username', 'level', 'active_status', 'deleted_at'];
            if (!in_array($sortCol, $arrAvailableCol)) $sortCol = 'name';
            if (!in_array($sortType, ['asc', 'desc'])) $sortType = 'asc';

            if (request()->input('data') == 'trashed') {
                // All Data Trashed Count
                $dataAll = User::onlyTrashed()
                    // Filter by column
                    ->when(isset($filterItem), function ($q) use ($filterItem, $arrAvailableCol) {
                        foreach ($filterItem as $val) {
                            $filterCol = $val['column'] ?? null;
                            if (!in_array($filterCol, $arrAvailableCol)) $filterCol = null;
                            $filterOperator = isset($val['operator']) ? mapOperator($val['operator']) : null;
                            $filterValue = isset($val['value']) ? ($filterOperator == 'LIKE' ? '%' . $val['value'] . '%' : $val['value']) : null;

                            $q->where($filterCol, $filterOperator, $filterValue);
                        }
                    })
                    // Filter quick
                    ->when(isset($filterQuick), function ($q) use ($filterQuick) {
                        foreach ($filterQuick as $val) {
                            $q->where(function ($r) use ($val) {
                                $r->where('name', 'LIKE', '%' . $val . '%')
                                    ->orWhere('phone_number', 'LIKE', '%' . $val . '%')
                                    ->orWhere('email', 'LIKE', '%' . $val . '%')
                                    ->orWhere('username', 'LIKE', '%' . $val . '%');
                            });
                        }
                    })
                    ->count('id');

                // Displayed Data Trashed (Limit)
                DB::statement('set @rownum=' . $offset);
                $data = User::onlyTrashed()->with(['user_deleted_by:id,name,username'])
                    // Filter by column
                    ->when(isset($filterItem), function ($q) use ($filterItem, $arrAvailableCol) {
                        foreach ($filterItem as $val) {
                            $filterCol = $val['column'] ?? null;
                            if (!in_array($filterCol, $arrAvailableCol)) $filterCol = null;
                            $filterOperator = isset($val['operator']) ? mapOperator($val['operator']) : null;
                            $filterValue = isset($val['value']) ? ($filterOperator == 'LIKE' ? '%' . $val['value'] . '%' : $val['value']) : null;

                            $q->where($filterCol, $filterOperator, $filterValue);
                        }
                    })
                    // Filter quick
                    ->when(isset($filterQuick), function ($q) use ($filterQuick) {
                        foreach ($filterQuick as $val) {
                            $q->where(function ($r) use ($val) {
                                $r->where('name', 'LIKE', '%' . $val . '%')
                                    ->orWhere('phone_number', 'LIKE', '%' . $val . '%')
                                    ->orWhere('email', 'LIKE', '%' . $val . '%')
                                    ->orWhere('username', 'LIKE', '%' . $val . '%');
                            });
                        }
                    })
                    // Sort by column
                    ->when($sort, function ($q) use ($sortCol, $sortType) {
                        $q->orderBy($sortCol, $sortType);
                    })
                    // Default sort
                    ->when(!$sort, function ($q) { // Default Sort
                        $q->orderBy('name', 'ASC');
                    });
                $data = $data->offset($offset)->take($limit)->get([
                    DB::raw('@rownum  := @rownum  + 1 AS rownum'),
                    'id',
                    'profile_photo_path',
                    'name',
                    'email',
                    'username',
                    'phone_number',
                    'active_status',
                    'two_factor_confirmed_at',
                    'deleted_at',
                    'deleted_by'
                ])
                    ->makeVisible(['profile_photo_url', 'status_text', 'level_text', 'level_color']);

                return response()->json([
                    'success' => true,
                    'message' => isset($msg) ? $msg : 'Berhasil get data arsip ' . $this->module . ' !',
                    'data' => [
                        'data' => $data,
                        'total' => $dataAll,
                    ]
                ], 200);
            } else {
                // All Data Count
                $dataAll = User::
                    // Filter by column
                    when(isset($filterItem), function ($q) use ($filterItem, $arrAvailableCol) {
                        foreach ($filterItem as $val) {
                            $filterCol = $val['column'] ?? null;
                            if (!in_array($filterCol, $arrAvailableCol)) $filterCol = null;
                            $filterOperator = isset($val['operator']) ? mapOperator($val['operator']) : null;
                            $filterValue = isset($val['value']) ? ($filterOperator == 'LIKE' ? '%' . $val['value'] . '%' : $val['value']) : null;

                            $q->where($filterCol, $filterOperator, $filterValue);
                        }
                    })
                    // Filter quick
                    ->when(isset($filterQuick), function ($q) use ($filterQuick) {
                        foreach ($filterQuick as $val) {
                            $q->where(function ($r) use ($val) {
                                $r->where('name', 'LIKE', '%' . $val . '%')
                                    ->orWhere('phone_number', 'LIKE', '%' . $val . '%')
                                    ->orWhere('email', 'LIKE', '%' . $val . '%')
                                    ->orWhere('username', 'LIKE', '%' . $val . '%');
                            });
                        }
                    })
                    ->count('id');

                // Displayed Data (Limit)
                DB::statement('set @rownum=' . $offset);
                $data = User::
                    // Filter by column
                    when(isset($filterItem), function ($q) use ($filterItem, $arrAvailableCol) {
                        foreach ($filterItem as $val) {
                            $filterCol = $val['column'] ?? null;
                            if (!in_array($filterCol, $arrAvailableCol)) $filterCol = null;
                            $filterOperator = isset($val['operator']) ? mapOperator($val['operator']) : null;
                            $filterValue = isset($val['value']) ? ($filterOperator == 'LIKE' ? '%' . $val['value'] . '%' : $val['value']) : null;

                            $q->where($filterCol, $filterOperator, $filterValue);
                        }
                    })
                    // Filter quick
                    ->when(isset($filterQuick), function ($q) use ($filterQuick) {
                        foreach ($filterQuick as $val) {
                            $q->where(function ($r) use ($val) {
                                $r->where('name', 'LIKE', '%' . $val . '%')
                                    ->orWhere('phone_number', 'LIKE', '%' . $val . '%')
                                    ->orWhere('email', 'LIKE', '%' . $val . '%')
                                    ->orWhere('username', 'LIKE', '%' . $val . '%');
                            });
                        }
                    })
                    // Sort by column
                    ->when($sort, function ($q) use ($sortCol, $sortType) {
                        $q->orderBy($sortCol, $sortType);
                    })
                    // Default sort
                    ->when(!$sort, function ($q) { // Default Sort
                        $q->orderBy('name', 'ASC');
                    });
                $data = $data->offset($offset)->take($limit)->get([
                    DB::raw('@rownum  := @rownum  + 1 AS rownum'),
                    'id',
                    'profile_photo_path',
                    'name',
                    'email',
                    'username',
                    'phone_number',
                    'active_status',
                    'two_factor_confirmed_at'
                ])
                    ->makeVisible(['profile_photo_url', 'status_text', 'level_text', 'level_color']);

                return response()->json([
                    'success' => true,
                    'message' => isset($msg) ? $msg : 'Berhasil get data ' . $this->module . ' !',
                    'data' => [
                        'data' => $data,
                        'total' => $dataAll,
                    ]
                ], 200);
            }
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // GET DETAIL / BULK
    public function get_detail(Request $request)
    {
        DB::beginTransaction();
        try {
            $form = $request->form;
            if ($form == 'bulk') {
                // Get old datas
                $ids = $request->ids;
                $users = User::withTrashed()
                    ->whereIn('id', $ids)
                    ->orderBy('name', 'ASC')
                    ->get(['id', 'name', 'email', 'username', 'active_status']);

                return response()->json([
                    'success' => true,
                    'message' => 'Berhasil get detail ' . $users->count('id') . ' data ' . $this->module . ' !',
                    'data' => $users
                ], 200);
            } else {
                $withTimestamps = $request->timestamps == 1 ? true : false;
                $withPermissions = $request->permissions_list == 1 ? true : false;
                $withSessions = $request->sessions == 1 ? true : false;
                // Get old data
                $id = $request->id;
                $user = User::withTrashed()
                    ->when($withPermissions, function ($q) {
                        $q->with([
                            'permissions:id,name'
                        ]);
                    })
                    ->when($withTimestamps, function ($q) {
                        $q->with([
                            'user_created_by:id,name,username',
                            'user_updated_by:id,name,username',
                            'user_deleted_by:id,name,username'
                        ]);
                    })

                    ->findOrFail($id);
                $user->makeVisible([
                    'text_id',
                    'profile_photo_url'
                ]);

                $data = [
                    'id' => $user->id,
                    'text_id' => $user->text_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'username' => $user->username,
                    'phone_number' => $user->phone_number,
                    'phone_number_verified_at' => $user->phone_number_verified_at,
                    'profile_photo_path' => $user->profile_photo_path,
                    'profile_photo_url' => $user->profile_photo_url,
                    'active_status' => $user->active_status,
                    'status_text' => $user->status_text,
                    'level' => $user->level,
                    'level_text' => $user->level_text,
                    'level_color' => $user->level_color,
                ];
                if ($withPermissions) {
                    $data['permissions'] = $user->getAllPermissions()->pluck('name'); //->toArray()
                }
                if ($withSessions) {
                    $data['sessions'] = $user->user_sessions;
                }
                if ($withTimestamps) {
                    $data['timestamps'] = [
                        'created_at' => $user->created_at,
                        'created_by' => $user->user_created_by,
                        'updated_at' => $user->updated_at,
                        'updated_by' => $user->user_updated_by,
                        'deleted_at' => $user->deleted_at,
                        'deleted_by' => $user->user_deleted_by,
                    ];
                }
                return response()->json([
                    'success' => true,
                    'message' => 'Berhasil get detail ' . $this->module . ' !',
                    'data' => $data
                ], 200);
            }
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get detail ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT CREATE
    public function act_create(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            $photo = $request->file('photo');
            $photo_name = null;
            if ($photo) {
                if (!Storage::disk('public')->exists($this->dir))
                    Storage::disk('public')->makeDirectory($this->dir);

                $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $allowedImageType = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

                $photo_name = $photo->hashName();

                // Validasi extension asli
                $photo_ext = $photo->extension();
                if (!in_array($photo_ext, $allowedExt, true)) {
                    throw ValidationException::withMessages(['photo' => 'File Foto tidak valid (Ext) !']);
                }
                // Validasi mimeType asli
                if (!in_array($photo->getMimeType(), $allowedMime, true)) {
                    throw ValidationException::withMessages(['photo' => 'File Foto tidak valid (Mime) !']);
                }
                // Validasi isi file (signature)
                $photo_sig = exif_imagetype($photo->getPathname());
                if (!in_array($photo_sig, $allowedImageType)) {
                    throw ValidationException::withMessages(['photo' => 'File Foto tidak valid (Mime [2]) !']);
                }
                $photo_size = getimagesize($photo->getPathname());
                if ($photo_size === false || !in_array($photo_size[2], $allowedImageType)) {
                    throw ValidationException::withMessages(['photo' => 'File Foto tidak valid (Mime [3]) !']);
                }
            }

            $data = [
                'name' => $request->name,
                'phone_number' => $request->phone_number,
                'email' => $request->email,
                'username' => $request->username,
                'password' => Hash::make($request->password),
                'profile_photo_path' => $photo_name ? $this->dir . '/' . $photo_name : null,
                'level' => $request->level,
                'active_status' => 1,
                'created_by' => Auth::user()->id,
                'updated_by' => Auth::user()->id,
                'is_change_password' => $request->password === 'Password123-' ? 0 : 1,
            ];
            $user = User::create($data);

            if ($photo && $photo_name) {
                $photo->storeAs($this->dir, $photo_name, 'public');
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => isset($msg) ? $msg : 'Berhasil menambah data ' . $this->module . ' !',
                'data' => $user->only(['id', 'name', 'email', 'username'])
            ], 200);
        } catch (ValidationException $ex) {
            DB::rollback();
            return response()->json(['message' => 'Terdapat beberapa isian form yang tidak valid !', 'errors' => $ex->errors()], 422);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal menambah data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT UPDATE
    public function act_update(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            // Get old data
            $id = $request->id;
            $rowOld = User::findOrFail($id);
            $photo_old = $rowOld->profile_photo_path;

            // Photo upload
            $photo = $request->file('photo');
            $photo_name = null;
            if ($photo) {
                if (!Storage::disk('public')->exists($this->dir))
                    Storage::disk('public')->makeDirectory($this->dir);

                $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $allowedImageType = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

                $photo_name = $photo->hashName();

                // Validasi extension asli
                $photo_ext = $photo->extension();
                if (!in_array($photo_ext, $allowedExt, true)) {
                    throw ValidationException::withMessages(['photo' => 'File Foto tidak valid (Ext) !']);
                }
                // Validasi mimeType asli
                if (!in_array($photo->getMimeType(), $allowedMime, true)) {
                    throw ValidationException::withMessages(['photo' => 'File Foto tidak valid (Mime) !']);
                }
                // Validasi isi file (signature)
                $photo_sig = exif_imagetype($photo->getPathname());
                if (!in_array($photo_sig, $allowedImageType)) {
                    throw ValidationException::withMessages(['photo' => 'File Foto tidak valid (Mime [2]) !']);
                }
                $photo_size = getimagesize($photo->getPathname());
                if ($photo_size === false || !in_array($photo_size[2], $allowedImageType)) {
                    throw ValidationException::withMessages(['photo' => 'File Foto tidak valid (Mime [3]) !']);
                }
            }

            $data = [
                'name' => $request->name,
                'phone_number' => $request->phone_number,
                'email' => $request->email,
                'username' => $request->username,
                'level' => $request->level,
                'active_status' => $request->active_status,
                'updated_by' => Auth::user()->id,
            ];
            if ($photo_name)
                $data['profile_photo_path'] = $this->dir . '/' . $photo_name;

            if ($rowOld instanceof MustVerifyEmail) {
                if ($request->email != $rowOld->email) {
                    $data['email_verified_at'] = null;
                    // $rowOld->sendEmailVerificationNotification(); // Not already yet
                    $msg = 'Berhasil mengubah data ' . $this->module . ' (Tautan email verifikasi baru telah dikirim ke alamat email (' . $request->email . ') !';
                }
            }

            $rowOld->update($data);

            if ($photo && $photo_name) {
                $photo->storeAs($this->dir, $photo_name, 'public');
                // Delete old photo
                if ($photo_old && Storage::disk('public')->exists($photo_old))
                    Storage::disk('public')->delete($photo_old);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => isset($msg) ? $msg : 'Berhasil mengubah data ' . $this->module . ' !',
                'data' => $rowOld->only(['id', 'name', 'email', 'username'])
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (ValidationException $ex) {
            DB::rollback();
            return response()->json(['message' => 'Terdapat beberapa isian form yang tidak valid !', 'errors' => $ex->errors()], 422);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal mengubah data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT DELETE PHOTO
    public function act_delete_photo(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            // Get old data
            $id = $request->id;
            $rowOld = User::findOrFail($id);
            $photo_old = $rowOld->profile_photo_path;

            if (!$photo_old) {
                DB::rollback();
                return response()->json(['success' => false, 'message' => 'Gagal menghapus foto ' . $this->module . ', Tidak ada foto profil !'], 404);
            }

            $rowOld->update(['profile_photo_path' => null, 'updated_by' => Auth::user()->id]);

            // Delete old photo
            if ($photo_old)
                if (Storage::disk('public')->exists($photo_old)) Storage::disk('public')->delete($photo_old);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil menghapus foto ' . $this->module . ' !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal menghapus foto ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT NON-ACTIVE BULK
    public function act_nonactive(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            $form = $request->form;
            /** @var \App\Models\User $userAuth */
            $userAuth = Auth::user();
            if ($form == 'bulk') {
                // Get old datas
                $ids = $request->ids;
                $dataOld = User::withTrashed()->whereIn('id', $ids)->get(['id', 'active_status']);
                $countAvailable = 0;
                foreach ($dataOld as $rowOld) {
                    if ($rowOld->level == 1 and (!Auth::user()->level == 1 or Auth::user()->id == $rowOld->id)) // Exception
                        continue;
                    elseif (!$rowOld->active_status) // Exception
                        continue;
                    else
                        $countAvailable++;

                    $rowOld->update(['active_status' => 0, 'updated_by' => $userAuth->id]);
                }
                $msg = 'Berhasil me-nonaktifkan ' . $countAvailable . ' data ' . $this->module . ' !';
            } else {
                DB::rollback();
                return response()->json(['success' => false, 'message' => 'Gagal me-nonaktifkan data ' . $this->module . ', Aksi tidak valid !'], 404);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => isset($msg) ? $msg : 'Berhasil me-nonaktifkan data ' . $this->module . ' !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal me-nonaktifkan data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT DELETE / BULK
    public function act_delete(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            $form = $request->form;
            /** @var \App\Models\User $userAuth */
            $userAuth = Auth::user();
            if ($form == 'bulk') {
                // Get old datas
                $ids = $request->ids;
                $dataOld = User::whereIn('id', $ids)->get(['id']);
                $countAvailable = 0;
                foreach ($dataOld as $rowOld) {
                    if ($rowOld->level == 1 and (!Auth::user()->level == 1 or Auth::user()->id == $rowOld->id)) // Exception
                        continue;
                    else
                        $countAvailable++;

                    $rowOld->timestamps = false; // Avoid changing updated_at
                    $rowOld->update(['active_status' => 0, 'deleted_by' => $userAuth->id]);
                    $rowOld->delete();
                }
                $msg = 'Berhasil menghapus ' . $countAvailable . ' data ' . $this->module . ' !';
            } else {
                // Get old data
                $id = $request->id;
                $rowOld = User::findOrFail($id);

                if ($rowOld->level == 1 and (!Auth::user()->level == 1 or Auth::user()->id == $rowOld->id)) { // Exception
                    DB::rollback();
                    return response()->json(['success' => false, 'message' => 'Gagal menghapus data ' . $this->module . ', data ini tidak dapat dihapus !'], 403);
                }

                $rowOld->timestamps = false; // Avoid changing updated_at
                $rowOld->update(['active_status' => 0, 'deleted_by' => $userAuth->id]);
                $rowOld->delete();
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => isset($msg) ? $msg : 'Berhasil menghapus data ' . $this->module . ' !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal menghapus data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT FORCE DELETE / BULK
    public function act_force_delete(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            $form = $request->form;
            if ($form == 'bulk') {
                // Get old datas
                $ids = $request->ids;
                $dataOld = User::onlyTrashed()->whereIn('id', $ids)->get(['id', 'profile_photo_path']);
                $countAvailable = 0;
                foreach ($dataOld as $rowOld) {
                    $countAvailable++;
                    $photo_old = $rowOld->profile_photo_path;
                    $rowOld->forceDelete();

                    // Delete old photo
                    if ($photo_old)
                        if (Storage::disk('public')->exists($photo_old)) Storage::disk('public')->delete($photo_old);
                }
                $msg = 'Berhasil menghapus permanen ' . $countAvailable . ' data ' . $this->module . ' !';
            } else {
                // Get old data
                $id = $request->id;
                $rowOld = User::onlyTrashed()->findOrFail($id);
                $photo_old = $rowOld->profile_photo_path;
                $rowOld->forceDelete();

                // Delete old photo
                if ($photo_old)
                    if (Storage::disk('public')->exists($photo_old)) Storage::disk('public')->delete($photo_old);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => isset($msg) ? $msg : 'Berhasil menghapus permanen data ' . $this->module . ' !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal menghapus permanen data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT RESTORE / BULK
    public function act_restore(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            $form = $request->form;
            if ($form == 'bulk') {
                // Get old datas
                $ids = $request->ids;
                $dataOld = User::onlyTrashed()->whereIn('id', $ids)->get(['id']);
                $countAvailable = 0;
                foreach ($dataOld as $rowOld) {
                    $countAvailable++;

                    $rowOld->timestamps = false; // Avoid changing updated_at
                    $rowOld->update(['active_status' => 1, 'deleted_by' => null]);
                    $rowOld->restore();
                }
                $msg = 'Berhasil mengembalikan ' . $countAvailable . ' data ' . $this->module . ' !';
            } else {
                // Get old data
                $id = $request->id;
                $rowOld = User::onlyTrashed()->findOrFail($id);
                $rowOld->timestamps = false; // Avoid changing updated_at
                $rowOld->update(['active_status' => 1, 'deleted_by' => null]);
                $rowOld->restore();
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => isset($msg) ? $msg : 'Berhasil mengembalikan data ' . $this->module . ' !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal mengembalikan data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT RESET PASSWORD / BULK
    public function act_reset_password(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            $form = $request->form;
            /** @var \App\Models\User $userAuth */
            $userAuth = Auth::user();
            if ($form == 'bulk') {
                // Get old datas
                $ids = $request->ids;
                $dataOld = User::whereIn('id', $ids)->get(['id']);
                $countAvailable = 0;
                foreach ($dataOld as $rowOld) {
                    if ($rowOld->level == 1 and (!Auth::user()->level == 1 or Auth::user()->id == $rowOld->id)) // Exception
                        continue;
                    else
                        $countAvailable++;

                    $rowOld->update(['password' => Hash::make("Password123-"), 'is_change_password' => 0, 'updated_by' => $userAuth->id]);
                }
                $msg = 'Berhasil reset password ' . $countAvailable . ' data ' . $this->module . ' !';
            } else {
                // Get old data
                $id = $request->id;
                $rowOld = User::findOrFail($id);

                if ($rowOld->level == 1 and (!Auth::user()->level == 1 or Auth::user()->id == $rowOld->id)) { // Exception
                    DB::rollback();
                    return response()->json(['success' => false, 'message' => 'Gagal reset password ' . $this->module . ', data ini tidak dapat direset !'], 403);
                }

                $rowOld->update(['password' => Hash::make("Password123-"), 'is_change_password' => 0, 'updated_by' => $userAuth->id]);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => isset($msg) ? $msg : 'Berhasil reset password ' . $this->module . ' !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal reset password ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT RESET TWO FACTOR
    public function act_reset_two_factor(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            $id = $request->id;
            $data = [
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ];
            User::findOrFail($id)->update($data);
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => isset($msg) ? $msg : 'Berhasil reset autentikasi two factor ' . $this->module . ' !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal reset autentikasi two factor ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    // ACT EXPORT
    public function act_export(UserRequest $request)
    {
        try {
            // For PDF
            $paperSize = $request->paperSize;
            $arrPaperSize = ['A3', 'A4', 'A5', 'Letter', 'Legal', 'F4'];
            if (!in_array($paperSize, $arrPaperSize)) $paperSize = 'A4'; // Default
            if ($paperSize == 'F4')
                $paperSize = array(210, 330);

            $ext = $request->ext;
            $level = $request->level;
            $status = $request->status;

            $data['_title'] = 'Data Pengguna Admin';
            $txtLevel = null;
            $txtStatus = null;

            if ($level) {
                $txtLevel = $this->get_level($level);
                if (!$txtLevel) return abort(404, 'Level tidak tersedia !');
            }
            if (!is_null($status)) {
                $txtStatus = $status == 1 ? 'Akun Aktif' : 'Akun Tidak Aktif';
            }

            $query = User::when($level, function ($q) use ($level) {
                $q->where('level', $level);
            })
                ->when($status, function ($q) use ($status) {
                    $q->where('active_status', $status);
                })
                ->orderBy('level', 'ASC')
                ->orderBy('name', 'ASC');

            $data['_data'] = $query->get(['id', 'name', 'phone_number', 'email', 'username', 'active_status'])
                ->makeVisible(['status_text', 'level_text']);

            $parts = array_filter([$txtLevel, $txtStatus]);
            $subTitle = $parts ? "(" . implode(', ', $parts) . ")" : null;
            $data['_subTitle'] = $subTitle;

            if ($ext == 'pdf') {
                $data['pdf'] = new FPDF_AutoWrapTable('P', 'mm', $paperSize);
                return view($this->url_view . '/viewExportPDF', $data);
            } elseif ($ext == 'xlsx') {
                $excel = new UserExport($data, $request);
                $filename = preg_replace('/[^A-Za-z0-9 ()\-]/', ' ', $data['_title'] . ($subTitle ? ' ' . $subTitle : ''));
                return $excel->download($filename . '.xlsx');
            }
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal export data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }
}
