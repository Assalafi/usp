@if (session('success'))
    <div class="ps-banner ps-success" role="status">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="ps-banner ps-fail" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="ps-banner ps-fail" role="alert" tabindex="-1" id="ps-errors"><strong>Please check these details</strong><ul class="mb-0">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fields = @json($errors->keys());
            document.querySelectorAll('.ps-work [name]').forEach(function (input) {
                if (!fields.includes(input.name)) return;
                input.setAttribute('aria-invalid','true');
                input.setAttribute('aria-describedby','ps-errors');
                const panel = input.closest('details');
                if (panel) panel.open = true;
            });
            document.getElementById('ps-errors').focus();
        });
    </script>
@endif
