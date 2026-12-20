<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Notification;
use App\Models\Signalement;
use App\Models\StatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SignalementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Signalement::with(['category', 'service', 'attachments'])->latest();

        if ($user->hasRole('technical_agent')) {
            $query->whereHas('assignments', fn ($assignment) => $assignment
                ->where('agent_id', $user->id)
                ->where('status', 'active'));
        } elseif (! $user->hasRole('admin', 'manager')) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return $query->paginate(15);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:180',
            'description' => 'required|string',
            'location' => 'nullable|string|max:255',
            'photos' => 'sometimes|array|max:5',
            'photos.*' => 'file|image|max:5120',
        ]);

        $signalement = DB::transaction(function () use ($request, $data) {
            $signalement = Signalement::create([
                'reference' => 'CC-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'user_id' => $request->user()->id,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'] ?? null,
                'status' => 'pending',
                'priority' => 'normal',
            ]);

            StatusHistory::create([
                'signalement_id' => $signalement->id,
                'changed_by' => $request->user()->id,
                'old_status' => null,
                'new_status' => 'pending',
                'comment' => 'Création du signalement.',
                'created_at' => now(),
            ]);

            foreach ($request->file('photos', []) as $file) {
                $path = $file->store('signalements', 'public');
                Attachment::create([
                    'signalement_id' => $signalement->id,
                    'uploaded_by' => $request->user()->id,
                    'disk' => 'public',
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                ]);
            }

            return $signalement;
        });

        return response()->json($signalement->load('category', 'attachments'), 201);
    }

    public function close(Request $request, Signalement $signalement)
    {
        abort_unless($signalement->user_id === $request->user()->id, 403,
            'Seul le demandeur peut confirmer la clôture.');
        abort_unless($signalement->status === 'resolved', 409,
            'Le signalement doit être résolu avant sa clôture.');

        DB::transaction(function () use ($request, $signalement) {
            $signalement->update(['status' => 'closed', 'closed_at' => now()]);
            StatusHistory::create([
                'signalement_id' => $signalement->id,
                'changed_by' => $request->user()->id,
                'old_status' => 'resolved',
                'new_status' => 'closed',
                'comment' => 'Clôture confirmée par le demandeur.',
                'created_at' => now(),
            ]);
        });

        return response()->json($signalement->fresh()->load('category', 'service'));
    }

    public function show(Request $request, Signalement $signalement)
    {
        $user = $request->user();
        $allowed = $signalement->user_id === $user->id
            || $user->hasRole('admin', 'manager')
            || ($user->hasRole('technical_agent') && $signalement->assignments()
                ->where('agent_id', $user->id)->where('status', 'active')->exists());

        abort_unless($allowed, 403, 'Vous ne pouvez pas consulter ce signalement.');

        return $signalement->load([
            'user', 'category', 'service', 'attachments',
            'assignments.agent', 'interventions.agent', 'statusHistories.actor',
        ]);
    }
}
