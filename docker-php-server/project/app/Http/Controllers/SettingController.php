<?php

namespace App\Http\Controllers;

use App\Models\Custom;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FAQRCode\Google2FA;

class SettingController extends Controller
{

    //    ---------------------- Account --------------------------------------------------------
    public function index()
    {
        $loginUser = \Auth::user();
        $settings = settings();
        $timezones = config('timezones');
        return view('settings.index', compact('loginUser', 'settings', 'timezones'));
    }

    public function accountData(Request $request)
    {
        $loginUser = \Auth::user();
        $user = User::find($loginUser->id);
        $validator = \Validator::make(
            $request->all(),
            [
                'name' => 'required',
                'email' => 'required|email|unique:users,email,' . $user->id,
            ]
        );
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }


        if ($request->hasFile('profile')) {
            $filenameWithExt = $request->file('profile')->getClientOriginalName();
            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
            $extension = $request->file('profile')->getClientOriginalExtension();
            $fileNameToStore = $filename . '_' . time() . '.' . $extension;

            if (\File::exists(storage_path('app/public/upload/profile/' . $loginUser->avatar))) {
                \File::delete(storage_path('app/public/upload/profile/' . $loginUser->avatar));
            }

            $request->file('profile')->storeAs('upload/profile', $fileNameToStore, 'public');
        }

        if (!empty($request->profile)) {
            $user->profile = $fileNameToStore;
        }
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone_number = $request->phone_number;
        $user->save();


        return redirect()->back()->with('success', __('User profile settings successfully updated.'))->with('tab', 'user_profile_settings');
    }

    public function accountDelete(Request $request)
    {
        $loginUser = \Auth::user();
        $loginUser->delete();

        return redirect()->back()->with('success', 'Your account successfully deleted.');
    }

    //    ---------------------- Password --------------------------------------------------------



    public function passwordData(Request $request)
    {
        if (\Auth::Check()) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'current_password' => 'required',
                    'new_password' => 'required|min:8',
                    'confirm_password' => 'required|same:new_password',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }
            $loginUser = \Auth::user();
            $data = $request->All();

            $current_password = $loginUser->password;
            if (Hash::check($data['current_password'], $current_password)) {
                $user_id = $loginUser->id;
                $user = User::find($user_id);
                $user->password = Hash::make($data['new_password']);
                ;
                $user->save();

                return redirect()->back()->with('success', __('Password successfully updated.'))->with('tab', 'password_settings');
            } else {
                return redirect()->back()->with('error', __('Please enter valid current password.'))->with('tab', 'password_settings');
            }
        } else {
            return redirect()->back()->with('error', __('Invalid user.'))->with('tab', 'password_settings');
        }
    }

    //    ---------------------- General --------------------------------------------------------


    public function generalData_old(Request $request)
    {

        if (\Auth::user()->type == 'super admin') {

            $validator = \Validator::make(
                $request->all(),
                [
                    'application_name' => 'required',
                ]
            );

            if ($request->logo) {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'logo' => 'required|mimes:png',
                    ]
                );
            }

            if ($request->landing_logo) {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'landing_logo' => 'required|mimes:png',
                    ]
                );
            }

            if ($request->favicon) {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'favicon' => 'required|mimes:png',
                    ]
                );
            }

            if ($request->light_logo) {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'light_logo' => 'required|mimes:png',
                    ]
                );
            }


            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }

            if (!empty($request->application_name)) {
                $array = [
                    'APP_NAME' => $request->application_name,
                ];
                Custom::setCommon($array);
            }


            if ($request->logo) {
                $superadminLogoName = 'logo.png';
                $request->file('logo')->storeAs('upload/logo', $superadminLogoName, 'public');
            }

            if ($request->landing_logo) {
                $superadminLandLogoName = 'landing_logo.png';
                $request->file('landing_logo')->storeAs('upload/logo', $superadminLandLogoName, 'public');
                // Copy to public/upload/logo for login/landing page (asset path)
                $storedPath = storage_path('app/public/upload/logo/' . $superadminLandLogoName);
                $publicPath = public_path('upload/logo/' . $superadminLandLogoName);
                if (!is_dir(dirname($publicPath))) {
                    @mkdir(dirname($publicPath), 0755, true);
                }
                if (file_exists($storedPath)) {
                    @copy($storedPath, $publicPath);
                }
            }

            if ($request->favicon) {
                $superadminFavicon = 'favicon.png';
                $request->file('favicon')->storeAs('upload/logo', $superadminFavicon, 'public');
            }
            if ($request->light_logo) {
                $superadminLightLogo = 'light_logo.png';
                $request->file('light_logo')->storeAs('upload/logo', $superadminLightLogo, 'public');
            }

            if (isset($request->landing_page)) {
                $themeSettings['landing_page'] = $request->landing_page;
            } else {
                $themeSettings['landing_page'] = 'off';
            }

            if (isset($request->register_page)) {
                $themeSettings['register_page'] = $request->register_page;
            } else {
                $themeSettings['register_page'] = 'off';
            }

            if (isset($request->owner_email_verification)) {
                $themeSettings['owner_email_verification'] = $request->owner_email_verification;
            } else {
                $themeSettings['owner_email_verification'] = 'off';
            }
            $themeSettings['pricing_feature'] = $request->pricing_feature;


            foreach ($themeSettings as $key => $val) {
                \DB::insert(
                    'insert into settings (`value`, `name`,`type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $val,
                        $key,
                        'common',
                        parentId(),
                    ]
                );
            }
        } elseif (\Auth::user()->type == 'owner') {
            $validator = \Validator::make(
                $request->all(),
                [
                    'application_name' => 'required',
                ]
            );

            if ($request->logo) {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'logo' => 'required|mimes:png',
                    ]
                );
            }

            if ($request->favicon) {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'favicon' => 'required|mimes:png',
                    ]
                );
            }

            if ($request->light_logo) {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'light_logo' => 'required|mimes:png',
                    ]
                );
            }

            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }


            if (!empty($request->application_name)) {
                \DB::insert(
                    'insert into settings (`value`, `name`,`parent_id`) values (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $request->application_name,
                        'app_name',
                        parentId(),
                    ]
                );
            }


            if ($request->logo) {
                $ownerLogoName = parentId() . '_logo.png';
                $request->file('logo')->storeAs('upload/logo', $ownerLogoName, 'public');

                \DB::insert(
                    'insert into settings (`value`, `name`,`parent_id`) values (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $ownerLogoName,
                        'company_logo',
                        parentId(),
                    ]
                );
            }

            if ($request->favicon) {
                $ownerFaviconName = parentId() . '_favicon.png';
                $request->file('favicon')->storeAs('upload/logo', $ownerFaviconName, 'public');

                \DB::insert(
                    'insert into settings (`value`, `name`,`parent_id`) values (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $ownerFaviconName,
                        'company_favicon',
                        parentId(),
                    ]
                );
            }

            if ($request->light_logo) {
                $ownerLightLogoName = parentId() . '_light_logo.png';
                $request->file('light_logo')->storeAs('upload/logo', $ownerLightLogoName, 'public');

                \DB::insert(
                    'insert into settings (`value`, `name`,`parent_id`) values (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $ownerLightLogoName,
                        'light_logo',
                        parentId(),
                    ]
                );
            }
        } else {
            return redirect()->back()->with('error', __('Permission denied.'))->with('tab', 'general_settings');
        }


        return redirect()->back()->with('success', __('General setting successfully saved.'))->with('tab', 'general_settings');
    }
    public function generalData(Request $request)
    {

        $user = \Auth::user();
        $userType = $user->type;
        $parentId = parentId(); // Assume 1 for super admin

        $validator = \Validator::make($request->all(), [
            'application_name' => 'required',
        ]);

        $fileFields = ['logo', 'favicon', 'light_logo', 'landing_logo'];


        // Add file validation for each file field
        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $validator->addRules([$field => 'mimes:png']);
            }
        }

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        // Save App Name
        if (!empty($request->application_name)) {
            Custom::setCommon(['APP_NAME' => $request->application_name]);

            \DB::insert(
                'INSERT INTO settings (`value`, `name`, `parent_id`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                [$request->application_name, 'app_name', $parentId]
            );
        }

        // Save Copyright
        if (!empty($request->copyright)) {
            \DB::insert(
                'INSERT INTO settings (`value`, `name`, `parent_id`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                [$request->copyright, 'copyright', $parentId]
            );
        }

        // Upload and store logo file names in DB
        foreach ($fileFields as $key => $field) {
            if ($request->hasFile($field)) {
                $filename = ($userType === 'super admin') ? $field . '.png' : $parentId . '_' . $field . '.png';
                $settingKey = ($userType === 'super admin') ? $field : 'company_' . $field;
                $request->file($field)->storeAs('upload/logo', $filename, 'public');

                \DB::insert(
                    'INSERT INTO settings (`value`, `name`, `parent_id`) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                    [$filename, $settingKey, $parentId]
                );
            }
        }

        // Extra toggles for super admin
        if ($userType === 'super admin') {
            $toggles = [
                'landing_page' => $request->landing_page ?? 'off',
                'register_page' => $request->register_page ?? 'off',
                'owner_email_verification' => $request->owner_email_verification ?? 'off',
                'pricing_feature' => $request->pricing_feature,
            ];

            foreach ($toggles as $key => $val) {
                \DB::insert(
                    'INSERT INTO settings (`value`, `name`, `type`, `parent_id`) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                    [$val, $key, 'common', $parentId]
                );
            }
        }

        return redirect()->back()
            ->with('success', __('General setting successfully saved.'))
            ->with('tab', 'general_settings');
    }

    //    ---------------------- SMTP --------------------------------------------------------



    public function smtpData(Request $request)
    {
        if (\Auth::Check()) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'sender_name' => 'required',
                    'sender_email' => 'required',
                    'server_driver' => 'required',
                    'server_host' => 'required',
                    'server_port' => 'required',
                    'server_username' => 'required',
                    'server_password' => 'required',
                    'server_encryption' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }

            $smtpArray = [
                'FROM_NAME' => $request->sender_name,
                'FROM_EMAIL' => $request->sender_email,
                'SERVER_DRIVER' => $request->server_driver,
                'SERVER_HOST' => $request->server_host,
                'SERVER_PORT' => $request->server_port,
                'SERVER_USERNAME' => $request->server_username,
                'SERVER_PASSWORD' => $request->server_password,
                'SERVER_ENCRYPTION' => $request->server_encryption,
            ];
            foreach ($smtpArray as $key => $val) {
                if (!empty($val)) {
                    \DB::insert(
                        'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                        [
                            $val,
                            $key,
                            'smtp',
                            parentId(),
                        ]
                    );
                }
            }

            return redirect()->back()->with('success', __('SMTP settings successfully saved.'))->with('tab', 'email_SMTP_settings');
        } else {
            return redirect()->back()->with('error', __('Invalid user.'))->with('tab', 'email_SMTP_settings');
        }
    }

    public function smtpTest(Request $request)
    {
        return view('settings.testmail');
    }

    public function smtpTestMailSend(Request $request)
    {
        if (\Auth::check()) {
            $to = $request->email;
            $errorMessage = '';
            // Data for email
            $data = [
                'module' => 'test_mail',
                'subject' => 'Test Mail',
                'message' => __('This is a test mail.'),
            ];

            // Send email
            $response = sendEmail($to, $data);
            if ($response['status'] == 'error') {
                $errorMessage = $response['message'];
                return redirect()->back()->with('error', $errorMessage)->with('tab', 'email_SMTP_settings');
                ;
            } else {
                $errorMessage = $response['message'];
                return redirect()->back()->with('success', $errorMessage)->with('tab', 'email_SMTP_settings');
                ;
            }
        }
    }

    //    ---------------------- Payment --------------------------------------------------------



    public function paymentData(Request $request)
    {
        $validator = \Validator::make(
            $request->all(),
            [
                'CURRENCY' => 'required',
                'CURRENCY_SYMBOL' => 'required',
            ]
        );
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }

        $currencyArray = [
            'CURRENCY' => $request->CURRENCY,
            'CURRENCY_SYMBOL' => $request->CURRENCY_SYMBOL,
            'bank_transfer_payment' => $request->bank_transfer_payment ?? 'off',
            'STRIPE_PAYMENT' => $request->stripe_payment ?? 'off',
            'paypal_payment' => $request->paypal_payment ?? 'off',
            'flutterwave_payment' => $request->flutterwave_payment ?? 'off',

        ];
        foreach ($currencyArray as $key => $val) {
            \DB::insert(
                'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                [
                    $val,
                    $key,
                    'payment',
                    parentId(),
                ]
            );
        }

        //        For Bank Transfer Settings
        if (isset($request->bank_transfer_payment)) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'bank_name' => 'required',
                    'bank_holder_name' => 'required',
                    'bank_account_number' => 'required',
                    'bank_ifsc_code' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }

            $bankArray = [
                'bank_transfer_payment' => $request->bank_transfer_payment ?? 'off',
                'bank_name' => $request->bank_name,
                'bank_holder_name' => $request->bank_holder_name,
                'bank_account_number' => $request->bank_account_number,
                'bank_ifsc_code' => $request->bank_ifsc_code,
                'bank_other_details' => !empty($request->bank_other_details) ? $request->bank_other_details : '',
            ];

            foreach ($bankArray as $key => $val) {
                \DB::insert(
                    'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $val,
                        $key,
                        'payment',
                        parentId(),
                    ]
                );
            }
        }

        // For Strip Settings
        if (isset($request->stripe_payment)) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'stripe_key' => 'required',
                    'stripe_secret' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }

            $stripeArray = [
                'STRIPE_PAYMENT' => $request->stripe_payment ?? 'off',
                'STRIPE_KEY' => $request->stripe_key,
                'STRIPE_SECRET' => $request->stripe_secret,
            ];

            foreach ($stripeArray as $key => $val) {
                \DB::insert(
                    'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $val,
                        $key,
                        'payment',
                        parentId(),
                    ]
                );
            }
        }


        // For Paypal Settings
        if (isset($request->paypal_payment)) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'paypal_mode' => 'required',
                    'paypal_client_id' => 'required',
                    'paypal_secret_key' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }

            $paypalArray = [
                'paypal_payment' => $request->paypal_payment ?? 'off',
                'paypal_mode' => $request->paypal_mode,
                'paypal_client_id' => $request->paypal_client_id,
                'paypal_secret_key' => $request->paypal_secret_key,
            ];

            foreach ($paypalArray as $key => $val) {
                if (!empty($val)) {
                    \DB::insert(
                        'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                        [
                            $val,
                            $key,
                            'payment',
                            parentId(),
                        ]
                    );
                }
            }
        }


        // For Flutterwave Settings
        if (isset($request->flutterwave_payment)) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'flutterwave_public_key' => 'required',
                    'flutterwave_secret_key' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }

            $flutterwaveArray = [
                'flutterwave_payment' => $request->flutterwave_payment ?? 'off',
                'flutterwave_public_key' => $request->flutterwave_public_key,
                'flutterwave_secret_key' => $request->flutterwave_secret_key,
            ];

            foreach ($flutterwaveArray as $key => $val) {
                if (!empty($val)) {
                    \DB::insert(
                        'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                        [
                            $val,
                            $key,
                            'payment',
                            parentId(),
                        ]
                    );
                }
            }

            // For paystack Settings
            if (isset($request->paystack_payment)) {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'paystack_public_key' => 'required',
                        'paystack_secret_key' => 'required',
                    ]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();
                    return redirect()->back()->with('error', $messages->first());
                }

                $paystackArray = [
                    'paystack_payment' => $request->paystack_payment ?? 'off',
                    'paystack_public_key' => $request->paystack_public_key,
                    'paystack_secret_key' => $request->paystack_secret_key,
                ];

                foreach ($paystackArray as $key => $val) {
                    if (!empty($val)) {

                        \DB::insert(
                            'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                            [
                                $val,
                                $key,
                                'payment',
                                parentId(),
                            ]
                        );
                    }
                }
            }
        }


        return redirect()->back()->with('success', __('Payment successfully saved.'))->with('tab', 'payment_settings');
    }

    //    ---------------------- Company  --------------------------------------------------------



    public function companyData(Request $request)
    {
        $validator = \Validator::make(
            $request->all(),
            [
                'company_name' => 'required',
                'company_email' => 'required',
                'company_phone' => 'required',
                'company_address' => 'required',
                'timezone' => 'required',
            ]
        );
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();

            return redirect()->back()->with('error', $messages->first());
        }

        $settings = $request->all();
        unset($settings['_token']);

        $allowEmpty = ['quotation_contact_person', 'company_tax_id', 'quotation_footer_note_1', 'quotation_footer_note_2', 'quotation_footer_note_3', 'quotation_footer_note_4'];
        foreach ($settings as $key => $val) {
            if (!empty($val) || in_array($key, $allowEmpty)) {
                \DB::insert(
                    'insert into settings (`value`, `name`,`parent_id`) values (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $val ?? '',
                        $key,
                        parentId(),
                    ]
                );
            }
        }
        return redirect()->back()->with('success', __('Company setting successfully saved.'))->with('tab', 'company_settings');
    }

    //    ---------------------- Language --------------------------------------------------------

    public function lanquageChange($lang)
    {
        $user = \Auth::user();
        $user->lang = $lang;
        $user->save();

        return redirect()->back()->with('success', __('Language successfully changed.'));
    }

    public function themeSettings(Request $request)
    {
        // dd($request);
        $themeSettings = $request->all();
        unset($themeSettings['_token']);

        foreach ($themeSettings as $key => $val) {
            if (!empty($val)) {
                \DB::insert(
                    'insert into settings (`value`, `name`,`type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $val,
                        $key,
                        'common',
                        parentId(),
                    ]
                );
            }
        }

        return redirect()->back()->with('success', __('Theme settings save successfully.'));
    }

    //    ---------------------- SEO Settings --------------------------------------------------------



    public function siteSEOData(Request $request)
    {

        $validator = \Validator::make(
            $request->all(),
            [
                'meta_seo_title' => 'required',
                'meta_seo_keyword' => 'required',
                'meta_seo_description' => 'required',
            ]
        );
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }

        $settings = $request->all();
        unset($settings['_token']);
        if ($request->meta_seo_image) {
            $seoFilenameWithExt = $request->file('meta_seo_image')->getClientOriginalName();
            $seoFilename = pathinfo($seoFilenameWithExt, PATHINFO_FILENAME);
            $supportExtension = $request->file('meta_seo_image')->getClientOriginalExtension();
            $seoFileName = $seoFilename . '_' . time() . '.' . $supportExtension;

            $request->file('meta_seo_image')->storeAs('upload/seo', $seoFileName, 'public');

            \DB::insert(
                'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                [
                    $seoFileName,
                    'meta_seo_image',
                    'SEO',
                    parentId(),
                ]
            );
        }
        unset($settings['meta_seo_image']);
        foreach ($settings as $key => $val) {
            if (!empty($val)) {
                \DB::insert(
                    'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $val,
                        $key,
                        'SEO',
                        parentId(),
                    ]
                );
            }
        }

        return redirect()->back()->with('success', __('Site SEO settings save successfully.'))->with('tab', 'site_SEO_settings');
    }

    // ---------------------- Google ReCaptcha Settings ---------------------------------------------
    public function googleRecaptchaData(Request $request)
    {

        $validator = \Validator::make(
            $request->all(),
            [
                'recaptcha_key' => 'required',
                'recaptcha_secret' => 'required',
            ]
        );
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }

        $settings = $request->all();
        unset($settings['_token']);

        $recaptchaArray = [
            'google_recaptcha' => $request->google_recaptcha ?? 'off',
            'recaptcha_key' => $request->recaptcha_key,
            'recaptcha_secret' => $request->recaptcha_secret,
        ];

        foreach ($recaptchaArray as $key => $val) {
            if (!empty($val)) {
                \DB::insert(
                    'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $val,
                        $key,
                        'recaptcha',
                        parentId(),
                    ]
                );
            }
        }

        return redirect()->back()->with('success', __('Google Recaptcha settings save successfully.'))->with('tab', 'google_recaptcha_settings');
    }

    // ---------------------- Google Maps API key ---------------------------------------------
    public function googleMapsData(Request $request)
    {
        $user = \Auth::user();
        if (! $user->can('manage general settings') && ! $user->can('manage company settings')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $value = trim((string) $request->input('google_maps_api_key', ''));

        \DB::insert(
            'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
            [
                $value,
                'google_maps_api_key',
                'google_maps',
                parentId(),
            ]
        );

        return redirect()->back()->with('success', __('Google Map settings saved successfully.'))->with('tab', 'google_maps_settings');
    }

    // ---------------------- Footer Setting ---------------------------------------------
    public function footerSetting(Request $request)
    {
        if (!Auth::user()->can('manage footer')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $loginUser = Auth::user();
        $pages = Page::where('enabled', 1)->pluck('title', 'id');
        return view('home_pages.footerSetting', compact('loginUser', 'pages'));
    }

    public function footerData(Request $request)
    {
        $settings = $request->all();
        unset($settings['_token']);
        unset($settings['tab']);
        foreach ($settings as $s_key => $s_value) {
            if (in_array($s_key, ['footer_column_1_pages', 'footer_column_2_pages', 'footer_column_3_pages', 'footer_column_4_pages'])) {
                $s_value = json_encode($s_value);
            }
            if (!empty($s_value)) {
                \DB::insert(
                    'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                    [
                        $s_value,
                        $s_key,
                        'footer',
                        parentId(),
                    ]
                );
            }
        }

        return redirect()->back()->with('success', __('Footer settings save successfully.'))->with('tab', $request->tab);
    }


    // ---------------------- 2FA Setting --------------------------------
    public function twofaEnable(Request $request)
    {
        $google2fa = new Google2FA();

        // retrieve secret from the session
        $secret = session("2fa_secret");
        $user = Auth::user();
        if ($google2fa->verify($request->input('otp'), $secret)) {
            // store the secret in the user profile
            // this will enable 2FA for this user
            $user->twofa_secret = $secret;
            $user->save();

            // avoid double OTP check
            session(["2fa_checked" => true]);
            session()->forget(['2fa_secret', '2fa_pending_user']);

            return redirect()->back()->with('success', __('2 FA successfully enabled.'));
        }

        throw ValidationException::withMessages(['otp' => 'Incorrect value. Please try again...']);
    }


    // ---------------------- Twilio Setting --------------------------------
    public function twilio(Request $request)
    {
        if (!\Auth::check()) {
            return redirect()->back()->with('error', __('Invalid user.'));
        }

        $validator = \Validator::make($request->all(), [
            'twilio_sid' => 'required',
            'twilio_token' => 'required',
            'twilio_from_number' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->messages()->first());
        }

        foreach (['twilio_sid', 'twilio_token', 'twilio_from_number'] as $key) {
            \DB::insert(
                'INSERT INTO settings (`value`, `name`, `parent_id`) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                [$request->$key, $key, parentId()]
            );
        }

        return redirect()->back()->with('success', 'twilio settings updated successfully.')->with('tab', 'twilio');
    }


    // ---------------------- Contract Setting --------------------------------
    public function Contract(Request $request)
    {
        if (!\Auth::user()->can('manage contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'contract' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->messages()->first());
        }

        \DB::insert(
            'INSERT INTO settings (`value`, `name`, `parent_id`) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [$request->contract, 'contract', parentId()]
        );


        return redirect()->back()->with('success', 'Contract updated successfully.')->with('tab', 'contract');
    }

    // ---------------------- Marketing Settings (MK-07) ----------------------
    /** วงเงินใบเบิกที่ต้องส่งผู้บริหาร (0 = ส่งทุกใบ, เว้นว่าง = ค่าเริ่มต้น) */
    public function warehouseData(Request $request)
    {
        abort_unless(\Auth::user()->can('manage general settings'), 403, __('Permission Denied.'));

        $key = 'warehouse_requisition_executive_threshold';
        $validator = \Validator::make($request->all(), [
            $key => 'nullable|numeric|min:0|max:999999999',
            'warehouse_pre_reorder_multiplier' => 'nullable|numeric|min:' . \App\Support\WarehousePolicySettings::MIN_PRE_REORDER_MULTIPLIER . '|max:' . \App\Support\WarehousePolicySettings::MAX_PRE_REORDER_MULTIPLIER,
            'requisition_deduction_weekly_cap' => 'nullable|numeric|min:1|max:99999999',
            'requisition_deduction_monthly_cap' => 'nullable|numeric|min:1|max:99999999',
            'notify_hr_on_site_requisition' => 'nullable|boolean',
            'warehouse_default_second_hand_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('warehouses', 'id')->where('parent_id', parentId())->where('stock_condition', 'second_hand'),
            ],
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->messages()->first())->with('tab', 'warehouse_settings')->withInput();
        }

        \DB::insert(
            'INSERT INTO settings (`value`, `name`, `parent_id`) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [(string) ($request->input($key) ?? \App\Services\StockRequisitionE2eService::DEFAULT_EXECUTIVE_THRESHOLD), $key, parentId()]
        );

        if ($request->has('warehouse_pre_reorder_multiplier')) {
            \App\Models\GeneralSetting::updateOrCreate(
                ['parent_id' => parentId()],
                ['warehouse_pre_reorder_multiplier' => \App\Support\WarehousePolicySettings::normalizePreReorderMultiplier($request->input('warehouse_pre_reorder_multiplier'))]
            );
        }

        if ($request->has('warehouse_default_second_hand_id')) {
            \App\Models\GeneralSetting::updateOrCreate(
                ['parent_id' => parentId()],
                ['warehouse_default_second_hand_id' => $request->input('warehouse_default_second_hand_id') ?: null]
            );
        }

        // Feedback #27/#28: เพดานหักค่าเบิกอุปกรณ์ และการแจ้ง HR ของใบเบิกอุปกรณ์หน้างาน
        $policy = $request->only(['requisition_deduction_weekly_cap', 'requisition_deduction_monthly_cap']);
        if ($request->has('notify_hr_on_site_requisition')) {
            $policy['notify_hr_on_site_requisition'] = $request->boolean('notify_hr_on_site_requisition');
        }
        if ($policy !== []) {
            \App\Models\GeneralSetting::updateOrCreate(['parent_id' => parentId()], $policy);
        }

        return redirect()->back()
            ->with('success', __('บันทึกการตั้งค่าคลังแล้ว'))
            ->with('tab', 'warehouse_settings');
    }

    public static function canManageQuotationApprovalSettings(?User $user): bool
    {
        return $user !== null
            && ($user->can('manage general settings') || \App\Services\Marketing\MarketingWorkflowLogService::isExecutive($user));
    }

    public function marketingData(Request $request)
    {
        $user = \Auth::user();
        if (
            !$user
            || (
                !$user->can('manage general settings')
                && !$user->can('manage marketing pipeline')
                && !$user->can('manage marketing dashboard')
                && !self::canManageQuotationApprovalSettings($user)
            )
        ) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'marketing_stale_deal_days' => 'required|integer|min:1|max:365',
            'marketing_event_reminder_days' => 'nullable|integer|min:1|max:180',
            'marketing_quotation_executive_threshold' => 'nullable|numeric|min:0|max:9999999999',
            'quotation_complete_stamp_enabled' => 'nullable|boolean',
            'quotation_complete_stamp_text' => 'nullable|string|max:60',
            'quotation_complete_stamp_subtext' => 'nullable|string|max:60',
            'quotation_complete_stamp_image' => 'nullable|file|mimes:png|max:2048',
            'remove_quotation_complete_stamp_image' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->messages()->first())->with('tab', 'marketing_settings');
        }

        $values = ['marketing_stale_deal_days' => (string) ((int) $request->marketing_stale_deal_days)];
        if ($request->filled('marketing_event_reminder_days')) {
            $values['marketing_event_reminder_days'] = (string) ((int) $request->marketing_event_reminder_days);
        }
        // วงเงินอนุมัติและตราประทับมีผลกับการอนุมัติเอกสาร จึงแก้ได้เฉพาะผู้บริหารหรือผู้ดูแลการตั้งค่า
        if (self::canManageQuotationApprovalSettings($user)) {
            if ($request->has('marketing_quotation_executive_threshold')) {
                $values['marketing_quotation_executive_threshold'] = number_format((float) $request->marketing_quotation_executive_threshold, 2, '.', '');
            }
            foreach (['quotation_complete_stamp_enabled', 'quotation_complete_stamp_text', 'quotation_complete_stamp_subtext'] as $name) {
                if ($request->has($name)) {
                    $values[$name] = (string) $request->input($name);
                }
            }
            $oldImage = (string) \DB::table('settings')->where('parent_id', parentId())->where('name', 'quotation_complete_stamp_image')->value('value');
            if ($request->hasFile('quotation_complete_stamp_image')) {
                $values['quotation_complete_stamp_image'] = $request->file('quotation_complete_stamp_image')->store('upload/stamps', 'public');
            } elseif ($request->boolean('remove_quotation_complete_stamp_image')) {
                $values['quotation_complete_stamp_image'] = '';
            }
            if (isset($values['quotation_complete_stamp_image']) && str_starts_with($oldImage, 'upload/stamps/')) {
                \Storage::disk('public')->delete($oldImage);
            }
        } elseif ($request->hasAny(['marketing_quotation_executive_threshold', 'quotation_complete_stamp_enabled', 'quotation_complete_stamp_text'])) {
            return redirect()->back()->with('error', __('เฉพาะผู้บริหารหรือผู้ดูแลการตั้งค่าเท่านั้นที่แก้วงเงินอนุมัติและตราประทับได้'))->with('tab', 'marketing_settings');
        }

        foreach ($values as $name => $value) {
            \DB::insert(
                'INSERT INTO settings (`value`, `name`, `parent_id`) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                [$value, $name, parentId()]
            );
        }

        return redirect()->back()
            ->with('success', __('Marketing settings updated successfully.'))
            ->with('tab', 'marketing_settings');
    }
}
