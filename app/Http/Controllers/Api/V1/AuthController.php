<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\RegisterUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MobileLoginRequest;
use App\Http\Requests\Api\MobileRegisterRequest;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\MobileAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Autenticação do app mobile por token Sanctum (sem sessão).
 */
class AuthController extends Controller
{
    /** Tempo de vida do desafio de 2FA (segundos). */
    private const CHALLENGE_TTL = 600;

    /** Tentativas de login por e-mail + IP antes do bloqueio temporário. */
    private const MAX_LOGIN_ATTEMPTS = 5;

    public function __construct(
        protected TwoFactorService $twoFactor
    ) {}

    public function login(MobileLoginRequest $request): JsonResponse
    {
        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Muitas tentativas. Tente novamente em {$seconds} segundos.",
            ], 429)->header('Retry-After', (string) $seconds);
        }

        // E-mail sem diferenciar maiúsculas (contas antigas podem ter sido gravadas com maiúsculas)
        $user = User::whereRaw('lower(email) = ?', [mb_strtolower(trim($request->email))])->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha inválidos.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        if ($user->two_factor_enabled) {
            $challenge = (string) Str::uuid();

            Cache::put($this->challengeKey($challenge), [
                'user_id' => $user->id,
                'device_name' => $request->device_name,
            ], self::CHALLENGE_TTL);

            $this->twoFactor->sendCodeUnlessLocked($user);

            return response()->json([
                'data' => [
                    'two_factor_required' => true,
                    'challenge' => $challenge,
                    'expires_in' => self::CHALLENGE_TTL,
                ],
            ]);
        }

        return $this->tokenResponse($user, $request->device_name);
    }

    public function twoFactor(Request $request): JsonResponse
    {
        $request->validate([
            'challenge' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6'],
        ], [
            'challenge.required' => 'Sessão de verificação inválida. Entre novamente.',
            'code.required' => 'Informe o código de verificação.',
            'code.size' => 'O código deve ter 6 dígitos.',
        ]);

        [$user, $pending] = $this->resolveChallenge($request->challenge);

        $error = $this->twoFactor->verify($user, $request->code);

        if ($error) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        Cache::forget($this->challengeKey($request->challenge));

        return $this->tokenResponse($user, $pending['device_name']);
    }

    public function resendTwoFactor(Request $request): JsonResponse
    {
        $request->validate(['challenge' => ['required', 'string']], [
            'challenge.required' => 'Sessão de verificação inválida. Entre novamente.',
        ]);

        [$user] = $this->resolveChallenge($request->challenge);

        $error = $this->twoFactor->resend($user);

        if ($error) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        return response()->json(['message' => 'Novo código enviado para o seu e-mail.']);
    }

    public function register(MobileRegisterRequest $request, RegisterUser $registerUser): JsonResponse
    {
        $user = $registerUser->handle($request->only('name', 'email', 'phone', 'tax_id', 'password'));

        return $this->tokenResponse($user->fresh(), $request->device_name, 201);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'E-mail inválido.',
        ]);

        // A resposta é sempre a mesma, exista o e-mail ou não (não revela contas cadastradas)
        Password::sendResetLink(['email' => mb_strtolower(trim($request->email))]);

        return response()->json([
            'message' => 'Se o e-mail estiver cadastrado, você vai receber um link para criar uma nova senha.',
        ]);
    }

    public function logout(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Seu e-mail já está confirmado.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Enviamos um novo link de confirmação para o seu e-mail.']);
    }

    protected function tokenResponse(User $user, string $deviceName, int $status = 200): JsonResponse
    {
        $token = $user->createToken(MobileAbilities::tokenName($deviceName), MobileAbilities::ALL);

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'user' => new UserResource($user),
            ],
        ], $status);
    }

    /**
     * @return array{0: User, 1: array{user_id: int, device_name: string}}
     */
    protected function resolveChallenge(string $challenge): array
    {
        $pending = Cache::get($this->challengeKey($challenge));
        $user = $pending ? User::find($pending['user_id']) : null;

        if (! $user) {
            throw ValidationException::withMessages([
                'challenge' => 'Sessão de verificação expirada. Entre novamente.',
            ]);
        }

        return [$user, $pending];
    }

    protected function challengeKey(string $challenge): string
    {
        return 'mobile_2fa:' . $challenge;
    }

    protected function throttleKey(Request $request): string
    {
        return 'mobile-login:' . Str::transliterate(Str::lower((string) $request->input('email')) . '|' . $request->ip());
    }
}
