{{-- Satu level di step builder. $n = nomor level, $value = "role:{id}" | "user:{id}". --}}
<li draggable="true" data-level-item class="step-item flex items-center justify-between gap-2 p-2.5 rounded border border-outline bg-surface-container-low cursor-grab">
    <div class="flex items-center gap-2 min-w-0 flex-1">
        <span class="material-symbols-outlined icon-18 text-muted shrink-0" aria-hidden="true">drag_indicator</span>
        <div class="flex flex-col gap-1 min-w-0 flex-1">
            <span class="step-label font-label text-label-md text-on-surface">Level {{ $n }}</span>
            <select name="steps[]" aria-label="Approver level" class="w-full rounded border border-outline bg-surface px-2 py-1 font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                <optgroup label="Role (otomatis sesuai cabang dokumen)">
                    @foreach ($roles as $role)
                        <option value="role:{{ $role->id }}" @selected($value === "role:{$role->id}")>Role {{ \App\Models\Approval::roleLabel($role->name) }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="User tertentu">
                    @foreach ($users as $u)
                        <option value="user:{{ $u->id }}" @selected($value === "user:{$u->id}")>User {{ $u->name }}</option>
                    @endforeach
                </optgroup>
            </select>
        </div>
    </div>
    <button type="button" aria-label="Hapus level" class="remove-level-btn inline-flex items-center justify-center w-7 h-7 rounded text-muted hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change shrink-0">
        <span class="material-symbols-outlined icon-16" aria-hidden="true">delete</span>
    </button>
</li>
