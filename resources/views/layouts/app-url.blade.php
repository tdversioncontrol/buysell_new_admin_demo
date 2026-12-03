<script>
    window.AppConfig = Object.freeze({
        baseUrl: @json(rtrim(url('/'), '/') . '/')
    });
</script>
<script src="{{ asset('assets/js/custom/app-url.js') }}"></script>
