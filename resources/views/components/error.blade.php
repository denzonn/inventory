@props(['name'])
@error($name)
    <span class="font-body text-body-sm text-status-rejected">{{ $message }}</span>
@enderror
