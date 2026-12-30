<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\InvoiceItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Stripe;
use Srmklive\PayPal\Services\PayPal as PayPalClient;

class InvoiceController extends Controller
{

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage invoice')) {
            $Invoices_query = Invoice::where('parent_id', parentId());
            if (auth()->user()->type == 'client') {
                $Invoices_query->Where('client_id', auth()->user()->id);
            }
            // TOR SYS-06: ค้น/เรียง server-side ทั้งตาราง
            $Invoices = applyListSearchSort(
                $Invoices_query,
                $request,
                [
                    'invoice_prefix_id' => true,
                    'notes' => true,
                    'client' => fn ($q, $term) => $q->orWhereHas('clients', fn ($c) => $c->where('name', 'like', '%'.$term.'%')),
                ],
                ['id', 'invoice_prefix_id', 'invoice_date', 'due_date', 'created_at'],
                'id', 'desc'
            )->paginate(datatableListPerPage())->withQueryString();
            return view('invoice.index', compact('Invoices'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function create()
    {
        $User = User::where('parent_id', '=', parentId())->whereIn('type', ['client'])->orderBy('id', 'desc')->get()->pluck('name', 'id')->prepend('', __('Select client'));
        return view('invoice.create', compact('User'));
    }

    /**
     * TOR SYS-01.3: ฟอร์มใบวางบิลต้องตรวจรหัสอ้างอิงว่ามีอยู่จริงและอยู่ในการดูแลของบริษัท
     * ลูกค้าต้องเป็น users.type=client ของ tenant นี้ และทุกไซต์ต้องเป็นของลูกค้าคนนั้น
     */
    private function validatedInvoiceForm(Request $request): \Illuminate\Validation\Validator
    {
        $validator = \Validator::make(
            $request->all(),
            [
                'client' => 'required|integer|min:1',
                'invoice_date' => 'required|date',
                'due_date' => 'required|date',
                'location.*' => 'required|integer|min:1',
                'amount.*' => 'required|numeric|min:0',
            ]
        );

        $validator->after(function ($v) use ($request) {
            $clientId = (int) $request->input('client');
            if ($clientId <= 0) {
                return;
            }
            $client = Client::where('user_id', $clientId)->where('parent_id', parentId())->first();
            if (! $client) {
                $v->errors()->add('client', __('ไม่พบลูกค้ารายนี้ในรายชื่อของบริษัท — กรุณาเลือกลูกค้าใหม่'));

                return;
            }
            $siteIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('location', [])))));
            if ($siteIds === []) {
                return;
            }
            $owned = ClientLocation::where('client_id', $client->id)->whereIn('id', $siteIds)->pluck('id')->all();
            if (count($owned) !== count($siteIds)) {
                $v->errors()->add('location', __('ไซต์ที่เลือกไม่มีในรายชื่อไซต์ของลูกค้า — กรุณาเลือกไซต์ใหม่'));
            }
        });

        return $validator;
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create invoice')) {
            $validator = $this->validatedInvoiceForm($request);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $Invoice = new Invoice();
            $Invoice->invoice_prefix_id = getInvoicePrefix();
            $Invoice->client_id = $request->client;
            $Invoice->invoice_date = $request->invoice_date;
            $Invoice->due_date = $request->due_date;
            $Invoice->notes = $request->notes;
            $Invoice->parent_id = parentId();
            $Invoice->save();

            foreach ($request->location as $key => $value) {
                $InvoiceItem = new InvoiceItem();
                $InvoiceItem->invoice_id = $Invoice->id;
                $InvoiceItem->site_id = $request->location[$key] ?? 0;
                $InvoiceItem->description = $request->note[$key] ?? '';
                $InvoiceItem->amount = $request->amount[$key] ?? 0;
                $InvoiceItem->save();
            }

            $module = 'invoice_create';
            $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
            if (!empty($notification)) {
                $notificationResponse = MessageReplace($notification, $Invoice->id);
                $datas = [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module'  => $module,
                    'logo'    => $setting['company_logo'],
                ];

                if ($notification->enabled_email == 1) {
                    $to = optional($Invoice->clients)->email;
                    $response = commonEmailSend($to, $datas);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }
                if ($notification->enabled_sms == 1 && !empty(optional($Invoice->clients)->phone_number)) {
                    $twilio_sid = getSettingsValByName('twilio_sid');
                    if (!empty($twilio_sid)) {
                        send_twilio_msg(optional($Invoice->clients)->phone_number, $notificationResponse['sms_message']);
                    }
                }
            }
            return redirect()->route('invoice.index')->with('success', __('Invoice successfully created.') . '</br>' . $errorMessage);
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function show($ids)
    {
        if (\Auth::user()->can('show invoice')) {
            $id = Crypt::decrypt($ids);
            $item = $invoice = Invoice::where('parent_id', parentId())->find($id);
            if (! $invoice) {
                return redirect()->route('invoice.index')->with('error', __('Invoice not found.'));
            }
            $invoicePaymentSettings = invoicePaymentSettings($invoice->parent_id);
            $invoicePayments = InvoicePayment::where('invoice_id', $invoice->id)
                ->orderByDesc('id')
                ->paginate(datatableListPerPage(), ['*'], 'payments_page')
                ->withQueryString();

            return view('invoice.show', compact('invoice', 'invoicePaymentSettings', 'item', 'invoicePayments'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function edit($ids)
    {
        if (\Auth::user()->can('edit invoice')) {
            $id = Crypt::decrypt($ids);
            $Invoice = Invoice::where('parent_id', parentId())->find($id);
            if (! $Invoice) {
                return redirect()->route('invoice.index')->with('error', __('Invoice not found.'));
            }
            $Invoice->client = $Invoice->client_id;
            $User = User::where('parent_id', '=', parentId())->whereIn('type', ['client'])->orderBy('id', 'desc')->get()->pluck('name', 'id')->prepend('', __('Select client'));
            // ลูกค้าของใบแจ้งหนี้เก่าอาจถูกลบไปแล้ว ให้ยังเปิดแก้ไขได้
            $ClientLocation = Client::where('user_id', $Invoice->client_id)->where('parent_id', parentId())->with('location')->first()?->location?->pluck('site_name', 'id') ?? collect();

            return view('invoice.edit', compact('Invoice', 'User', 'ClientLocation'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit invoice')) {
            $validator = $this->validatedInvoiceForm($request);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = Crypt::decrypt($id);
            $Invoice = Invoice::where('parent_id', parentId())->find($id);
            if (! $Invoice) {
                return redirect()->route('invoice.index')->with('error', __('Invoice not found.'));
            }
            $Invoice->client_id = $request->client;
            $Invoice->invoice_date = $request->invoice_date;
            $Invoice->due_date = $request->due_date;
            $Invoice->notes = $request->notes;
            $Invoice->save();

            InvoiceItem::where('invoice_id', $id)->delete();
            foreach ($request->location as $key => $value) {
                $InvoiceItem = new InvoiceItem();
                $InvoiceItem->invoice_id = $Invoice->id;
                $InvoiceItem->site_id = $request->location[$key] ?? 0;
                $InvoiceItem->description = $request->note[$key] ?? '';
                $InvoiceItem->amount = $request->amount[$key] ?? 0;
                $InvoiceItem->save();
            }
            return redirect()->route('invoice.index')->with('success', __('Invoice successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete invoice')) {
            $id = decrypt($id);

            $Invoice = Invoice::where('parent_id', parentId())->find($id);

            if (!empty($Invoice)) {
                InvoiceItem::where('invoice_id', $id)->delete();
                InvoicePayment::where('invoice_id', $id)->delete();
                $Invoice->delete();
                return redirect()->route('Invoice.index')->with('success', __('Invoice successfully deleted.'));
            } else {
                return redirect()->back()->with('error', __('Invoice not found.'));
            }
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    public function clientSite(Request $request)
    {
        $client_id = $request->client_id;
        // ยังไม่เลือกลูกค้า หรือลูกค้าไม่มีข้อมูลหน่วยงาน ให้คืนรายการว่าง
        $ClientLocation = Client::where('user_id', $client_id)->where('parent_id', parentId())->with('location')
            ->first()
            ?->location
            ?->pluck('site_name', 'id');
        $location_option = '<option value="">' . __('Select Site Name') . '</option>';
        if (!empty($ClientLocation)) {
            foreach ($ClientLocation as $key => $value) {
                $location_option .= '<option value="' . $key . '">' . $value . '</option>';
            }
        }
        return response()->json(['location_option' => $location_option]);
    }

    public function invoicePaymentCreate($invoice_id)
    {
        $invoice = Invoice::where('parent_id', parentId())->find($invoice_id);
        if (!$invoice) {
            return redirect()->route('invoice.index')->with('error', __('Invoice not found.'));
        }
        $paymentMethod = \App\Support\PaymentMethodCatalog::options(parentId());
        $InvoicePaymentData = $invoice->InvoicePaymentData();

        if (auth()->user()->type == 'owner') {
            return view('invoice.payment', compact('invoice_id', 'invoice', 'InvoicePaymentData', 'paymentMethod'));
        } else {
            return view('invoice.customer_payment', compact('invoice_id', 'invoice', 'InvoicePaymentData', 'paymentMethod'));
        }
    }

    public function invoicePaymentStore(Request $request, $invoice_id)
    {
        if (\Auth::user()->can('invoice payment')) {
            $invoice = Invoice::where('parent_id', parentId())->find($invoice_id);
            if (!$invoice) {
                return redirect()->route('invoice.index')->with('error', __('Invoice not found.'));
            }
            $InvoicePaymentData = $invoice->InvoicePaymentData();
            $dueAmount = $InvoicePaymentData['due_amount1'];
            $validator = \Validator::make(
                $request->all(),
                [
                    'payment_date' => 'required',
                    'amount' => 'required|numeric|min:1|max:' . $dueAmount,
                    'payment_type' => 'required|in:' . implode(',', \App\Support\PaymentMethodCatalog::acceptedValues(parentId())),
                ],

            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }

            if (!empty($request->receipt)) {
                $receiptFilenameWithExt = $request->file('receipt')->getClientOriginalName();
                $receiptFilename = pathinfo($receiptFilenameWithExt, PATHINFO_FILENAME);
                $receiptExtension = $request->file('receipt')->getClientOriginalExtension();
                $receiptFileName = $receiptFilename . '_' . time() . '.' . $receiptExtension;
                
                $request->file('receipt')->storeAs('upload/receipt', $receiptFileName, 'public');
            }

            $payment = new InvoicePayment();
            $payment->invoice_id = $invoice_id;
            $payment->transaction_id = md5(time());
            $payment->payment_type = $request->payment_type;
            $payment->amount = $request->amount;
            $payment->payment_date = $request->payment_date;
            $payment->payment_status = 'Success';
            $payment->notes = $request->notes;
            $payment->parent_id = parentId();
            $payment->save();

            $module = 'payment_create';
            $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
            if (!empty($notification)) {
                $notificationResponse = MessageReplace($notification, $invoice->id);

                $data['subject'] = $notificationResponse['subject'];
                $data['message'] = $notificationResponse['message'];
                $data['module'] = $module;
                $data['logo'] = $setting['company_logo'];
                $to = $invoice->clients->email;

                if ($notification->enabled_email == 1) {
                    $response = commonEmailSend($to, $data);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }

                if ($notification->enabled_sms == 1) {
                    $twilio_sid = getSettingsValByName('twilio_sid');
                    if (!empty($twilio_sid)) {
                        send_twilio_msg($request->phone_number, $notificationResponse['sms_message']);
                    }
                }
            }

            return redirect()->back()->with('success', __('Invoice payment successfully added.') . '</br>' . $errorMessage);
        } else {
            return redirect()->back()->with('error', __('Permission Denied!'));
        }
    }

    public function invoicePaymentDestroy($invoice_id, $id)
    {
        if (\Auth::user()->can('delete invoice payment')) {
            $payment = InvoicePayment::where('parent_id', parentId())->find($id);
            if (!$payment) {
                return redirect()->back()->with('error', __('Invoice payment not found.'));
            }
            $payment->delete();
            return redirect()->back()->with('success', __('Invoice payment successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied!'));
        }
    }



    public function paymentSettings()
    {
        return invoicePaymentSettings(parentId());
    }

    public function banktransferPayment(Request $request, $id)
    {
        $invoiceId = decrypt($id);
        $validator = \Validator::make(
            $request->all(),
            [
                'receipt' => 'required',
                'amount' => 'required',
            ]
        );
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();

            return redirect()->back()->with('error', $messages->first());
        }

        $invoice = Invoice::find($invoiceId);
        $transactionID = uniqid('', true);

        $payment['invoice_id'] = $invoice->id;
        $payment['transaction_id'] = $transactionID;
        $payment['payment_type'] = 'Bank Transfer';
        $payment['amount'] = $request->amount;
        $payment['notes'] = $request->notes;
        $payment['payment_status'] = 'pending';

        if (!empty($request->receipt)) {
            $tenantFilenameWithExt = $request->file('receipt')->getClientOriginalName();
            $tenantFilename = pathinfo($tenantFilenameWithExt, PATHINFO_FILENAME);
            $tenantExtension = $request->file('receipt')->getClientOriginalExtension();
            $tenantFileName = $tenantFilename . '_' . time() . '.' . $tenantExtension;
            
            $request->file('receipt')->storeAs('upload/receipt', $tenantFileName, 'public');
            $payment['receipt'] = $tenantFileName;
        }

        InvoicePayment::addPayment($payment);
        return redirect()->back()->with('success', __('Invoice payment successfully completed.'));
    }

    public function invoicePaymentStatus(Request $request, $id, $status)
    {
        $order = InvoicePayment::find($id);
        if ($status == 'accept') {
            $order->payment_status = 'Success';
            $order->save();
        } else {
            $order->payment_status = 'Reject';
            $order->save();
        }
        return redirect()->back()->with('success', __('Invoice payment status is ' . $status));
    }

    /* Store Invoice Payment Strip */
    public function InvoiceStripePayment(Request $request, $ids)
    {
        $settings = $this->paymentSettings();
        $id = decrypt($ids);
        $invoice = Invoice::find($id);
        $amount = $request->amount;
        if ($invoice) {
            try {
                $transactionID = uniqid('', true);
                Stripe\Stripe::setApiKey($settings['STRIPE_SECRET']);
                $data = Stripe\Charge::create(
                    [
                        "amount" => 100 * $amount,
                        "currency" => $settings['CURRENCY'],
                        "source" => $request->stripeToken,
                        "description" => " Invoice - " . invoicePrefix() . $invoice->id,
                        "metadata" => ["order_id" => $transactionID],
                        'shipping' => [
                            'name' => $request->name,
                            'address' => [
                                'line1' => $request->state ?? 'NA',
                                'city' => $request->city ?? 'NA',
                                'postal_code' => $request->zipcode ?? '000000',
                                'country' => $request->country ?? 'NA',
                            ]
                        ],
                    ]
                );

                if ($data['amount_refunded'] == 0 && empty($data['failure_code']) && $data['paid'] == 1 && $data['captured'] == 1) {

                    if ($data['status'] == 'succeeded') {

                        $payment['invoice_id'] = $invoice->id;
                        $payment['transaction_id'] = $transactionID;
                        $payment['payment_type'] = 'Stripe';
                        $payment['amount'] = $amount;
                        $payment['notes'] = $request->notes;
                        $payment['payment_status'] = 'Success';
                        $payment['receipt'] = '';
                        InvoicePayment::addPayment($payment);

                        return redirect()->back()->with('success', __('Invoice payment successfully completed.'));
                    } else {
                        return redirect()->back()->with('error', __('Your payment has failed.'));
                    }
                } else {
                    return redirect()->back()->with('error', __('Transaction has been failed.'));
                }
            } catch (\Exception $e) {
                return redirect()->back()->with('error', __($e->getMessage()));
            }
        } else {
            return redirect()->back()->with('error', __('Invoice is deleted.'));
        }
    }

    /* Store Invoice Payment Paypal */
    public function invoicePaypal(Request $request, $id)
    {
        $invoiceId = decrypt($id);
        $paypalSetting = $this->paymentSettings();

        if ($paypalSetting['paypal_mode'] == 'live') {
            config([
                'paypal.live.client_id' => isset($paypalSetting['paypal_client_id']) ? $paypalSetting['paypal_client_id'] : '',
                'paypal.live.client_secret' => isset($paypalSetting['paypal_secret_key']) ? $paypalSetting['paypal_secret_key'] : '',
                'paypal.mode' => isset($paypalSetting['paypal_mode']) ? $paypalSetting['paypal_mode'] : '',
                'paypal.currency' => isset($paypalSetting['CURRENCY']) ? $paypalSetting['CURRENCY'] : '',
            ]);
        } else {
            config([
                'paypal.sandbox.client_id' => isset($paypalSetting['paypal_client_id']) ? $paypalSetting['paypal_client_id'] : '',
                'paypal.sandbox.client_secret' => isset($paypalSetting['paypal_secret_key']) ? $paypalSetting['paypal_secret_key'] : '',
                'paypal.mode' => isset($paypalSetting['paypal_mode']) ? $paypalSetting['paypal_mode'] : '',
                'paypal.currency' => isset($paypalSetting['CURRENCY']) ? $paypalSetting['CURRENCY'] : '',
            ]);
        }

        $provider = new PayPalClient;
        $provider->setApiCredentials(config('paypal'));

        $paypalToken = $provider->getAccessToken();

        $response = $provider->createOrder([
            "intent" => "CAPTURE",
            "application_context" => [
                "return_url" => route('invoice.paypal.status', [$invoiceId, 'success'], ['amount' => $request->amount]),
                "cancel_url" => route('invoice.paypal.status', [$invoiceId, 'cancel'], ['amount' => $request->amount]),
            ],
            "purchase_units" => [
                0 => [
                    "amount" => [
                        "currency_code" => isset($paypalSetting['CURRENCY']) ? $paypalSetting['CURRENCY'] : '',
                        "value" => $request->amount
                    ]
                ]
            ]
        ]);
        if (isset($response['id']) && $response['id'] != null) {
            // redirect to approve href
            foreach ($response['links'] as $links) {
                if ($links['rel'] == 'approve') {
                    return redirect()->away($links['href']);
                }
            }
            return redirect()
                ->back()
                ->with('error', 'Something went wrong.');
        } else {
            return redirect()
                ->back()
                ->with('error', $response['message'] ?? 'Something went wrong.');
        }
    }

    public function invoicePaypalStatus(Request $request, $invoiceId, $status)
    {
        if ($status == 'success') {

            $provider = new PayPalClient;
            $provider->setApiCredentials(config('paypal'));
            $provider->getAccessToken();
            $transactionID = uniqid('', true);
            $invoice = Invoice::find($invoiceId);
            $response = $provider->capturePaymentOrder($request['token']);
            if (isset($response['status']) && $response['status'] == 'COMPLETED') {

                $payment['invoice_id'] = $invoiceId;
                $payment['transaction_id'] = $transactionID;
                $payment['payment_type'] = 'Paypal';
                $payment['amount'] = $request->amount;
                $payment['notes'] = $request->notes;
                $payment['payment_status'] = 'Success';
                $payment['receipt'] = '';
                InvoicePayment::addPayment($payment);

                return redirect()->back()->with('success', __('Invoice payment successfully completed.'));
            } else {
                return redirect()
                    ->back()
                    ->with('error', $response['message'] ?? __('Something went wrong.'));
            }
        } else {
            return redirect()
                ->back()
                ->with('error', __('Transaction has been failed.'));
        }
    }

    /* Store Invoice Payment Flutterwave */
    public function invoiceFlutterwave(Request $request, $invoice_id, $pay_id)
    {
        $invoiceID = decrypt($invoice_id);
        $invoice = Invoice::find($invoiceID);
        $paymentSetting = $this->paymentSettings();

        if ($invoice) {
            try {
                $detail = [
                    'txref' => $pay_id,
                    'SECKEY' => $paymentSetting['flutterwave_secret_key'],
                ];
                $url = "https://api.ravepay.co/flwv3-pug/getpaidx/api/v2/verify";
                $headersData = ['Content-Type' => 'application/json'];
                $bodyData = \Unirest\Request\Body::json($detail);
                $responseData = \Unirest\Request::post($url, $headersData, $bodyData);

                if (!empty($responseData)) {
                    $responseData = json_decode($responseData->raw_body, true);
                }

                if (isset($responseData['status']) && $responseData['status'] == 'success') {
                    $amountPaid = $responseData['data']['amount'];
                    $expectedAmount = $request->query('amount'); // Get amount from request

                    if ($amountPaid < $expectedAmount) {
                        return redirect()->back()->with('error', __('Payment amount mismatch! Expected: ') . $expectedAmount);
                    }

                    $invoiceTransId = uniqid('', true);

                    $payment['invoice_id'] = $invoice->id;
                    $payment['transaction_id'] = $invoiceTransId;
                    $payment['payment_type'] = 'Flutterwave';
                    $payment['amount'] = $amountPaid;
                    $payment['notes'] = $request->notes;
                    $payment['payment_status'] = 'Success';
                    $payment['receipt'] = '';
                    InvoicePayment::addPayment($payment);

                    return redirect()->back()->with('success', __('Invoice payment successfully completed.'));
                } else {
                    return redirect()->back()->with('error', __('Transaction failed!'));
                }
            } catch (\Exception $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }
        }
    }

    /* Store Invoice Payment Paystack */
    public function invoicePaystack(Request $request, $ids)
    {
        $payment_setting = $this->paymentSettings();
        $currency = $payment_setting['CURRENCY'] ?? 'USD';
        $id = Crypt::decrypt($ids);
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return response()->json([
                'flag' => 0,
                'message' => __('Invoice not found.')
            ]);
        }

        $amount = $request->amount;
        if ($amount <= 0) {
            return response()->json([
                'flag' => 0,
                'message' => __('Amount must be greater than 0.')
            ]);
        }

        return response()->json([
            'flag' => 1,
            'email' => auth()->user()->email,
            'total_price' => $amount,
            'currency' => $currency,
        ]);
    }

    public function invoicePaystackStatus(Request $request, $pay_id, $invoice_id_encrypted)
    {
        try {
            $invoice = Invoice::find(Crypt::decrypt($invoice_id_encrypted));
            if (!$invoice) {
                return redirect()->back()->with('error', __('Invoice not found.'));
            }

            $secretKey = $this->paymentSettings()['paystack_secret_key'] ?? '';
            $verifyUrl = "https://api.paystack.co/transaction/verify/$pay_id";

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $verifyUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secretKey],
            ]);
            $response = curl_exec($ch);
            curl_close($ch);
            $result = $response ? json_decode($response, true) : [];

            if (!($result['status'] ?? false) || ($result['data']['status'] !== 'success')) {
                return redirect()->back()->with('error', __('Transaction failed or cancelled.'));
            }

            $payment['invoice_id'] = $invoice->id;
            $payment['transaction_id'] = uniqid('', true);
            $payment['payment_type'] = 'Paystack';
            $payment['amount'] = $result['data']['amount'] / 100;
            $payment['notes'] = $request->notes;
            $payment['payment_status'] = 'Success';
            $payment['receipt'] = '';
            InvoicePayment::addPayment($payment);

            return redirect()->back()->with('success', __('Invoice payment successfully completed.'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', __('Something went wrong while verifying the payment.'));
        }
    }
}
