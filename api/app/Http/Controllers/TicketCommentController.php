<?php

namespace App\Http\Controllers;

use App\Domains\Support\Ticket;
use App\Domains\Support\TicketAttachment;
use App\Domains\Support\TicketComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TicketCommentController extends Controller
{
    public function index(Request $request, $ticketId)
    {
        $ticket = Ticket::findOrFail($ticketId);

        if (! $request->user()->hasRole(['Soporte', 'Admin']) && $ticket->user_id != $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $comments = TicketComment::with(['user', 'attachments'])
            ->where('ticket_id', $ticketId);

        // Si no es soporte/admin, solo ve comentarios públicos
        if (! $request->user()->hasRole(['Soporte', 'Admin'])) {
            $comments->where('is_internal', false);
        }

        return response()->json($comments->orderBy('created_at', 'asc')->get());
    }

    public function store(Request $request, $ticketId = null)
    {
        $resolvedTicketId = $ticketId ?? $request->input('ticket_id');
        $request->merge(['ticket_id' => $resolvedTicketId]);

        $maxKb = (int) config('helpdesk.max_attachment_kb', 25600);

        $request->validate([
            'ticket_id' => 'required|exists:tickets,id',
            'description' => 'required_without:files|nullable|string',
            'is_internal' => 'boolean',
            'files' => 'nullable|array|max:10',
            'files.*' => "file|max:{$maxKb}|mimes:jpg,jpeg,png,gif,webp,mp4,webm,mov,pdf,doc,docx,xls,xlsx,txt,zip",
        ]);

        $ticket = Ticket::findOrFail($request->ticket_id);

        // Si el usuario no tiene permisos de admin/soporte, verificar que el ticket es suyo
        if (! $request->user()->hasRole(['Soporte', 'Admin']) && $ticket->user_id != $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Validar si el usuario puede añadir un comentario interno (solo soporte/admin)
        $isInternal = filter_var($request->input('is_internal', false), FILTER_VALIDATE_BOOLEAN);
        if ($isInternal && ! $request->user()->hasRole(['Soporte', 'Admin'])) {
            $isInternal = false;
        }

        $description = trim((string) $request->input('description', ''));
        if ($description === '' && $request->hasFile('files')) {
            $description = 'Archivo adjunto';
        }

        $comment = TicketComment::create([
            'tenant_id' => $request->user()->tenant_id,
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'description' => strip_tags($description, '<p><br><b><strong><i><em><ul><ol><li><a><code>'),
            'is_internal' => $isInternal,
        ]);

        if ($request->hasFile('files')) {
            $directory = "tenants/{$request->user()->tenant_id}/tickets/{$ticket->id}";
            foreach ($request->file('files') as $file) {
                $path = Storage::disk('public')->putFile($directory, $file);
                TicketAttachment::create([
                    'ticket_id' => $ticket->id,
                    'ticket_comment_id' => $comment->id,
                    'user_id' => $request->user()->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize() ?? 0,
                ]);
            }
        }

        return response()->json($comment->load(['user', 'attachments']), 201);
    }
}
