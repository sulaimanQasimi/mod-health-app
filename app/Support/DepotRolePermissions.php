<?php

namespace App\Support;

class DepotRolePermissions
{
    public const ACTION_VIEW = 'view';

    public const ACTION_CREATE = 'create';

    public const ACTION_UPDATE = 'update';

    public const ACTION_DELETE = 'delete';

    public const ACTION_REPORT_EXPORT = 'report.export';

    public const ACTION_TRANSACTION_VIEW = 'transaction.view';

    public const ACTION_TRANSACTION_CREATE = 'transaction.create';

    public const ACTION_REQUEST_CREATE = 'request.create';

    public const ACTION_REQUEST_APPROVE = 'request.approve';

    public const ACTION_REQUEST_FULFILL = 'request.fulfill';

    public const ACTION_MOVEMENT_DEPOT_TO_PHARMACY = 'movement.depot_to_pharmacy';

    public const ACTION_MOVEMENT_DEPOT_TO_DEPOT = 'movement.depot_to_depot';

    /**
     * Spatie permissions that grant global depot menu/access.
     *
     * @var list<string>
     */
    public const SPATIE_PERMISSIONS = [
        'Depot.Show',
        'Depot.Create',
        'Depot.Edit',
        'Depot.Delete',
        'Depot.Report-export',
        'Depot.Transaction-show',
        'Depot.Transaction-create',
        'Depot.Request-create',
        'Depot.Request-approve',
        'Depot.Request-fulfill',
        'Depot.Transfer-to-pharmacy',
        'Depot.Transfer-to-depot',
    ];

    /**
     * Depot manager (admin): view depot data and export reports only.
     *
     * @var array<string, list<string>>
     */
    public const ROLE_PERMISSIONS = [
        'manager' => [
            self::ACTION_VIEW,
            self::ACTION_REPORT_EXPORT,
        ],
        'staff' => [
            self::ACTION_VIEW,
            self::ACTION_TRANSACTION_VIEW,
            self::ACTION_TRANSACTION_CREATE,
            self::ACTION_REQUEST_CREATE,
            self::ACTION_REQUEST_APPROVE,
            self::ACTION_REQUEST_FULFILL,
            self::ACTION_MOVEMENT_DEPOT_TO_PHARMACY,
            self::ACTION_MOVEMENT_DEPOT_TO_DEPOT,
        ],
        'procurement' => [
            self::ACTION_VIEW,
            self::ACTION_TRANSACTION_VIEW,
            self::ACTION_TRANSACTION_CREATE,
            self::ACTION_REQUEST_CREATE,
            self::ACTION_REQUEST_FULFILL,
            self::ACTION_MOVEMENT_DEPOT_TO_PHARMACY,
            self::ACTION_MOVEMENT_DEPOT_TO_DEPOT,
        ],
        'viewer' => [
            self::ACTION_VIEW,
            self::ACTION_TRANSACTION_VIEW,
        ],
    ];

    public static function permissionToAction(string $permission): string
    {
        return match ($permission) {
            'Depot.Show', 'Depot.Show' => self::ACTION_VIEW,
            'Depot.Create', 'Depot.Create' => self::ACTION_CREATE,
            'Depot.Edit', 'Depot.Edit' => self::ACTION_UPDATE,
            'Depot.Delete', 'Depot.Delete' => self::ACTION_DELETE,
            'Depot.Report-export', 'Depot.Report-export' => self::ACTION_REPORT_EXPORT,
            'Depot.Transaction-show', 'Depot.Transaction-show' => self::ACTION_TRANSACTION_VIEW,
            'Depot.Transaction-create', 'Depot.Transaction-create' => self::ACTION_TRANSACTION_CREATE,
            'Depot.Request-create', 'Depot.Request-create' => self::ACTION_REQUEST_CREATE,
            'Depot.Request-approve', 'Depot.Request-approve' => self::ACTION_REQUEST_APPROVE,
            'Depot.Request-fulfill', 'Depot.Request-fulfill' => self::ACTION_REQUEST_FULFILL,
            'Depot.Transfer-to-pharmacy', 'Depot.Transfer-to-pharmacy' => self::ACTION_MOVEMENT_DEPOT_TO_PHARMACY,
            'Depot.Transfer-to-depot', 'Depot.Transfer-to-depot' => self::ACTION_MOVEMENT_DEPOT_TO_DEPOT,
            default => str_starts_with($permission, 'Depot.')
                ? substr($permission, strlen('Depot.'))
                : (str_starts_with($permission, 'depot.')
                    ? substr($permission, strlen('depot.'))
                    : $permission),
        };
    }

    public static function actionToPermission(string $action): string
    {
        return match ($action) {
            self::ACTION_VIEW => 'Depot.Show',
            self::ACTION_CREATE => 'Depot.Create',
            self::ACTION_UPDATE => 'Depot.Edit',
            self::ACTION_DELETE => 'Depot.Delete',
            self::ACTION_REPORT_EXPORT => 'Depot.Report-export',
            self::ACTION_TRANSACTION_VIEW => 'Depot.Transaction-show',
            self::ACTION_TRANSACTION_CREATE => 'Depot.Transaction-create',
            self::ACTION_REQUEST_CREATE => 'Depot.Request-create',
            self::ACTION_REQUEST_APPROVE => 'Depot.Request-approve',
            self::ACTION_REQUEST_FULFILL => 'Depot.Request-fulfill',
            self::ACTION_MOVEMENT_DEPOT_TO_PHARMACY => 'Depot.Transfer-to-pharmacy',
            self::ACTION_MOVEMENT_DEPOT_TO_DEPOT => 'Depot.Transfer-to-depot',
            default => str_starts_with($action, 'Depot.') ? $action : 'Depot.'.$action,
        };
    }

    /**
     * @return list<string>
     */
    public static function actionsForRole(?string $role): array
    {
        if (! $role) {
            return [];
        }

        return self::ROLE_PERMISSIONS[$role] ?? [];
    }

    public static function roleCan(?string $role, string $action): bool
    {
        return in_array($action, self::actionsForRole($role), true);
    }
}
