@props(['colspan'])
<tr>
    <td colspan="{{ $colspan }}" class="px-4 py-8 text-center font-body text-body-sm text-muted">{{ $slot->isEmpty() ? 'Belum ada data.' : $slot }}</td>
</tr>
