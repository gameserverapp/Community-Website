<?php namespace App\Http\Controllers;

use Dompdf\Dompdf;
use GameserverApp\Helpers\SiteHelper;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\Request;
use GameserverApp\Api\Client;
use GameserverApp\Api\OAuthApi;
use GameserverApp\Models\Character;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UserController extends Controller
{
    private $api;
    
    public function __construct()
    {
        $this->api = app(Client::class);
    }

    public function switchTheme(Request $request)
    {
        $this->validate($request, [
            'theme' => 'required'
        ]);

        Cookie::queue('override_theme', $request->input('theme'));

        return redirect()->back();
    }

    public function show(Request $request, $id)
    {
        if(!SiteHelper::featureEnabled('user_page')) {
            return view('pages.v3.user.disabled', [
                'user' => $this->api->user($id)
            ]);
        }

        return redirect(route('user.activity', $id));
    }

    public function activity(Request $request, $id)
    {

        if(!SiteHelper::featureEnabled('user_page')) {
            return view('pages.v3.user.disabled', [
                'user' => $this->api->user($id)
            ]);
        }

        return view('pages.v3.user.activity', [
            'user' => $this->api->user($id)
        ]);
    }

    public function deliveries()
    {
        if(! SiteHelper::featureEnabled('shop')) {
            return view('pages.v3.user.disabled', [
                'user' => auth()->user()
            ]);
        }

        $orders = $this->api->deliveries(route('user.deliveries'));

        return view('pages.v3.user.deliveries', [
            'orders' => $orders,
            'user' => auth()->user()
        ]);
    }

    public function invoices()
    {
        try {
            $invoices = $this->api->invoices(route('user.invoices'));
        } catch (ClientException $e) {
            if($e->getCode() == 401) {
                $invoices = 'DISABLED';
            }
        }

        return view('pages.v3.user.invoices', [
            'invoices' => $invoices,
            'user' => auth()->user()
        ]);
    }

    public function downloadInvoice(Request $request, $saleId)
    {
        try {
            $data = $this->api->downloadInvoice($saleId);
        } catch (ClientException $e) {

            if($e->getCode() == 401) {
                return redirectBackWithAlert('Invoices are currently not available. Contact the owner of the community to activate the invoices.', 'danger');
            }

            return Client::exceptionToAlert($e);
        }

        $dompdf = new Dompdf();

        $html = view('pages.v3.user._invoice_pdf', [
            'invoice' => $data->invoice,
            'buyerDetails' => $data->buyerDetails,
            'sellerDetails' => $data->sellerDetails,
            'sellerNote' => $data->sellerNote
        ]);

        $dompdf->loadHtml($html);

        $dompdf->render();

        return $dompdf->stream();
    }

    public function settings(Request $request)
    {
        if($request->has('alert')) {

            app(OAuthApi::class)->clearCache(
                'get',
                'user/me',
                OauthApi::requestOriginInfo(),
                true
            );

            $allowedAlertTypes = ['success', 'info', 'warning', 'danger', 'error'];
            $alertType = $request->get('alert_type', 'success');

            if (! in_array($alertType, $allowedAlertTypes, true)) {
                $alertType = 'info';
            }

            session()->flash('alert', [
                'status'  => $alertType,
                'message' => $request->get('alert'),
                'stay'    => true
            ]);

            return redirect(route('user.settings', 'me'));
        }

        return view('pages.v3.user.settings', [
            'user' => auth()->user()
        ]);
    }

    public function acceptRules(Request $request, $accessGroupId)
    {
        try {
            $this->api->acceptRules($accessGroupId);
        } catch (ClientException $e) {
            return Client::exceptionToAlert($e);
        }

        app(OAuthApi::class)->clearCache(
            'get',
            'user/me',
            OauthApi::requestOriginInfo(),
            true
        );

        return redirect('/')->with([
            'alert' => [
                'status'  => 'success',
                'message' => 'Thank you for accepting the rules!'
            ]
        ]);
    }

    public function storeSettings(Request $request)
    {
        $this->validate($request, [
            'email' => 'email:rfc,dns|nullable'
        ]);

        try {
            $response = $this->api->updateUser($request->only([
                'email',
                'notify_message',
                'notify_webalert',
            ]));
        } catch (ClientException $e) {
            return Client::exceptionToAlert($e);
        }

        app(OAuthApi::class)->clearCache(
            'get',
            'user/me',
            OauthApi::requestOriginInfo(),
            true
        );

        return redirect()->back()->with([
            'alert' => [
                'status'  => 'success',
                'message' => 'Settings saved'
            ]
        ]);
    }

    public function kick(Request $request)
    {
        try {
            $this->api->kickUser();
        } catch (ClientException $e) {
            return Client::exceptionToAlert($e);
        }

        return redirect()->back()->with([
            'alert' => [
                'status'  => 'success',
                'message' => 'Kick requested'
            ]
        ]);
    }

    public function referrals()
    {
        $referrals = null;
        $error = null;

        try {
            $referrals = $this->api->referrals();
        } catch (ClientException $e) {
            try {
                $body = json_decode($e->getResponse()->getBody());
                $error = $body->message ?? 'Unable to load referrals.';
            } catch (\Throwable $parseError) {
                $error = 'Unable to load referrals.';
            }
        } catch (\Throwable $e) {
            $error = 'Unable to load referrals.';
        }

        return view('pages.v3.user.referrals', [
            'referrals' => $referrals,
            'error'     => $error,
            'user'      => auth()->user(),
        ]);
    }

    public function claimReferral(Request $request)
    {
        $this->validate($request, [
            'initiator_id' => 'required|uuid'
        ]);

        try {
            $response = $this->api->claimReferral($request->input('initiator_id'));
        } catch (ClientException $e) {
            return Client::exceptionToAlert($e);
        } catch (NotFoundHttpException $e) {
            return redirectBackWithAlert('Referrer not found.', 'danger');
        }

        if (isset($response->referral->status) and $response->referral->status === 'pending') {
            return redirectBackWithAlert('Referral claimed and is pending approval.');
        }

        return redirectBackWithAlert('Referral claimed!');
    }

    public function resendConfirmEmail(Request $request)
    {
        try {
            $response = $this->api->resendConfirmEmail($request->get('code'));
        } catch (ClientException $e) {
            return Client::exceptionToAlert($e);
        }

        return redirect(route('user.settings', auth()->user()->id))->with([
            'alert' => [
                'status'  => 'success',
                'message' => 'Confirmation e-mail was send'
            ]
        ]);
    }

    public function confirmEmail(Request $request)
    {
        try {
            $this->api->confirmEmail($request->get('code'));
        } catch (ClientException $e) {
            return Client::exceptionToAlert($e);
        }

        app(OAuthApi::class)->clearCache(
            'get',
            'user/me',
            OauthApi::requestOriginInfo(),
            true
        );

        return redirect(route('user.settings', auth()->user()->id))->with([
            'alert' => [
                'status'  => 'success',
                'message' => 'Thank you! You e-mail address is now confirmed.'
            ]
        ]);
    }
}