{{-- Dịch những chữ JavaScript hiện ra sau khi trang đã tải, và xin bản dịch AI cho phần chủ thiệp tự nhập. --}}
<script>
    window.__MAYHEN_ENGLISH = { entries: {{ $entries }}, autoTranslateUrl: @json($autoTranslateUrl) };
</script>
<script type="module" src="{{ asset_v('assets/client/js/common/invitation-english.js') }}"></script>
