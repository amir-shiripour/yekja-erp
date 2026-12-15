<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('treatment-plan.{id}', function ($user, $id) {
    if (!$user) {
        return false;
    }

    if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'superadmin', 'admin'])) {
        return true;
    }

    $plan = class_exists(\Modules\Booking\App\Models\TreatmentPlan::class)
        ? \Modules\Booking\App\Models\TreatmentPlan::find($id)
        : null;

    if (!$plan) {
        return false;
    }

    if ((int) $plan->user_id === (int) $user->id) {
        return true;
    }

    if (method_exists($user, 'canAny') && $user->canAny([
        'booking.cure.view',
        'booking.cure.view.all',
        'booking.cure.view.own',
        'booking.cure.view.assigned',
        'booking.cure.manage',
    ])) {
        return true;
    }

    if (!empty($plan->client_id) && class_exists(\Modules\Clients\Entities\Client::class)) {
        $client = \Modules\Clients\Entities\Client::find($plan->client_id);
        if ($client && method_exists($client, 'isVisibleFor') && $client->isVisibleFor($user)) {
            return true;
        }
    }

    return false;
});

Broadcast::channel('client.{id}', function ($user, $id) {
    if (!$user) {
        return false;
    }

    if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'superadmin', 'admin'])) {
        return true;
    }

    $client = class_exists(\Modules\Clients\Entities\Client::class)
        ? \Modules\Clients\Entities\Client::find($id)
        : null;

    if (!$client) {
        return false;
    }

    if ((int) $client->created_by === (int) $user->id) {
        return true;
    }

    if (method_exists($client, 'isVisibleFor') && $client->isVisibleFor($user)) {
        return true;
    }

    return method_exists($user, 'can') && $user->canAny([
        'workflows.view',
        'workflows.edit',
        'workflows.manage',
        'booking.cure.view',
        'booking.cure.view.all',
        'booking.cure.manage',
    ]);
});

Broadcast::channel('workflow.{id}', function ($user, $id) {
    if (!$user) {
        return false;
    }

    if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'superadmin', 'admin'])) {
        return true;
    }

    $instance = class_exists(\Modules\Workflows\Entities\WorkflowInstance::class)
        ? \Modules\Workflows\Entities\WorkflowInstance::find($id)
        : null;

    if (!$instance) {
        return false;
    }

    if ((int) ($instance->created_by ?? 0) === (int) $user->id) {
        return true;
    }

    if ($instance->logs()->where('user_id', $user->id)->exists()) {
        return true;
    }

    if ($instance->related_type === 'CLIENT' && class_exists(\Modules\Clients\Entities\Client::class)) {
        $client = \Modules\Clients\Entities\Client::find($instance->related_id);
        if ($client && (
            (int) $client->created_by === (int) $user->id
            || (method_exists($client, 'isVisibleFor') && $client->isVisibleFor($user))
        )) {
            return true;
        }
    }

    return method_exists($user, 'can') && $user->canAny([
        'workflows.view',
        'workflows.edit',
        'workflows.manage',
    ]);
});

Broadcast::channel('booking.appointments.{tenantId}', function ($user, $tenantId) {
    if (!$user) {
        return false;
    }

    if ((int) ($user->tenant_id ?? 0) === (int) $tenantId) {
        return true;
    }

    if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'superadmin'])) {
        return true;
    }

    $tenant = Tenant::find($tenantId);

    return $tenant && (int) ($tenant->subAccount?->user_id) === (int) $user->id;
});

Broadcast::channel('project.{projectId}', function ($user, $projectId) {
    if ($user->hasAnyRole(['super-admin', 'superadmin'])) {
        return true;
    }

    $project = \Modules\Projects\App\Http\Models\Project::find($projectId);
    if (!$project) {
        return false;
    }

    if ($project->created_by === $user->id || $project->isManager($user->id)) {
        return true;
    }

    return $project->userHasPermission($user->id, 'projects.view');
});

Broadcast::channel('tenants.{tenantId}', function ($user, $tenantId) {
    $tenant = Tenant::find($tenantId);
    if (!$tenant) {
        return false;
    }
    return (int) $user->tenant_id === (int) $tenant->id
        || (int) ($tenant->subAccount?->user_id) === (int) $user->id
        || (int) $tenant->reseller_id === (int) ($user->reseller_id ?? 0)
        || (method_exists($user, 'hasRole') && $user->hasRole('super-admin'));
});
