<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /** Termos que a senha nunca pode conter (comparação sem distinção de maiúsculas). */
    private const FORBIDDEN_TERMS = ['xqx', 'mudar'];

    public function edit(): View
    {
        return view('admin.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $localPart = Str::lower(Str::before((string) $user->email, '@'));

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(12)->mixedCase()->numbers()->symbols(),
                function (string $attribute, mixed $value, \Closure $fail) use ($localPart): void {
                    $text = mb_strtolower((string) $value);

                    foreach (self::FORBIDDEN_TERMS as $term) {
                        if (str_contains($text, $term)) {
                            $fail("A senha não pode conter \"{$term}\".");

                            return;
                        }
                    }

                    // Partes muito curtas do e-mail (ex.: "a") bloqueariam senhas comuns; só valem a partir de 3 caracteres.
                    if (mb_strlen($localPart) >= 3 && str_contains($text, $localPart)) {
                        $fail('A senha não pode conter a parte inicial do seu e-mail.');

                        return;
                    }

                    if (preg_match('/(.)\1{3,}/u', (string) $value)) {
                        $fail('A senha não pode ter 4 ou mais caracteres iguais seguidos.');
                    }
                },
            ],
        ], $this->messages());

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Senha alterada com sucesso.');
    }

    /**
     * Mensagens em português. As regras do Password (mixed, numbers, symbols, min)
     * herdam estas chaves porque o sub-validador usa os customMessages do validador principal.
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'password.required' => 'Informe a nova senha.',
            'password.confirmed' => 'A confirmação não confere com a nova senha.',
            'password.different' => 'A nova senha precisa ser diferente da senha atual.',
            'password.min' => 'A senha precisa ter pelo menos 12 caracteres.',
            'password.mixed' => 'A senha precisa ter letras maiúsculas e minúsculas.',
            'password.numbers' => 'A senha precisa ter pelo menos um número.',
            'password.symbols' => 'A senha precisa ter pelo menos um símbolo (ex.: # ! - @).',
        ];
    }
}
