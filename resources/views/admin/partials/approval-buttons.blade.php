<div class="d-inline-flex gap-1">
    <form method="POST" action="{{ route('admin.clients.approve', $person) }}">
        @csrf
        <button class="btn btn-sm btn-success d-inline-flex align-items-center gap-1"><i data-lucide="check"></i> Approve</button>
    </form>
    <form method="POST" action="{{ route('admin.clients.reject', $person) }}" onsubmit="return confirm('Reject this sign-up?');">
        @csrf
        <button class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"><i data-lucide="x"></i> Reject</button>
    </form>
</div>
