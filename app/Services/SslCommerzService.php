<?php 

namespace App\Services;

use Carbon\Carbon;
use App\Models\Item;

use App\Models\Order;
use App\Models\State;
use App\Helpers\Helper;
use App\Models\Setting;
use App\Models\Currency;
use App\Models\PromoCode;
use App\Models\TrackOrder;

use Illuminate\Support\Str;
use App\Helpers\PriceHelper;
use App\Models\Notification;
use Illuminate\Http\Request;
use App\Models\PaymentSetting;
use App\Models\ShippingService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;


class SslCommerzService {
    protected $supported = ['BDT'];
    protected $currency;
    protected $txnid;
    protected $cart;
    protected $user;
    protected $total_amount;
    protected $gateway;
    protected $direct_api_url;
    public function __construct() {
        $this->currency = Helper::setCurrency();
        $this->txnid = "SSLCZ_TXN_" . uniqid();
        $this->cart = Session::get('cart');
        $this->user = Auth::user();
        $this->gateway = PaymentSetting::whereUniqueKeyword('sslcommerz')->first()->convertJsonData();
        $this->direct_api_url = $this->gateway['check_sandbox'] == 1? "https://sandbox.sslcommerz.com/gwprocess/v4/api.php"
            : "https://securepay.sslcommerz.com/gwprocess/v4/api.php";
    }

    public function v4(Request $request)
    {

        PriceHelper::checkCheckout($request);

        if (!in_array($this->currency->name, $this->supported)) {
            return redirect()->back()->with('error', __('Currency Not Supported'));
        }

        $orderData = $this->v4MakeOrder($request);
        Order::create($orderData);


        $post_data = $this->v4MakePayload();        

        return $this->v4Response($this->direct_api_url, $post_data);
    }
    

    public function v4Response($direct_api_url, $post_data){
        try {

            $response = Http::asForm()->post($direct_api_url, $post_data);
            $response_data = $response->json();

            // --- success ---
            if ($response->successful() && isset($response_data['status']) && $response_data['status'] === 'SUCCESS') {
                $gateway_url = $response_data['GatewayPageURL'];
                return redirect()->away($gateway_url); // ** Use Laravel's proper external redirect
            } 
            
            // --- error ---
            Log::error('SSLCommerz v4 API Error:', $response_data ?? ['message' => 'Unknown error']);
            $errorMessage = $response_data['failedreason'] ?? 'Payment API connection error. Please try again.';
            return redirect()->back()->with('unsuccess', $errorMessage);
        
        } catch (\Exception $e) {
            Log::error('SSLCommerz Connection Exception:', ['message' => $e->getMessage()]);
            return redirect()->back()->with('unsuccess', 'An unexpected error occurred. Please try again later.');
        }
    }

    public function v4MakeOrder($request){
        $total_tax = 0;
        $cart_total = 0;
        $total = 0;
        $option_price = 0;
        foreach ($this->cart as $key => $items) {
            $total += $items['main_price'] * $items['qty'];
            $option_price += $items['attribute_price'];
            $cart_total = $total + $option_price;
            $item = Item::findOrFail($key);
            if ($item->tax) {
                $total_tax += $item::taxCalculate($item) * $items['qty'];
            }
        }

        $shipping = PriceHelper::Digital() ? ShippingService::findOrFail($request['shipping_id']) : null;
        $discount = Session::get('coupon', []);

        
        $grand_total = ($cart_total + ($shipping ? $shipping->price : 0)) + $total_tax;
        $grand_total -= ($discount['discount'] ?? 0);
        $grand_total += PriceHelper::StatePrice($request->state_id, $cart_total);
        $this->total_amount = PriceHelper::setConvertPrice($grand_total);
        
        $orderData = [
            'state' => $request['state_id'] ? json_encode(State::findOrFail($request['state_id']), 1) : null,
            'cart' => json_encode($this->cart, 1),
            'discount' => json_encode($discount, 1),
            'shipping' => json_encode($shipping, 1),
            'tax' => $total_tax,
            'state_price' => PriceHelper::StatePrice($request['state_id'], $cart_total),
            'shipping_info' => json_encode(Session::get('shipping_address'), 1),
            'billing_info' => json_encode(Session::get('billing_address'), 1),
            'payment_method' => 'SSLCommerz',
            'order_status' => 'Pending',
            'user_id' => $this->user->id ?? 0,
            'transaction_number' => Str::random(10),
            'currency_sign' => PriceHelper::setCurrencySign(),
            'currency_value' => PriceHelper::setCurrencyValue(),
            'txnid' => $this->txnid,
        ];

        return $orderData;
    }

    public function v4MakePayload(){
        
        $bill_info = Session::get('billing_address');

        $post_data = [];
        $post_data['store_id'] = $this->gateway['store_id'];
        $post_data['store_passwd'] = $this->gateway['store_password'];
        $post_data['total_amount'] = $this->total_amount;
        $post_data['currency'] = 'BDT';
        $post_data['tran_id'] = $this->txnid;

        // --- V4: SET CALLBACK & IPN URLs ---
        $post_data['success_url'] = route('front.sslcommerz.notify');
        $post_data['fail_url'] = route('front.checkout.cancel');
        $post_data['cancel_url'] = route('front.checkout.cancel');
        // $post_data['ipn_url'] = route('front.sslcommerz.ipn'); // ** Recommended for v4

        // --- V4: ENHANCED CUSTOMER & PRODUCT DETAILS ---
        $post_data['cus_name'] = $bill_info['bill_first_name'];
        $post_data['cus_email'] = $bill_info['bill_email'];
        $post_data['cus_phone'] = $bill_info['bill_phone'];
        $post_data['cus_add1'] = $bill_info['bill_address1']; // ** Populate with real data
        $post_data['cus_city'] = $bill_info['bill_city'];     // ** Populate with real data
        $post_data['cus_postcode'] = $bill_info['bill_zip'];  // ** Populate with real data
        // $post_data['cus_country'] = $bill_info['bill_country']; // ** Populate with real data
        $post_data['cus_country'] = 'Bangladesh';
        
        $post_data['product_name'] = 'E-commerce Products';
        $post_data['product_category'] = 'General';
        $post_data['product_profile'] = 'general';
        $post_data['shipping_method'] = 'NO'; // Set to 'YES' if you use a shipping profile

        return $post_data;
    }

}