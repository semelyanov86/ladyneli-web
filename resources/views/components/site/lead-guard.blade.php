@props ([
    'idPrefix' => 'lead',
])

@csrf
<input type="hidden" name="form_started_at" value="{{ now()->timestamp }}" data-form-started-at />
<div class="ln-hp" aria-hidden="true">
    <label for="{{ $idPrefix }}-website-url">Website</label>
    <input
        id="{{ $idPrefix }}-website-url"
        type="text"
        name="website_url"
        value=""
        tabindex="-1"
        autocomplete="off"
    />
</div>
