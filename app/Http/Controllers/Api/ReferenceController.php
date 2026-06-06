<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use App\Models\LegalMatter;
use App\Models\Person;
use App\Models\ProcedureType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ReferenceController extends Controller
{
    public function chambers(Request $request): JsonResponse
    {
        return $this->respondCollection(
            Chamber::query(),
            $request,
            fn (Chamber $item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'description' => $item->description,
                'is_active' => $item->is_active ? 'Oui' : 'Non',
            ],
            ['code', 'name', 'description']
        );
    }

    public function storeChamber(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:chambers,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => Chamber::create($payload)], 201);
    }

    public function updateChamber(Request $request, Chamber $chamber): JsonResponse
    {
        $payload = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('chambers', 'code')->ignore($chamber->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]);

        $chamber->update($payload);

        return response()->json(['data' => $chamber->fresh()]);
    }

    public function deleteChamber(Chamber $chamber): JsonResponse
    {
        $chamber->delete();

        return response()->json(['message' => 'Supprimé']);
    }

    public function legalMatters(Request $request): JsonResponse
    {
        return $this->respondCollection(
            LegalMatter::query(),
            $request,
            fn (LegalMatter $item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'description' => $item->description,
                'is_active' => $item->is_active ? 'Oui' : 'Non',
            ],
            ['code', 'name', 'description']
        );
    }

    public function storeLegalMatter(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:legal_matters,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => LegalMatter::create($payload)], 201);
    }

    public function updateLegalMatter(Request $request, LegalMatter $legalMatter): JsonResponse
    {
        $payload = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('legal_matters', 'code')->ignore($legalMatter->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]);

        $legalMatter->update($payload);

        return response()->json(['data' => $legalMatter->fresh()]);
    }

    public function deleteLegalMatter(LegalMatter $legalMatter): JsonResponse
    {
        $legalMatter->delete();

        return response()->json(['message' => 'Supprimé']);
    }

    public function procedureTypes(Request $request): JsonResponse
    {
        return $this->respondCollection(
            ProcedureType::query(),
            $request,
            fn (ProcedureType $item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'description' => $item->description,
                'is_active' => $item->is_active ? 'Oui' : 'Non',
            ],
            ['code', 'name', 'description']
        );
    }

    public function storeProcedureType(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:procedure_types,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => ProcedureType::create($payload)], 201);
    }

    public function updateProcedureType(Request $request, ProcedureType $procedureType): JsonResponse
    {
        $payload = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('procedure_types', 'code')->ignore($procedureType->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]);

        $procedureType->update($payload);

        return response()->json(['data' => $procedureType->fresh()]);
    }

    public function deleteProcedureType(ProcedureType $procedureType): JsonResponse
    {
        $procedureType->delete();

        return response()->json(['message' => 'Supprimé']);
    }

    public function users(Request $request): JsonResponse
    {
        return $this->respondCollection(
            User::query()->with(['role:id,name', 'chamber:id,name']),
            $request,
            fn (User $user) => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'employee_number' => $user->employee_number,
                'current_chamber_name' => $user->current_chamber_name,
                'role_name' => $user->role_name,
                'is_active' => $user->is_active ? 'Oui' : 'Non',
            ],
            ['first_name', 'last_name', 'email', 'phone']
        );
    }

    public function storeUser(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'first_name' => ['required_without:full_name', 'nullable', 'string', 'max:100'],
            'last_name' => ['required_without:full_name', 'nullable', 'string', 'max:100'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'employee_number' => ['nullable', 'string', 'max:50'],
            'role_id' => ['nullable', 'exists:roles,id'],
            'chamber_id' => ['nullable', 'exists:chambers,id'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        [$firstName, $lastName] = $this->splitName($payload['full_name'] ?? null, $payload['first_name'] ?? null, $payload['last_name'] ?? null);

        $user = User::create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $payload['email'],
            'phone' => $payload['phone'] ?? null,
            'employee_number' => $payload['employee_number'] ?? null,
            'role_id' => $payload['role_id'] ?? $this->resolveDefaultRoleId(),
            'chamber_id' => $payload['chamber_id'] ?? null,
            'password' => $payload['password'] ?? 'ChangeMe123!',
            'is_active' => true,
        ]);

        return response()->json(['data' => $user->load(['role', 'chamber'])], 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $payload = $request->validate([
            'first_name' => ['required_without:full_name', 'nullable', 'string', 'max:100'],
            'last_name' => ['required_without:full_name', 'nullable', 'string', 'max:100'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'employee_number' => ['nullable', 'string', 'max:50'],
            'role_id' => ['nullable', 'exists:roles,id'],
            'chamber_id' => ['nullable', 'exists:chambers,id'],
        ]);

        [$firstName, $lastName] = $this->splitName($payload['full_name'] ?? null, $payload['first_name'] ?? null, $payload['last_name'] ?? null);

        $user->update([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $payload['email'],
            'phone' => $payload['phone'] ?? null,
            'employee_number' => $payload['employee_number'] ?? null,
            'role_id' => $payload['role_id'] ?? $user->role_id,
            'chamber_id' => $payload['chamber_id'] ?? $user->chamber_id,
        ]);

        return response()->json(['data' => $user->fresh()->load(['role', 'chamber'])]);
    }

    public function deleteUser(User $user): JsonResponse
    {
        $user->delete();

        return response()->json(['message' => 'Supprimé']);
    }

    public function clerks(Request $request): JsonResponse
    {
        return $this->respondUserRoleCollection($request, ['registry', 'clerk']);
    }

    public function judges(Request $request): JsonResponse
    {
        return $this->respondUserRoleCollection($request, ['judge', 'president']);
    }

    public function claimants(Request $request): JsonResponse
    {
        return $this->respondPeopleByCategory($request, 'claimant');
    }

    public function defendants(Request $request): JsonResponse
    {
        return $this->respondPeopleByCategory($request, 'defendant');
    }

    public function lawyers(Request $request): JsonResponse
    {
        return $this->respondPeopleByCategory($request, 'lawyer');
    }

    public function storePerson(Request $request, string $category): JsonResponse
    {
        $payload = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $person = Person::create([
            'reference_category' => $category,
            'organization_name' => $payload['full_name'],
            'address' => $payload['address'] ?? null,
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'is_active' => true,
        ]);

        return response()->json(['data' => $this->transformPerson($person)], 201);
    }

    public function updatePerson(Request $request, Person $person): JsonResponse
    {
        $payload = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $person->update([
            'organization_name' => $payload['full_name'],
            'address' => $payload['address'] ?? null,
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
        ]);

        return response()->json(['data' => $this->transformPerson($person->fresh())]);
    }

    public function deletePerson(Person $person): JsonResponse
    {
        $person->delete();

        return response()->json(['message' => 'Supprimé']);
    }

    private function respondUserRoleCollection(Request $request, array $roleCodes): JsonResponse
    {
        $roleIds = Role::query()->whereIn('code', $roleCodes)->pluck('id');

        return $this->respondCollection(
            User::query()->with('chamber:id,name')->whereIn('role_id', $roleIds),
            $request,
            fn (User $user) => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'employee_number' => $user->employee_number,
                'current_chamber_name' => $user->current_chamber_name,
                'is_active' => $user->is_active ? 'Oui' : 'Non',
            ],
            ['first_name', 'last_name', 'email', 'phone']
        );
    }

    private function respondPeopleByCategory(Request $request, string $category): JsonResponse
    {
        return $this->respondCollection(
            Person::query()->where('reference_category', $category),
            $request,
            fn (Person $person) => $this->transformPerson($person),
            ['organization_name', 'first_name', 'last_name', 'email', 'phone', 'address']
        );
    }

    private function transformPerson(Person $person): array
    {
        return [
            'id' => $person->id,
            'full_name' => $person->full_name,
            'address' => $person->address,
            'email' => $person->email,
            'phone' => $person->phone,
        ];
    }

    private function respondCollection(Builder $query, Request $request, callable $transform, array $searchColumns): JsonResponse
    {
        if ($request->filled('search')) {
            $term = '%' . $request->string('search')->toString() . '%';

            $query->where(function ($nested) use ($searchColumns, $term) {
                foreach ($searchColumns as $index => $column) {
                    if ($index === 0) {
                        $nested->where($column, 'like', $term);
                    } else {
                        $nested->orWhere($column, 'like', $term);
                    }
                }
            });
        }

        $rows = $query
            ->orderBy('id', 'desc')
            ->paginate((int) $request->integer('per_page', 100))
            ->through($transform);

        return response()->json($rows);
    }

    private function splitName(?string $fullName, ?string $firstName, ?string $lastName): array
    {
        if (! empty($fullName)) {
            $parts = preg_split('/\s+/', trim($fullName), 2);
            return [$parts[0] ?? '', $parts[1] ?? '-'];
        }

        return [$firstName ?? '', $lastName ?? '-'];
    }

    private function resolveDefaultRoleId(): ?int
    {
        return Role::query()->where('code', 'registry')->value('id');
    }
}
