<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Notification;
use App\Models\Signalement;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminSignalementController extends Controller
{
    public function updateQualification(Request $request, Signalement $signalement)
    {
        abort_unless(in_array($signalement->status, ['pending', 'to_qualify', 'validated'], true), 409,
            'Ce signalement ne peut plus être qualifié dans son état actuel.');

        $data = $request->validate([
            'priority' => 'required|in:low,normal,high,urgent',
            'status' => 'required|in:to_qualify,validated,rejected',
            'comment' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($request, $signalement, $data) {
            $oldStatus = $signalement->status;
            $signalement->update([
                'priority' => $data['priority'],
                'status' => $data['status'],
                'validated_by' => $request->user()->id,
                'validated_at' => $data['status'] === 'validated' ? now() : null,
            ]);

            StatusHistory::create([
                'signalement_id' => $signalement->id,
                'changed_by' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $data['status'],
                'comment' => $data['comment'] ?? null,
                'created_at' => now(),
            ]);

            Notification::create([
                'user_id' => $signalement->user_id,
                'signalement_id' => $signalement->id,
                'title' => 'Mise à jour du signalement',
                'message' => 'Votre signalement '.$signalement->reference.' est maintenant : '.$data['status'].'.',
                'type' => 'status',
            ]);
        });

        return $signalement->fresh()->load('category', 'service');
    }

    public function assign(Request $request, Signalement $signalement)
    {
        abort_unless(in_array($signalement->status, ['validated', 'to_qualify', 'assigned'], true), 409,
            'Le signalement doit être validé avant son affectation.');

        $data = $request->validate([
            'service_id' => 'nullable|exists:services,id',
            'agent_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string|max:2000',
        ]);

        if (empty($data['service_id']) && empty($data['agent_id'])) {
            return response()->json(['message' => 'Choisissez un service ou un agent.'], 422);
        }

        if (! empty($data['agent_id'])) {
            $agent = User::with('role')->findOrFail($data['agent_id']);
            abort_unless($agent->hasRole('technical_agent') && $agent->is_active, 422,
                'L’utilisateur choisi n’est pas un agent technique actif.');
        }

        $assignment = DB::transaction(function () use ($request, $signalement, $data) {
            // Close a previous active assignment to avoid multiple current owners.
            Assignment::where('signalement_id', $signalement->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            $assignment = Assignment::create([
                'signalement_id' => $signalement->id,
                'service_id' => $data['service_id'] ?? $signalement->service_id,
                'agent_id' => $data['agent_id'] ?? null,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
            ]);

            $oldStatus = $signalement->status;
            $signalement->update([
                'service_id' => $data['service_id'] ?? $signalement->service_id,
                'status' => 'assigned',
            ]);

            StatusHistory::create([
                'signalement_id' => $signalement->id,
                'changed_by' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => 'assigned',
                'comment' => 'Signalement affecté.',
                'created_at' => now(),
            ]);

            Notification::create([
                'user_id' => $signalement->user_id,
                'signalement_id' => $signalement->id,
                'title' => 'Signalement affecté',
                'message' => 'Votre demande a été affectée au service concerné.',
                'type' => 'assignment',
            ]);

            if (! empty($data['agent_id'])) {
                Notification::create([
                    'user_id' => $data['agent_id'],
                    'signalement_id' => $signalement->id,
                    'title' => 'Nouvelle affectation',
                    'message' => 'Un signalement vous a été affecté.',
                    'type' => 'assignment',
                ]);
            }

            return $assignment;
        });

        return response()->json($assignment->load('service', 'agent'), 201);
    }
}
