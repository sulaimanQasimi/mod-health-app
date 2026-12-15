<?php

namespace App\Models;

use App\Support\DepotRolePermissions;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Wirechat\Wirechat\Contracts\WirechatUser;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Traits\InteractsWithWirechat;

class User extends Authenticatable implements WirechatUser
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, InteractsWithWirechat;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'last_name',
        'email',
        'password',
        'status',
        'avatar',
        'department_id',
        'is_doctor',
        'finance_counter_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'recipients' => 'array',
        'is_doctor' => 'boolean',
    ];

    public function branch()
    {
        return $this->hasOne(Branch::class, 'id', 'branch_id');
    }

    /**
     * Branch used for scoping when users no longer pick a branch directly.
     */
    public function resolveBranchId(): ?int
    {
        if (! empty($this->attributes['branch_id'])) {
            return (int) $this->attributes['branch_id'];
        }

        if ($this->department_id) {
            $branchId = Department::query()->whereKey($this->department_id)->value('branch_id');

            return $branchId ? (int) $branchId : null;
        }

        return null;
    }

    public function financeCounter()
    {
        return $this->belongsTo(FinanceCounter::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function patients()
    {
        return $this->hasMany(Patient::class);
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class, 'department_id', 'id');
    }

    public function anesthesias()
    {
        return $this->hasMany(Anesthesia::class, 'doctor_id', 'id');
    }

    public function consultation_comments()
    {
        return $this->hasMany(ConsultationComment::class, 'doctor_id', 'id');
    }

    public function hospitalizations()
    {
        return $this->hasMany(Hospitalization::class, 'doctor_id', 'id');
    }

    public function i_c_u_s()
    {
        return $this->hasMany(ICU::class, 'doctor_id', 'id');
    }

    public function labs()
    {
        return $this->hasMany(LabItem::class, 'doctor_id', 'id');
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class, 'doctor_id', 'id');
    }

    public function visits()
    {
        return $this->hasMany(Visit::class, 'doctor_id', 'id');
    }

    // Many-to-many relationship with pharmacies
    public function pharmacies()
    {
        return $this->belongsToMany(Pharmacy::class, 'pharmacy_users', 'user_id', 'pharmacy_id')
                    ->withPivot(['role', 'permissions', 'is_active', 'joined_at'])
                    ->withTimestamps();
    }

    // Get active pharmacies for this user
    public function activePharmacies()
    {
        return $this->pharmacies()->wherePivot('is_active', true);
    }

    public function depots()
    {
        return $this->belongsToMany(Depot::class, 'depot_users', 'user_id', 'depot_id')
                    ->withPivot(['role', 'permissions', 'is_active', 'joined_at'])
                    ->withTimestamps();
    }

    public function activeDepots()
    {
        return $this->depots()->wherePivot('is_active', true);
    }

    public function hasDepotAccess(int $depotId): bool
    {
        return $this->depots()
            ->where('depots.id', $depotId)
            ->wherePivot('is_active', true)
            ->exists();
    }

    public function getDepotRole(int $depotId): ?string
    {
        $depot = $this->depots()
            ->where('depots.id', $depotId)
            ->wherePivot('is_active', true)
            ->first();

        return $depot?->pivot?->role;
    }

    /**
     * Whether the clinical show pages should render the prescription section.
     * Accepts menu access or any prescription action permission (e.g. اضافه نمودن نسخه).
     */
    public function canUsePrescriptionSection(): bool
    {
        return $this->can('Prescription.Show')
            || $this->can('Prescription.Create')
            || $this->can('Prescription.Edit')
            || $this->can('Prescription.Edit')
            || $this->can('Prescription.Show');
    }

    public function canPerformDepotAction(int $depotId, string $action): bool
    {
        if ($this->hasSpatieDepotPermission($action)) {
            return true;
        }

        $role = $this->getDepotRole($depotId);

        return DepotRolePermissions::roleCan($role, $action);
    }

    public function canPerformDepotActionOnAny(string $action): bool
    {
        if ($this->hasSpatieDepotPermission($action)) {
            return true;
        }

        foreach ($this->activeDepots as $depot) {
            if (DepotRolePermissions::roleCan($depot->pivot->role, $action)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Spatie role permissions grant the same global depot access as legacy Blade routes.
     */
    public function hasSpatieDepotPermission(string $action): bool
    {
        return $this->can(DepotRolePermissions::actionToPermission($action));
    }

    public function hasAnySpatieDepotPermission(): bool
    {
        foreach (DepotRolePermissions::SPATIE_PERMISSIONS as $permission) {
            if ($this->can($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<int>
     */
    public function allowedDepotIdsForAction(string $action): array
    {
        if ($this->hasSpatieDepotPermission($action) || $this->hasSpatieDepotPermission(DepotRolePermissions::ACTION_VIEW)) {
            return Depot::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return $this->activeDepots
            ->filter(fn ($depot) => DepotRolePermissions::roleCan($depot->pivot->role, $action))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    // Get pharmacies where user is manager
    public function managedPharmacies()
    {
        return $this->pharmacies()->wherePivot('role', 'manager');
    }

    // Check if user has access to a specific pharmacy
    public function hasPharmacyAccess($pharmacyId)
    {
        return $this->pharmacies()->where('pharmacy_id', $pharmacyId)->wherePivot('is_active', true)->exists();
    }

    // Get user's role in a specific pharmacy
    public function getPharmacyRole($pharmacyId)
    {
        $pharmacy = $this->pharmacies()->where('pharmacy_id', $pharmacyId)->wherePivot('is_active', true)->first();
        return $pharmacy ? $pharmacy->pivot->role : null;
    }

    /**
     * Check if user has at least one active pharmacy with one of the given roles.
     *
     * @param  array<string>|string  $roles
     */
    public function hasActivePharmacyRole(array|string $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];
        $roles = array_values(array_filter(array_map('trim', $roles)));

        if (empty($roles)) {
            return false;
        }

        return $this->pharmacies()
            ->wherePivot('is_active', true)
            ->wherePivotIn('role', $roles)
            ->exists();
    }

    // Legacy method for backward compatibility (returns first active pharmacy)
    public function pharmacy()
    {
        return $this->activePharmacies();
    }

    public function physiotherapyProcedures()
    {
        return $this->hasManyThrough(
            PhysiotherapyProcedure::class,
            Doctor::class,
            'user_id',
            'doctor_id',
            'id',
            'id'
        );
    }

    public function nurse()
    {
        return $this->hasOne(Nurse::class);
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function pharmacyFulfillments()
    {
        return $this->hasMany(PharmacyFulfillment::class);
    }

    public function laboratoryDepartmentId(): ?int
    {
        if ($this->department_id) {
            return (int) $this->department_id;
        }

        if (! empty($this->attributes['section_id'])) {
        if (! empty($this->attributes['section_id'])) {
            if ($this->relationLoaded('section')) {
                return $this->section?->department_id ? (int) $this->section->department_id : null;
            }

            return $this->section()->value('department_id');
        }

        return null;
    }

        return null;
    }

    public function canAccessWirechatPanel(Panel $panel): bool
    {
        return true;
    }

    public function canCreateChats(): bool
    {
        return true;
    }

    public function canCreateGroups(): bool
    {
        return true;
    }

    public function getDisplayNameAttribute(): ?string
    {
        $fullName = trim("{$this->name} {$this->last_name}");

        return $fullName !== '' ? $fullName : ($this->name ?? 'User');
    }

    public function getWirechatAvatarUrlAttribute(): ?string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }

        return asset('assets/img/avatars/1.png');
    }
}
