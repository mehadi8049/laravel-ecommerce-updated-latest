<?php

namespace App\Http\Controllers\Payment;

use App\Helpers\EmailHelper;
use App\Helpers\PriceHelper;
use App\Helpers\SmsHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\SslCommerzRequest;
use App\Jobs\EmailSendJob;
use App\Models\Currency;
use App\Models\Item;
use App\Models\Notification;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\PromoCode;
use App\Models\Setting;
use App\Models\ShippingService;
use App\Models\State;
use App\Models\TrackOrder;
use App\Services\SslCommerzService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class SslCommerzController extends Controller
{

    public function store(SslCommerzRequest $request, SslCommerzService $sslService)
    {

        $validated = $request->validated();

        return $sslService->v4($request);
    }


    public function notify(Request $request)
    {
        $input = $request->all();

        if ($input['status'] == 'VALID') {
            $order = Order::where('txnid', $input['tran_id'])->first();
            if (isset($order)) {
                $data['payment_status'] = 'Paid';
                $order->update($data);

                TrackOrder::create([
                    'title' => 'Pending',
                    'order_id' => $order->id,
                ]);


                $user = Auth::user();
                $cart = Session::get('cart');
                $total_tax = 0;
                $cart_total = 0;
                $total = 0;
                $option_price = 0;
                foreach ($cart as $key => $items) {

                    $total += $items['main_price'] * $items['qty'];
                    $option_price += $items['attribute_price'];
                    $cart_total = $total + $option_price;
                    $item = Item::findOrFail($key);
                    if ($item->tax) {
                        $total_tax += $item::taxCalculate($item) * $items['qty'];
                    }
                }
                if (!PriceHelper::Digital()) {
                    $shipping = null;
                } else {
                    $shipping = ShippingService::find($request['shipping_id']);
                }
                $discount = [];
                if (Session::has('coupon')) {
                    $discount = Session::get('coupon');
                }

                $grand_total = ($cart_total + ($shipping ? $shipping->price : 0)) + $total_tax;
                $grand_total = $grand_total - ($discount ? $discount['discount'] : 0);
                $total_amount = PriceHelper::setConvertPrice($grand_total);

                $new_txn =  $new_txn = 'ORD-' . str_pad(Carbon::now()->format('Ymd'), 4, '0000', STR_PAD_LEFT) . '-' . $order->id;
                $order->transaction_number = $new_txn;
                $order->save();

                PriceHelper::Transaction($order->id, $order->transaction_number, EmailHelper::getEmail(), PriceHelper::OrderTotal($order, 'trns'));
                PriceHelper::LicenseQtyDecrese($cart);
                PriceHelper::LicenseQtyDecrese($cart);

                Notification::create([
                    'order_id' => $order->id
                ]);

                $emailData = [
                    'to' => EmailHelper::getEmail(),
                    'type' => "Order",
                    'user_name' => isset($user) ? $user->displayName() : (Session::get('billing_address')['bill_first_name']??""),
                    'order_cost' => $total_amount,
                    'transaction_number' => $order->transaction_number,
                    'site_title' => Setting::first()->title,
                ];

                $setting = Setting::first();
                if ($setting->is_queue_enabled == 1) {
                    dispatch(new EmailSendJob($emailData, "template"));
                } else {
                    $email = new EmailHelper();
                    $email->sendTemplateMail($emailData, "template");
                }

                Session::put('order_id', $order->id);
                Session::forget('cart');
                Session::forget('discount');
                Session::forget('coupon');
                if ($discount) {
                    $coupon_id = $discount['code']['id'];
                    $get_coupon = PromoCode::findOrFail($coupon_id);
                    $get_coupon->no_of_times -= 1;
                    $get_coupon->update();
                }
                $setting = Setting::first();
                if ($setting->is_twilio == 1) {
                    // message
                    $sms = new SmsHelper();
                    $user_number = json_decode($order->billing_info, true)['bill_phone'];
                    if ($user_number) {
                        $sms->SendSms($user_number, "'purchase'", $order->transaction_number);
                    }
                }
                return redirect()->route('front.checkout.success');
            } else {
                return redirect()->route('front.checkout.cancel');
            }
        } else {
            return redirect()->route('front.checkout.cancel');
        }
    }
}
