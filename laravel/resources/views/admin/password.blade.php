@extends('admin.layout')

@section('title', 'Trocar senha')

@section('content')
    @php
        $localPart = \Illuminate\Support\Str::before((string) auth()->user()?->email, '@');
    @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">Trocar senha</h1>
            <p class="page-sub">Use uma senha forte e exclusiva para esta conta.</p>
        </div>
    </div>

    <section class="card card-narrow">
        <div class="card-head">
            <div>
                <h2>Nova senha</h2>
                @if (auth()->user()?->must_change_password)
                    <p class="card-sub">Por segurança, defina uma nova senha antes de continuar.</p>
                @else
                    <p class="card-sub">A nova senha deve ser diferente da atual.</p>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('admin.password.update') }}" class="form" id="password-form"
              data-email-local="{{ $localPart }}">
            @csrf

            <label class="field">
                <span>Senha atual</span>
                <input type="password" name="current_password" required autocomplete="current-password">
            </label>

            <div class="field">
                <label for="new-password"><span>Nova senha</span></label>
                <div class="pw-wrap">
                    <input type="password" id="new-password" name="password" required minlength="12"
                           autocomplete="new-password" aria-describedby="pw-hint pw-meter-label">
                    <button type="button" class="pw-toggle" id="pw-toggle" aria-controls="new-password"
                            aria-pressed="false">Mostrar</button>
                </div>
                <span class="hint" id="pw-hint">Mínimo de 12 caracteres.</span>

                <div class="meter" id="pw-meter" data-level="0" aria-hidden="true">
                    <span></span><span></span><span></span><span></span>
                </div>
                <span class="meter-label" id="pw-meter-label" role="status" aria-live="polite">Força: digite uma senha</span>
            </div>

            <ul class="checklist" id="pw-checklist" aria-label="Requisitos da senha">
                <li data-rule="length"><span class="check-icon" aria-hidden="true"></span>Pelo menos 12 caracteres</li>
                <li data-rule="case"><span class="check-icon" aria-hidden="true"></span>Letras maiúsculas e minúsculas</li>
                <li data-rule="number"><span class="check-icon" aria-hidden="true"></span>Pelo menos um número</li>
                <li data-rule="symbol"><span class="check-icon" aria-hidden="true"></span>Pelo menos um símbolo (ex.: # ! - @)</li>
                <li data-rule="safe"><span class="check-icon" aria-hidden="true"></span>Sem "xqx", "mudar", seu e-mail nem 4 caracteres iguais seguidos</li>
            </ul>

            <label class="field">
                <span>Confirmar nova senha</span>
                <input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password">
            </label>

            <div class="card-foot">
                <button type="submit" class="btn btn-primary">Salvar nova senha</button>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('password-form');
        var input = document.getElementById('new-password');
        var toggle = document.getElementById('pw-toggle');
        var meter = document.getElementById('pw-meter');
        var meterLabel = document.getElementById('pw-meter-label');
        var list = document.getElementById('pw-checklist');
        if (!form || !input) { return; }

        var email = (form.getAttribute('data-email-local') || '').toLowerCase();
        var levels = ['Muito fraca', 'Fraca', 'Boa', 'Forte'];

        function check(value) {
            var lower = value.toLowerCase();
            var forbidden = lower.indexOf('xqx') !== -1 || lower.indexOf('mudar') !== -1 ||
                (email.length >= 3 && lower.indexOf(email) !== -1);
            return {
                length: value.length >= 12,
                case: /(\p{Ll}+.*\p{Lu})|(\p{Lu}+.*\p{Ll})/u.test(value),
                number: /\p{N}/u.test(value),
                symbol: /[\p{Z}\p{S}\p{P}]/u.test(value),
                safe: !forbidden && !/(.)\1{3,}/u.test(value)
            };
        }

        function render() {
            var value = input.value;
            var result = check(value);
            var met = 0;

            Object.keys(result).forEach(function (rule) {
                var item = list.querySelector('[data-rule="' + rule + '"]');
                var ok = value.length > 0 && result[rule];
                if (item) { item.classList.toggle('is-ok', ok); }
                if (ok) { met++; }
            });

            var level = value.length === 0 ? 0 : met === 5 ? 4 : met >= 4 ? 3 : met >= 3 ? 2 : 1;
            meter.setAttribute('data-level', String(level));
            meterLabel.textContent = value.length === 0
                ? 'Força: digite uma senha'
                : 'Força: ' + levels[Math.max(0, level - 1)];
        }

        input.addEventListener('input', render);

        toggle.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Ocultar' : 'Mostrar';
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        });

        render();
    })();
</script>
@endpush
