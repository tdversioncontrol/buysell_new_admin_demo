@extends('layouts.main')

@section('title')
    {{ __('Edit Language') }}
@endsection

@section('content')
    <section class="section">
        <div class="row">
            <form action="{{ route('admin.languages.translations.save', ['id' => $language->id, 'type' => $type]) }}" method="POST" enctype="multipart/form-data" class="editlanguage-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="labels" id="languageLabels">
                <div class="card">
                    <div class="card-header">{{ __("Language JSON - " .($type)) }}
                    </div>
                    <div class="card-body mt-3">
                        <div class="row">
                            @foreach($enLabels as $key => $value)
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="value-{{ $loop->index }}" class="form-labe">{{$key}}</label>
                                            <input type="text" class="form-control" id="value-{{ $loop->index }}" data-key="{{ $key }}" data-label value="{{ $value }}" required>
                                        </div>
                                    </div>
                            @endforeach
                        </div>
                        <div class="col-md-6">
                            <button type="submit" class="btn btn-primary">{{__("Save Changes")}}</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('script')
<script>
    // One JSON field instead of thousands of inputs (PHP max_input_vars). Capture phase on
    // document so it runs before common.js builds its FormData from the form.
    document.addEventListener('submit', function (e) {
        if (!e.target.classList.contains('editlanguage-form')) {
            return;
        }
        let entries = [...e.target.querySelectorAll('input[data-label]')].map(input => [input.dataset.key, input.value]);
        document.getElementById('languageLabels').value = JSON.stringify(Object.fromEntries(entries));
    }, true);
</script>
@endsection
