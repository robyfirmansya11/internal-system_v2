@if ($record->lampiran_surat)
    <div class="space-y-4">
        <iframe
            src="{{ route('private.register-letter-attachment', $record) }}"
            width="100%"
            height="500px"
            class="rounded-lg border">
        </iframe>

        <a href="{{ route('private.register-letter-attachment', $record) }}"
           target="_blank" rel="noopener noreferrer"
           class="text-primary-600 underline">
            Open in New Tab
        </a>
    </div>
@else
    <p>No attachment available.</p>
@endif
