@if ($pendingUsers->isNotEmpty())
<div class="card panel border-warning mb-3" id="pending-signups">
    <div class="card-body pb-0">
        <h2 class="h6 fw-semibold d-flex align-items-center gap-2"><i data-lucide="user-check"></i> Pending sign-ups <span class="badge text-bg-warning">{{ $pendingUsers->count() }}</span></h2>
        <p class="small text-secondary mb-2">These people created an account and are waiting for your approval. They cannot log in until you approve them.</p>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <tbody>
                @foreach ($pendingUsers as $person)
                    <tr>
                        <td><div class="fw-semibold">{{ $person->name }}</div><div class="small text-secondary">{{ $person->email }}</div></td>
                        <td class="small text-secondary text-nowrap">{{ $person->created_at?->diffForHumans() }}</td>
                        <td class="text-end">@include('admin.partials.approval-buttons', ['person' => $person])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
