<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserDriverProfile;
use App\Models\UserLabourProfile;
use App\Support\Access;
use App\Support\Apr1;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $kind = (string) $request->query('kind', 'all');

        if (!in_array($kind, ['all', 'login', 'driver', 'labour'], true)) {
            $kind = 'all';
        }

        $users = User::query()
            ->with(['driverProfile', 'labourProfile'])
            ->when($kind === 'login', fn ($query) => $query->where('has_login', true))
            ->when($kind === 'driver', fn ($query) => $query->whereHas('driverProfile'))
            ->when($kind === 'labour', fn ($query) => $query->whereHas('labourProfile'))
            ->orderBy('name')
            ->orderBy('username')
            ->get();

        return view('users.index', [
            'users' => $users,
            'kind' => $kind,
            'roles' => Access::roles(),
            'activeAdminCount' => $this->activeAdminCount(),
        ]);
    }

    public function create()
    {
        return view('users.form', [
            'user' => new User(['is_active' => true]),
            'roles' => Access::roles(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->savePerson($request, new User());

        return redirect()
            ->route('users.index')
            ->with('status', $user->name.' added.');
    }

    public function edit(User $user)
    {
        $user->load(['driverProfile', 'labourProfile']);

        return view('users.form', [
            'user' => $user,
            'roles' => Access::roles(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $user = $this->savePerson($request, $user);

        return redirect()
            ->route('users.index')
            ->with('status', $user->name.' saved.');
    }

    public function active(Request $request, User $user)
    {
        $active = $request->boolean('is_active');

        if (!$active && $this->isLastAdmin($user)) {
            return back()->withErrors([
                'is_active' => 'Keep at least one admin who can sign in.',
            ]);
        }

        $user->is_active = $active;
        $user->save();

        return back()->with('status', $user->name.' '.($active ? 'activated' : 'deactivated').'.');
    }

    public function impersonate(Request $request, User $user)
    {
        $actor = $request->user();

        if ($request->session()->has('impersonator_id') || !$actor || !$actor->isAdmin()) {
            abort(403);
        }

        if ($actor->id === $user->id || !$user->has_login || !$user->is_active) {
            return back()->withErrors([
                'login' => $user->name.' cannot be signed in as.',
            ]);
        }

        $request->session()->put('impersonator_id', $actor->id);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function leaveImpersonation(Request $request)
    {
        $adminId = (int) $request->session()->pull('impersonator_id');
        $admin = User::query()
            ->where('id', $adminId)
            ->where('role', 'admin')
            ->where('has_login', true)
            ->where('is_active', true)
            ->first();

        if (!$admin) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()
            ->route('users.index')
            ->with('status', 'Back in your account.');
    }

    public function file(User $user, string $kind)
    {
        $user->loadMissing(['driverProfile', 'labourProfile']);

        $path = match ($kind) {
            'photo' => $user->photo_path,
            'licence' => $user->driverProfile?->licence_image_path,
            'aadhaar-front' => $user->labourProfile?->aadhaar_front_path,
            'aadhaar-back' => $user->labourProfile?->aadhaar_back_path,
            'passbook' => $user->labourProfile?->passbook_path,
            default => null,
        };

        $path = $this->ownedPath($user, $path);

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function access()
    {
        return view('access.index', [
            'roles' => Access::roles(),
            'modules' => Access::modules(),
        ]);
    }

    public function updatePermissions(Request $request)
    {
        $grants = $request->input('grants', []);

        if (!is_array($grants)) {
            $grants = [];
        }

        $adminCanManageUsers = filter_var($grants['admin']['users.manage'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (!$adminCanManageUsers) {
            return back()->withErrors([
                'grants' => 'Keep “View users and change their access” turned on for Admin, so permissions can still be managed.',
            ]);
        }

        Access::replace($grants);

        return redirect()
            ->route('access.index')
            ->with('status', 'Role permissions saved.');
    }

    private function savePerson(Request $request, User $person): User
    {
        $data = $this->validatePerson($request, $person);
        $trash = [];

        $saved = DB::transaction(function () use ($request, $person, $data, &$trash) {
            $person->name = trim($data['name']);
            $person->phone = $data['phone'] ?? null;
            $person->address = $data['address'] ?? null;
            $person->is_active = $data['is_active'];
            $person->has_login = $data['has_login'];

            if ($data['has_login']) {
                $person->username = $data['username'] ?? null;
                $email = $data['email'] ?? null;

                if ($email !== $person->email) {
                    $person->google_id = null;
                }

                $person->email = $email;
                $person->role = $data['role'];

                if (!empty($data['password'])) {
                    $person->password = Apr1::make($data['password']);
                }
            } else {
                $person->username = null;
                $person->email = null;
                $person->google_id = null;
                $person->role = null;
                $person->password = null;
            }

            $person->save();

            if ($request->hasFile('photo')) {
                $trash[] = $person->photo_path;
                $person->photo_path = $this->putFile($person, $request->file('photo'), 'photo');
                $person->save();
            }

            $this->syncDriver($person, $request, $data, $trash);
            $this->syncLabour($person, $request, $data, $trash);

            return $person;
        });

        foreach (array_unique(array_filter($trash)) as $path) {
            $this->deleteFile($path);
        }

        return $saved;
    }

    private function validatePerson(Request $request, User $person): array
    {
        $request->merge([
            'aadhaar_number' => $this->blankToNull(preg_replace('/\s+/', '', (string) $request->input('aadhaar_number', ''))),
            'account_number' => $this->blankToNull(preg_replace('/\s+/', '', (string) $request->input('account_number', ''))),
            'ifsc' => $this->blankToNull(strtoupper(trim((string) $request->input('ifsc', '')))),
            'email' => $this->blankToNull(strtolower(trim((string) $request->input('email', '')))),
            'username' => $this->blankToNull(trim((string) $request->input('username', ''))),
        ]);

        $needsPassword = !$person->exists || !$person->has_login || !$person->password;

        $validator = validator($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', 'required_if:is_driver,1', 'required_if:is_labour,1'],
            'address' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
            'has_login' => ['nullable', 'boolean'],
            'is_driver' => ['nullable', 'boolean'],
            'is_labour' => ['nullable', 'boolean'],
            'username' => ['exclude_unless:has_login,1', 'nullable', \App\Support\GoogleLogin::enabled() ? 'sometimes' : 'required_without:email', 'string', 'max:64', Rule::unique('users', 'username')->ignore($person->exists ? $person->id : null)],
            'email' => ['exclude_unless:has_login,1', 'nullable', \App\Support\GoogleLogin::enabled() ? 'required' : 'required_without:username', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($person->exists ? $person->id : null)],
            'password' => ['exclude_unless:has_login,1', $needsPassword ? 'required_with:username' : 'nullable', 'nullable', 'string', 'min:4', 'max:255'],
            'role' => ['exclude_unless:has_login,1', 'required', Rule::in(array_keys(Access::roles()))],
            'licence_number' => ['exclude_unless:is_driver,1', 'required', 'string', 'max:32'],
            'licence_expiry' => ['exclude_unless:is_driver,1', 'required', 'date'],
            'licence_image' => ['exclude_unless:is_driver,1', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'vehicle_number' => ['exclude_unless:is_driver,1', 'nullable', 'string', 'max:20'],
            'vehicle_type' => ['exclude_unless:is_driver,1', 'nullable', 'string', 'max:40'],
            'aadhaar_number' => ['exclude_unless:is_labour,1', 'required', 'digits:12'],
            'aadhaar_front' => ['exclude_unless:is_labour,1', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'aadhaar_back' => ['exclude_unless:is_labour,1', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'bank_name' => ['exclude_unless:is_labour,1', 'required', 'string', 'max:120'],
            'account_name' => ['exclude_unless:is_labour,1', 'required', 'string', 'max:120'],
            'account_number' => ['exclude_unless:is_labour,1', 'required', 'regex:/^[0-9]{6,20}$/'],
            'ifsc' => ['exclude_unless:is_labour,1', 'required', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'branch' => ['exclude_unless:is_labour,1', 'required', 'string', 'max:120'],
            'passbook' => ['exclude_unless:is_labour,1', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'phone.required_if' => 'Enter a phone number for a driver or labour.',
            'aadhaar_number.digits' => 'Enter the 12 digit Aadhaar number.',
            'account_number.regex' => 'Enter the bank account number.',
            'ifsc.regex' => 'Enter a valid IFSC code.',
        ]);

        $validator->after(function (Validator $validator) use ($request, $person) {
            $hasLogin = $request->boolean('has_login');
            $isDriver = $request->boolean('is_driver');
            $isLabour = $request->boolean('is_labour');

            if (!$hasLogin && !$isDriver && !$isLabour) {
                $validator->errors()->add('options', 'Choose login, driver, labour, or more than one.');
            }

            if ($person->exists && $this->isLastAdmin($person)) {
                if (!$hasLogin || $request->input('role') !== 'admin' || !$request->boolean('is_active')) {
                    $validator->errors()->add('role', 'Keep at least one admin who can sign in.');
                }
            }

            if ($isDriver && !$request->hasFile('photo') && !$person->photo_path) {
                $validator->errors()->add('photo', 'Upload a photo for a driver.');
            }

            if ($isDriver && !$request->hasFile('licence_image') && !$person->driverProfile?->licence_image_path) {
                $validator->errors()->add('licence_image', 'Upload the driving licence image.');
            }

            if ($isLabour && !$request->hasFile('aadhaar_front') && !$person->labourProfile?->aadhaar_front_path) {
                $validator->errors()->add('aadhaar_front', 'Upload the front of the Aadhaar card.');
            }

            if ($isLabour && !$request->hasFile('aadhaar_back') && !$person->labourProfile?->aadhaar_back_path) {
                $validator->errors()->add('aadhaar_back', 'Upload the back of the Aadhaar card.');
            }
        });

        $data = $validator->validate();
        $data['has_login'] = $request->boolean('has_login');
        $data['is_driver'] = $request->boolean('is_driver');
        $data['is_labour'] = $request->boolean('is_labour');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function syncDriver(User $person, Request $request, array $data, array &$trash): void
    {
        $profile = $person->driverProfile;

        if (!$data['is_driver']) {
            if ($profile) {
                $trash[] = $profile->licence_image_path;
                $profile->delete();
            }

            return;
        }

        $attributes = [
            'licence_number' => trim((string) $data['licence_number']),
            'licence_expiry' => $data['licence_expiry'],
            'vehicle_number' => $data['vehicle_number'] ?? null,
            'vehicle_type' => $data['vehicle_type'] ?? null,
        ];

        if ($request->hasFile('licence_image')) {
            $trash[] = $profile?->licence_image_path;
            $attributes['licence_image_path'] = $this->putFile($person, $request->file('licence_image'), 'licence');
        }

        UserDriverProfile::query()->updateOrCreate(
            ['user_id' => $person->id],
            $attributes
        );
    }

    private function syncLabour(User $person, Request $request, array $data, array &$trash): void
    {
        $profile = $person->labourProfile;

        if (!$data['is_labour']) {
            if ($profile) {
                $trash[] = $profile->aadhaar_front_path;
                $trash[] = $profile->aadhaar_back_path;
                $trash[] = $profile->passbook_path;
                $profile->delete();
            }

            return;
        }

        $attributes = [
            'aadhaar_number' => $data['aadhaar_number'],
            'bank_name' => trim((string) $data['bank_name']),
            'account_name' => trim((string) $data['account_name']),
            'account_number' => $data['account_number'],
            'ifsc' => $data['ifsc'],
            'branch' => trim((string) $data['branch']),
        ];

        if ($request->hasFile('aadhaar_front')) {
            $trash[] = $profile?->aadhaar_front_path;
            $attributes['aadhaar_front_path'] = $this->putFile($person, $request->file('aadhaar_front'), 'aadhaar-front');
        }

        if ($request->hasFile('aadhaar_back')) {
            $trash[] = $profile?->aadhaar_back_path;
            $attributes['aadhaar_back_path'] = $this->putFile($person, $request->file('aadhaar_back'), 'aadhaar-back');
        }

        if ($request->hasFile('passbook')) {
            $trash[] = $profile?->passbook_path;
            $attributes['passbook_path'] = $this->putFile($person, $request->file('passbook'), 'passbook');
        }

        UserLabourProfile::query()->updateOrCreate(
            ['user_id' => $person->id],
            $attributes
        );
    }

    private function putFile(User $user, UploadedFile $file, string $name): string
    {
        $ext = strtolower((string) $file->guessExtension());

        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        return $file->storeAs(
            'people/'.$user->id,
            $name.'-'.Str::uuid()->toString().'.'.$ext,
            'local'
        );
    }

    private function deleteFile(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    private function ownedPath(User $user, ?string $path): ?string
    {
        $prefix = 'people/'.$user->id.'/';

        if (!$path || !str_starts_with($path, $prefix) || str_contains($path, '..')) {
            return null;
        }

        return $path;
    }

    private function isLastAdmin(User $user): bool
    {
        if ($user->role !== 'admin' || !$user->has_login || !$user->is_active) {
            return false;
        }

        return $this->activeAdminCount() <= 1;
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->where('role', 'admin')
            ->where('has_login', true)
            ->where('is_active', true)
            ->count();
    }

    private function blankToNull(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
