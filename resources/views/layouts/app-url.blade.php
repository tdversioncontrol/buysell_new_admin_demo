@php($appUrlConfiguration = \App\Support\AppUrl::configuration())
<script>
    window.AppConfig = Object.freeze({
        baseUrl: @json($appUrlConfiguration['baseUrl']),
        routePrefixes: @json($appUrlConfiguration['routePrefixes'])
    });
</script>
<script src="{{ \App\Support\AppUrl::asset('assets/js/custom/app-url.js') }}"></script>
