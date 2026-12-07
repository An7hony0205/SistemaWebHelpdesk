<?php

namespace App\Http\Controllers;

use App\Domains\Administration\Status;
use App\Domains\Support\Ticket;
use App\Domains\Support\UseCases\AssignTicketUseCase;
use App\Domains\Support\UseCases\CreateTicketUseCase;
use App\DTOs\TicketCreateDTO;
use App\Events\TicketReopened;
use App\Events\TicketResolved;
use App\Events\TicketStatusUpdated;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Spatie\Activitylog\Models\Activity;

class TicketController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CreateTicketUseCase $createTicketUseCase,
        private AssignTicketUseCase $assignTicketUseCase
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Ticket::class);
        $user = $request->user();

        $query = Ticket::with(['category', 'status', 'priority', 'user', 'assignedUser', 'tags']);

        if (! $user->hasRole(['Soporte', 'Admin'])) {
            $query->where('user_id', $user->id);
        }

        // Filtros avanzados básicos
        if ($request->has('status_id')) {
            $query->where('status_id', $request->status_id);
        }
        if ($request->has('priority_id')) {
            $query->where('priority_id', $request->priority_id);
        }
        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $this->authorize('create', Ticket::class);

        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'priority_id' => 'nullable|exists:priorities,id',
        ]);

        $dto = TicketCreateDTO::fromRequest($request->all(), $request->user()->id);
        $ticket = $this->createTicketUseCase->execute($dto);

        return response()->json($ticket->load(['category', 'status', 'priority', 'user', 'assignedUser', 'tags']), 201);
    }

    public function show(Request $request, $id)
    {
        $ticket = Ticket::with(['category', 'status', 'priority', 'user', 'comments.user', 'comments.attachments', 'assignedUser', 'tags', 'attachments', 'sla.policy'])->findOrFail($id);
        $this->authorize('view', $ticket);

        return response()->json($ticket->load(['category', 'status', 'priority', 'user', 'assignedUser', 'tags']));
    }

    public function update(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);
        $this->authorize('update', $ticket);

        $oldStatusId = $ticket->status_id;

        $ticket->update([
            'status_id' => $request->input('status_id', $ticket->status_id),
            'priority_id' => $request->input('priority_id', $ticket->priority_id),
        ]);

        if ($ticket->wasChanged('status_id')) {
            $newStatus = Status::find($ticket->status_id);
            if ($newStatus) {
                // Notificar cambio de estado para posibles pausas/reanudaciones de SLA
                Event::dispatch(new TicketStatusUpdated($ticket, $newStatus->name));

                if (in_array($newStatus->name, ['Resuelto', 'Cerrado'])) {
                    Event::dispatch(new TicketResolved($ticket));
                } elseif ($newStatus->name === 'Abierto' && $oldStatusId != $ticket->status_id) {
                    Event::dispatch(new TicketReopened($ticket));
                }
            }
        }

        if ($request->has('assigned_to') && $request->user()->hasRole(['Soporte', 'Admin'])) {
            $this->assignTicketUseCase->execute($ticket, $request->assigned_to);
        }

        return response()->json($ticket->load(['category', 'status', 'priority', 'user', 'assignedUser', 'tags']));
    }

    public function activities(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);
        $this->authorize('view', $ticket);

        // Fetch activity logs using Spatie Activitylog
        $activities = Activity::forSubject($ticket)
            ->with('causer')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($activities);
    }

    public function reopen(Request $request, $id)
    {
        $ticket = Ticket::with('status')->findOrFail($id);
        $this->authorize('view', $ticket);

        $user = $request->user();
        if (! $user->hasRole(['Soporte', 'Admin']) && $ticket->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (! in_array($ticket->status?->name, ['Cerrado', 'Resuelto'], true)) {
            return response()->json(['message' => 'Solo se pueden reabrir tickets cerrados o resueltos.'], 422);
        }

        $openStatus = Status::where('name', 'Abierto')->firstOrFail();
        $ticket->update(['status_id' => $openStatus->id]);

        Event::dispatch(new TicketStatusUpdated($ticket, 'Abierto'));
        Event::dispatch(new TicketReopened($ticket));

        return response()->json($ticket->load(['category', 'status', 'priority', 'user', 'comments.user', 'comments.attachments', 'assignedUser', 'tags']));
    }

    public function rate(Request $request, $id)
    {
        $ticket = Ticket::with('status')->findOrFail($id);
        $this->authorize('view', $ticket);

        if ($ticket->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Solo el creador del ticket puede calificar la atención.'], 403);
        }

        if (! in_array($ticket->status?->name, ['Cerrado', 'Resuelto'], true)) {
            return response()->json(['message' => 'Solo puedes calificar tickets cerrados o resueltos.'], 422);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        $ticket->update([
            'satisfaction_rating' => $validated['rating'],
            'satisfaction_comment' => $validated['comment'] ?? null,
        ]);

        return response()->json($ticket->load(['category', 'status', 'priority', 'user', 'assignedUser']));
    }

    public function markRead(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);
        $this->authorize('view', $ticket);

        DB::table('ticket_reads')->updateOrInsert(
            ['user_id' => $request->user()->id, 'ticket_id' => $ticket->id],
            ['tenant_id' => $request->user()->tenant_id, 'last_read_at' => now()]
        );

        return response()->json(['ok' => true]);
    }

    public function alerts(Request $request)
    {
        $user = $request->user();
        $isAgent = $user->hasRole(['Soporte', 'Admin']);

        $reads = DB::table('ticket_reads')
            ->where('user_id', $user->id)
            ->pluck('last_read_at', 'ticket_id');

        $query = Ticket::with(['status', 'user', 'comments' => function ($q) use ($isAgent) {
            if (! $isAgent) {
                $q->where('is_internal', false);
            }
            $q->orderBy('created_at', 'desc');
        }])->orderBy('updated_at', 'desc');

        if (! $isAgent) {
            $query->where('user_id', $user->id);
        }

        $tickets = $query->limit(30)->get();
        $items = [];

        foreach ($tickets as $ticket) {
            $lastRead = $reads->get($ticket->id);
            $lastReadTs = $lastRead ? strtotime($lastRead) : 0;

            $latestOtherComment = $ticket->comments->first(fn ($c) => $c->user_id !== $user->id);

            if ($latestOtherComment && strtotime($latestOtherComment->created_at) > $lastReadTs) {
                $items[] = [
                    'ticket_id' => $ticket->id,
                    'title' => $ticket->title,
                    'type' => 'comment',
                    'message' => 'Nuevo mensaje en #' . $ticket->id,
                    'created_at' => $latestOtherComment->created_at,
                ];
            } elseif ($isAgent && $ticket->user_id !== $user->id && $ticket->status?->name === 'Abierto' && strtotime($ticket->created_at) > $lastReadTs) {
                $items[] = [
                    'ticket_id' => $ticket->id,
                    'title' => $ticket->title,
                    'type' => 'new_ticket',
                    'message' => 'Ticket nuevo #' . $ticket->id . ' de ' . ($ticket->user?->name ?? 'Usuario'),
                    'created_at' => $ticket->created_at,
                ];
            }
        }

        return response()->json([
            'unread_count' => count($items),
            'items' => array_slice($items, 0, 15),
        ]);
    }
}
