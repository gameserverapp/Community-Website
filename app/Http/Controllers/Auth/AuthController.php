<?php namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Bugsnag\BugsnagLaravel\Facades\Bugsnag;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\Request;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use GameserverApp\Api\OAuthApi;
use GameserverApp\Helpers\PremiumHostedHelper;

class AuthController extends Controller
{

    /**
     * @var Guard
     */
    private $guard;
    /**
     * @var OAuthApi
     */
    private $api;

    /**
     * AuthController constructor.
     *
     * @param Guard    $guard
     * @param OAuthApi $api
     */
    public function __construct(
        Guard $guard,
        OAuthApi $api
    ) {
        $this->guard = $guard;
        $this->api = $api;
    }

    public function login(Request $request)
    {
        session()->put('url.intended', $this->sanitizeRedirectUrl(url()->previous(), $request));

        return redirect(route('auth.redirect'));
    }

    public function redirect(Request $request)
    {
        $state = Str::random(40);
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        session()->put('oauth_state', $state);
        session()->put('oauth_code_verifier', $codeVerifier);

        $query = http_build_query([
            'client_id'             => PremiumHostedHelper::clientId(),
            'redirect_url'          => PremiumHostedHelper::redirectUrl(),
            'response_type'         => 'code',
            'state'                 => $state,
            'code_challenge'        => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return redirect(config('gameserverapp.connection.oauth_base_url') . 'oauth/authorize?' . $query);
    }

    public function callback(Request $request)
    {
        $expectedState = session()->pull('oauth_state');
        $providedState = $request->get('state');

        if (
            empty($expectedState) ||
            !is_string($providedState) ||
            !hash_equals($expectedState, $providedState)
        ) {
            return redirect('/')->with('alert', [
                'status'  => 'danger',
                'message' => 'Invalid authentication state. Please try again.'
            ]);
        }

        $codeVerifier = session()->pull('oauth_code_verifier');

        if (! $request->has('code')) {
            return redirect(route('auth.login'));
        }

        try {
            $response = $this->api->getAccessTokensWithAuthorizationCode($request->code, $codeVerifier);
        } catch (ClientException $e) {

            if($e->getCode() == 400) {
                return redirect(route('auth.login'));
            }

            if($e->getCode() == 429) {
                abort(429, 'Too many requests');
            }

            Bugsnag::notifyException($e);

            Auth::logout();
            return redirect('/');
        }

        if ($response->getStatusCode() == 200) {
            $tokens = json_decode($response->getBody()->getContents());

            app(OAuthApi::class)->setTokenCookie($tokens);

            $targetUrl = $this->sanitizeRedirectUrl(redirect()->intended('/')->getTargetUrl(), $request);

            preg_match('/.*(\/shop\/[0-9a-z-]+\/purchase)/', $targetUrl, $matches);

            if(isset($matches[1])) {

                $targetUrl = str_replace('/purchase', '/show', $targetUrl);

                return redirect()->intended()->setTargetUrl($targetUrl);
            }

            return redirect($targetUrl);
        }

        return redirect('/');
    }

    private function sanitizeRedirectUrl($url, Request $request)
    {
        if (!is_string($url)) {
            return '/';
        }

        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x1f\x7f]/', $url) || strpos($url, '\\') !== false) {
            return '/';
        }

        if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
            return $url;
        }

        $parts = parse_url($url);

        if (
            $parts === false ||
            empty($parts['scheme']) ||
            empty($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            strpos($parts['host'], '@') !== false
        ) {
            return '/';
        }

        if (
            in_array(strtolower($parts['scheme']), ['http', 'https'], true) &&
            strtolower($parts['host']) === strtolower($request->getHost())
        ) {
            return $url;
        }

        return '/';
    }

    public function logout()
    {
        return $this->guard->logout();
    }

    public function restricted()
    {
        return view('errors.restricted');
    }

    public function disabled()
    {
        return view('errors.disabled');
    }

}