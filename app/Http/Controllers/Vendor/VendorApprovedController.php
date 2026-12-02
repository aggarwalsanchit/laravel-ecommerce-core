<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Country;
use App\Models\State;
use App\Models\Vendor\BusinessType;
use App\Models\Category;
use App\Models\Vendor\Shop;
use App\Models\Vendor\ShopTaxInfo;
use App\Models\Vendor\ShopBankInfo;
use App\Models\Vendor\ShopDocument;
use App\Models\Vendor;
use App\Services\ImageCompressionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class VendorApprovedController extends Controller implements HasMiddleware
{
    protected $imageCompressor;

    public function __construct(ImageCompressionService $imageCompressor)
    {
        $this->imageCompressor = $imageCompressor;
    }

    public static function middleware(): array
    {
        return [
            'auth:vendor',

            new Middleware(
                'permission:complete_profile,vendor',
                only: ['showCompleteForm', 'saveTab']
            ),
        ];
    }

    private function onboardingOwner(): Vendor
    {
        $vendor = Auth::guard('vendor')->user();

        abort_unless(
            $vendor &&
                $vendor->is_owner &&
                $vendor->is_active &&
                $vendor->can('complete_profile') &&
                $vendor->shop &&
                in_array(
                    $vendor->shop->account_status,
                    ['pending', 'rejected'],
                    true
                ),
            403,
            'You cannot modify this business application.'
        );

        return $vendor;
    }

    public function showCompleteForm()
    {
        return $this->profileForm($this->onboardingOwner(), false);
    }

    private function profileForm(Vendor $vendor, bool $verifiedProfile)
    {
        $vendor->load([
            'shop.taxInfo',
            'shop.bankInfo',
            'shop.documents',
            'shop.categories'
        ]);

        $shop = $vendor->shop;

        // Get all data for dropdowns
        $countries = Country::orderBy('name')->get();
        $states = State::where('country_id', $shop->shop_country)->orderBy('name')->get();
        $businessTypes = BusinessType::where('is_active', true)->orderBy('name')->get();
        $mainCategories = Category::with([
            'children' => function ($query) {
                $query->where('status', true)
                    ->where('approval_status', 'approved');
            },
            'children.children' => function ($query) {
                $query->where('status', true)
                    ->where('approval_status', 'approved');
            },
        ])
            ->whereNull('parent_id')
            ->where('status', true)
            ->where('approval_status', 'approved')
            ->orderBy('name')
            ->get();

        // Get selected category IDs
        $selectedCategories = $shop->categories->pluck('id')->toArray();

        // Calculate completion percentage
        // Calculate completion percentage for display
        $completion = $this->calculateCompletion($shop);

        $completionPercentage = $completion['percentage'];
        $reviewDocuments = $shop->documents->values();
        $shop->setRelation('documents', $shop->documents->filter(fn($doc) => filled($doc->document_path) && Storage::disk('verification')->exists($doc->document_path)));

        $profileReviews = $verifiedProfile ? \App\Models\Vendor\ShopProfileChange::where('shop_id', $shop->id)->latest('id')->get()->unique('section')->keyBy('section') : collect();
        return view('marketplace.pages.profile.complete', compact('verifiedProfile', 'profileReviews', 'shop', 'vendor', 'completionPercentage', 'countries', 'states', 'businessTypes', 'mainCategories', 'selectedCategories', 'reviewDocuments'));
    }

    public function saveTab(Request $request)
    {
        $vendor = $this->onboardingOwner();

        $request->validate([
            'tab' => 'required|in:personal,shop,tax,bank,documents',
        ]);

        $tab = $request->input('tab');

        // Normalize shop slug before validation
        if ($tab === 'shop') {

            $request->merge([
                'shop_slug' => \Illuminate\Support\Str::slug(
                    $request->input('shop_slug')
                        ?: $request->input('shop_name')
                ),
            ]);
        }

        $rules = $this->getValidationRules($tab);
        $validated = $request->validate($rules);

        try {

            $result = DB::transaction(function () use (
                $vendor,
                $request,
                $tab,
                $validated
            ) {

                // Prevent concurrent approval and profile modification
                $shop = Shop::query()
                    ->lockForUpdate()
                    ->findOrFail($vendor->shop_id);

                abort_unless(
                    in_array(
                        $shop->account_status,
                        ['pending', 'rejected'],
                        true
                    ),
                    403,
                    'This business application cannot be modified.'
                );

                $wasComplete = self::calculateCompletion($shop)['is_ready'];
                switch ($tab) {

                    case 'personal':
                        $this->savePersonalTab($vendor, $request);
                        break;

                    case 'shop':
                        $this->saveShopTab($shop, $request);
                        $this->saveCategoriesTab($shop, $validated);
                        break;

                    case 'tax':
                        $this->saveTaxTab($shop, $request);
                        break;

                    case 'bank':
                        $this->saveBankTab($shop, $request);
                        break;

                    case 'documents':
                        $this->saveDocumentsTab($shop, $request);
                        break;
                }

                // Recalculate mandatory profile completion
                $completion = $this->calculateCompletion($shop);

                $completionPercentage = $completion['percentage'];

                $isComplete = $completion['is_ready'];

                $updates = [
                    'profile_completed' => $completionPercentage,
                    'ready_for_approve' => $isComplete && $completion['documents_verified'],
                ];

                if (
                    $isComplete &&
                    $shop->account_status === 'rejected'
                ) {
                    $updates['account_status'] = 'pending';
                }

                $shop->update($updates);
                if ($isComplete && !$wasComplete) {
                    app(\App\Services\BusinessAlerts::class)->vendorReview((int)$shop->id, 'Business application awaiting review', "Shop #{$shop->id} ({$shop->shop_name}) completed its mandatory business profile.");
                }

                return [
                    'completion_percentage' => $completionPercentage,
                    'is_complete' => $isComplete,
                ];
            });

            return response()->json([
                'success' => true,

                'message' => $result['is_complete']
                    ? 'Mandatory profile completed. Your application has been submitted for document review.'
                    : ucfirst($tab) . ' information saved successfully!',

                'completion_percentage' =>
                $result['completion_percentage'],

                'next_tab' => $this->getNextTab($tab),

                'is_complete' => $result['is_complete'],

                'redirect_url' => $result['is_complete'] && $tab === 'documents'
                    ? route('vendor.dashboard')
                    : null,
            ]);
        } catch (ValidationException $e) {

            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {

            throw $e;
        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Unable to save your information. Please try again.',
            ], 500);
        }
    }

    private function verifiedOwner(): Vendor
    {
        $vendor = Auth::guard('vendor')->user();
        abort_unless($vendor?->is_active && $vendor->is_owner && $vendor->shop?->isVerified() && $vendor->can('manage_store_settings'), 403);
        return $vendor;
    }

    public function verifiedProfile()
    {
        return $this->profileForm($this->verifiedOwner(), true);
    }

    public function saveVerifiedProfile(Request $request)
    {
        $vendor = $this->verifiedOwner();
        $tab = $request->validate(['tab' => 'required|in:personal,shop,tax,bank,documents'])['tab'];
        // Keep established storefront URLs stable when editing shop name.
        if ($tab === 'shop') $request->merge(['shop_slug' => $vendor->shop->shop_slug]);
        $rules = $this->getValidationRules($tab);
        if ($tab === 'tax') {
            $rules['gst_type'] = 'nullable|in:regular,composition,casual,unregistered';
            $rules['gst_registration_date'] = 'nullable|date_format:Y-m-d';
            $rules['business_registration_date'] = 'required|date_format:Y-m-d';
        }
        if (in_array($tab, ['tax', 'bank'], true)) {
            foreach ($rules as $key => $rule) $rules[$key] = 'present|' . $rule . (str_contains($rule, 'string') || str_contains($rule, 'email') ? '|max:255' : '');
        }
        $data = $request->validate($rules);
        $result = DB::transaction(function () use ($vendor, $request, $tab, $data) {
            $shop = Shop::lockForUpdate()->findOrFail($vendor->shop_id);
            $currentVendor = $vendor->fresh();
            abort_unless($shop->isVerified() && $currentVendor?->is_active && $currentVendor->is_owner && (int) $currentVendor->shop_id === (int) $shop->id && $currentVendor->can('manage_store_settings'), 403);
            $message = 'Information saved successfully.';
            switch ($tab) {
                case 'personal': $this->savePersonalTab($currentVendor, $request); break;
                case 'shop':
                    $request->merge(['shop_slug' => $shop->shop_slug]);
                    $this->saveShopTab($shop, $request);
                    $this->saveCategoriesTab($shop, $data);
                    break;
                case 'documents':
                    $this->saveDocumentsTab($shop, $request);
                    $message = 'Documents saved. New uploads await review.';
                    break;
                case 'tax': case 'bank':
                    $message = \App\Models\Vendor\ShopProfileChange::submit($shop, $currentVendor->id, $tab, $data);
                    break;
            }
            $completion = self::calculateCompletion($shop);
            $shop->update(['profile_completed' => $completion['percentage'], 'ready_for_approve' => false]);
            return ['completion_percentage' => $completion['percentage'], 'message' => $message];
        });
        return response()->json($result + ['success' => true, 'is_complete' => false, 'next_tab' => $this->getNextTab($tab), 'redirect_url' => null, 'reload' => true]);
    }

    protected function saveCategoriesTab(
        $shop,
        array $validated
    ): void {

        $selectedIds = $validated['categories'];

        $categories = Category::with('parent.parent')
            ->whereIn('id', $selectedIds)
            ->where('status', true)
            ->where('approval_status', 'approved')
            ->get();

        if ($categories->count() !== count($selectedIds)) {

            throw ValidationException::withMessages([
                'categories' =>
                'One or more selected categories are unavailable.',
            ]);
        }

        $pivotData = [];

        foreach ($categories as $category) {

            $pivotData[$category->id] = [
                'level' => (int) $category->level + 1,

                'parent_category_id' =>
                $category->parent_id,

                'grandparent_category_id' =>
                $category->parent?->parent_id,
            ];
        }

        $shop->categories()->sync($pivotData);
    }

    protected function getValidationRules($tab)
    {
        $rules = [
            'personal' => [
                'name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:20',
                'avatar' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            ],
            'shop' => [
                'shop_name' => 'required|string|max:255',
                'shop_slug' => [
                    'required',
                    'string',
                    'max:255',
                    'alpha_dash:ascii',

                    Rule::unique('shops', 'shop_slug')
                        ->ignore(auth('vendor')->user()->shop_id),
                ],
                'shop_description' => 'nullable|string',
                'shop_logo' => [Rule::requiredIf(fn() => !auth('vendor')->user()->shop->shop_logo || !Storage::disk('public')->exists(auth('vendor')->user()->shop->shop_logo)), 'nullable', 'image', 'mimes:jpeg,png,jpg', 'max:'.\App\Services\MediaSettings::limit(2048).''],
                'shop_banner' => 'nullable|image|mimes:jpeg,png,jpg|max:'.\App\Services\MediaSettings::limit(2048).'',
                'shop_email' => 'required|email',
                'country_id' => 'required|exists:countries,id',
                'shop_phone_code' => 'required|string|max:20',
                'shop_phone' => 'required|string|max:20',
                'shop_whatsapp' => 'nullable|string|max:20',
                'shop_website' => 'nullable|url',
                'business_type' => [
                    'required',
                    Rule::exists('business_types', 'slug')
                        ->where('is_active', true),
                ],
                'shop_address' => 'required|string',
                'shop_city' => 'required|string',

                'state_id' => [
                    'required',
                    'integer',
                    Rule::exists('states', 'id')
                        ->where('country_id', request('country_id')),
                ],
                'shop_postal_code' => 'required|string',
                'accepts_cod' => 'nullable|boolean',
                'categories' => 'required|array|min:1|max:100',

                'categories.*' => [
                    'required',
                    'integer',
                    'distinct',
                    Rule::exists('categories', 'id')
                        ->where('status', true)
                        ->where('approval_status', 'approved'),
                ],
            ],
            'tax' => [
                'gst_number' => 'nullable|string',
                'gst_type' => 'nullable|string',
                'gst_registration_date' => 'nullable|date',
                'pan_number' => 'required|string',
                'pan_holder_name' => 'required|string',
                'vat_number' => 'nullable|string',
                'ein_number' => 'nullable|string',
                'tax_id' => 'nullable|string',
                'business_registration_number' => 'nullable|string',
                'business_license_number' => 'nullable|string',
                'business_registration_date' => 'required|date',
            ],
            'bank' => [
                'account_holder_name' => 'required|string',
                'account_number' => 'required|string',
                'bank_name' => 'required|string',
                'bank_branch' => 'required|string',
                'ifsc_code' => 'required|string',
                'swift_code' => 'nullable|string',
                'routing_number' => 'nullable|string',
                'iban_number' => 'nullable|string',
                'bank_address' => 'required|string',
                'upi_id' => 'nullable|string',
                'paypal_email' => 'nullable|email',
                'stripe_account_id' => 'nullable|string',
                'razorpay_account_id' => 'nullable|string',
            ],
            'documents' => [
                'documents' => [
                    'nullable',
                    'array:pan_card,gst_certificate,cancelled_cheque,bank_statement,business_registration,business_license,address_proof,identity_proof,trade_license,other'
                ],
                'documents.pan_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.gst_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.cancelled_cheque' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.bank_statement' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.business_registration' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.business_license' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.address_proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.identity_proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.trade_license' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'documents.other' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            ],
            'categories' => [
                'categories' => 'required|array|min:1|max:100',

                'categories.*' => [
                    'required',
                    'integer',
                    'distinct',

                    Rule::exists('categories', 'id')
                        ->where('status', true)
                        ->where('approval_status', 'approved'),
                ],
            ],
        ];

        return $rules[$tab] ?? [];
    }

    protected function savePersonalTab($vendor, $request)
    {
        $data = [
            'name' => $request->name,
        ];

        if ($request->has('phone')) {
            $data['phone'] = $request->phone;
        }

        if ($request->hasFile('avatar')) {

            $oldAvatar = $vendor->avatar;

            $compressed = $this->imageCompressor->compress(
                $request->file('avatar'),
                'vendor/avatars',
                200,
                85
            );

            if (!$compressed['success']) {
                throw ValidationException::withMessages([
                    'avatar' => 'Unable to process the profile image.',
                ]);
            }

            $newAvatar =
                'vendor/avatars/' . $compressed['filename'];

            $data['avatar'] = $newAvatar;

            if ($oldAvatar && $oldAvatar !== $newAvatar) {

                DB::afterCommit(function () use ($oldAvatar) {

                    try {
                        Storage::disk('public')->delete($oldAvatar);
                    } catch (\Throwable $e) {
                        report($e);
                    }
                });
            }
        }

        $vendor->update($data);
    }

    protected function saveShopTab($shop, $request)
    {
        $shop->update([
            'shop_name' => $request->shop_name,
            'shop_slug' => $request->shop_slug,
            'shop_description' => $request->shop_description,
            'shop_email' => $request->shop_email,
            'shop_phone' => $request->shop_phone,
            'shop_phone_code' => $request->shop_phone_code,
            'shop_whatsapp' => $request->shop_whatsapp,
            'shop_website' => $request->shop_website,
            'business_type' => $request->business_type,
            'shop_address' => $request->shop_address,
            'shop_city' => $request->shop_city,
            'shop_state' => $request->state_id,
            'shop_country' => $request->country_id,
            'shop_postal_code' => $request->shop_postal_code,
            'accepts_cod' => $request->boolean('accepts_cod'),
        ]);

        // Shop logo
        if ($request->hasFile('shop_logo')) {

            $this->saveShopImage(
                $shop,
                $request->file('shop_logo'),
                'shop_logo',
                'shop/logos',
                300
            );
        }

        // Shop banner
        if ($request->hasFile('shop_banner')) {

            $this->saveShopImage(
                $shop,
                $request->file('shop_banner'),
                'shop_banner',
                'shop/banners',
                1200
            );
        }
    }

    protected function saveShopImage(
        $shop,
        $file,
        string $column,
        string $directory,
        int $width
    ): void {

        $oldPath = $shop->{$column};

        $compressed = $this->imageCompressor->compress(
            $file,
            $directory,
            $width,
            85
        );

        if (!$compressed['success']) {

            throw ValidationException::withMessages([
                $column => 'Unable to process the uploaded image.',
            ]);
        }

        $newPath =
            $directory . '/' . $compressed['filename'];

        $shop->update([
            $column => $newPath,
        ]);

        if ($oldPath && $oldPath !== $newPath) {

            DB::afterCommit(function () use ($oldPath) {

                try {

                    Storage::disk('public')->delete($oldPath);
                } catch (\Throwable $e) {

                    report($e);
                }
            });
        }
    }

    protected function saveTaxTab($shop, $request)
    {
        ShopTaxInfo::updateOrCreate(
            ['shop_id' => $shop->id],
            [
                'gst_number' => $request->gst_number,
                'gst_type' => $request->gst_type,
                'gst_registration_date' => $request->gst_registration_date,
                'pan_number' => $request->pan_number,
                'pan_holder_name' => $request->pan_holder_name,
                'vat_number' => $request->vat_number,
                'ein_number' => $request->ein_number,
                'tax_id' => $request->tax_id,
                'business_registration_number' => $request->business_registration_number,
                'business_license_number' => $request->business_license_number,
                'business_registration_date' => $request->business_registration_date,
            ]
        );
    }

    protected function saveBankTab($shop, $request)
    {
        ShopBankInfo::updateOrCreate(
            ['shop_id' => $shop->id],
            [
                'account_holder_name' => $request->account_holder_name,
                'account_number' => $request->account_number,
                'bank_name' => $request->bank_name,
                'bank_branch' => $request->bank_branch,
                'ifsc_code' => $request->ifsc_code,
                'swift_code' => $request->swift_code,
                'routing_number' => $request->routing_number,
                'iban_number' => $request->iban_number,
                'bank_address' => $request->bank_address,
                'upi_id' => $request->upi_id,
                'paypal_email' => $request->paypal_email,
                'stripe_account_id' => $request->stripe_account_id,
                'razorpay_account_id' => $request->razorpay_account_id,
            ]
        );
    }

    protected function saveDocumentsTab($shop, $request)
    {
        $files = $request->file('documents', []);
        $submitted = [];

        $allowedTypes = [
            'pan_card',
            'gst_certificate',
            'cancelled_cheque',
            'bank_statement',
            'business_registration',
            'business_license',
            'address_proof',
            'identity_proof',
            'trade_license',
            'other',
        ];

        // Preflight every upload before writing any files. The caller holds the shop lock.
        foreach ($files as $type => $file) {
            if (in_array($type, $allowedTypes, true) && ShopDocument::where('shop_id', $shop->id)->where('document_type', $this->mapDocumentType($type))->where('verification_status', 'verified')->exists()) {
                throw ValidationException::withMessages(['documents.' . $type => 'Accepted documents are locked and cannot be replaced.']);
            }
        }

        foreach ($files as $type => $file) {

            if (!in_array($type, $allowedTypes, true)) {

                throw ValidationException::withMessages([
                    'documents' => 'Invalid document type.',
                ]);
            }

            $documentType = $this->mapDocumentType($type);

            $oldDocument = ShopDocument::where(
                'shop_id',
                $shop->id
            )->where(
                'document_type',
                $documentType
            )->first();

            $oldPath = $oldDocument?->document_path;

            $path = $file->store(
                'shops/' . $shop->id,
                'verification'
            );

            if (!$path) {
                throw new \RuntimeException(
                    'Unable to store verification document.'
                );
            }

            try {

                ShopDocument::updateOrCreate(
                    [
                        'shop_id' => $shop->id,
                        'document_type' => $documentType,
                    ],
                    [
                        'document_name' => ucwords(
                            str_replace('_', ' ', $type)
                        ),
                        'document_path' => $path,
                        'verification_status' => 'pending',
                        'reviewed_at' => null,
                        'reviewed_by' => null,
                        'review_notes' => null,
                    ]
                );
            } catch (\Throwable $e) {

                Storage::disk('verification')->delete($path);

                throw $e;
            }

            $submitted[] = ucwords(str_replace('_', ' ', $type));
            if ($oldPath && $oldPath !== $path) {

                DB::afterCommit(function () use ($oldPath) {

                    try {

                        Storage::disk('verification')->delete($oldPath);
                    } catch (\Throwable $e) {

                        report($e);
                    }
                });
            }
        }
        if ($submitted !== []) {
            app(\App\Services\BusinessAlerts::class)->vendorReview((int)$shop->id, 'Documents awaiting review', "Shop #{$shop->id} ({$shop->shop_name}) submitted: " . implode(', ', $submitted) . '.');
        }
    }

    protected function getNextTab($currentTab)
    {
        $tabs = [
            'personal',
            'shop',
            'tax',
            'bank',
            'documents',
        ];

        $currentIndex = array_search(
            $currentTab,
            $tabs,
            true
        );

        if (
            $currentIndex !== false &&
            isset($tabs[$currentIndex + 1])
        ) {
            return $tabs[$currentIndex + 1];
        }

        return null;
    }

    protected function mapDocumentType($type)
    {
        $mapping = [
            'pan_card' => 'pan_card',
            'gst_certificate' => 'gst_certificate',
            'cancelled_cheque' => 'cancelled_cheque',
            'bank_statement' => 'bank_statement',
            'business_registration' => 'business_registration',
            'business_license' => 'business_license',
            'address_proof' => 'address_proof',
            'identity_proof' => 'identity_proof',
            'trade_license' => 'trade_license',
            'other' => 'other',
        ];

        return $mapping[$type] ?? 'other';
    }

    /**
     * Calculate completion percentage based on mandatory fields only (70% total)
     * 70% of 100 = 70 total points from mandatory fields
     * Each mandatory field is worth 1 point
     */
    public static function calculateCompletion($shop): array
    {
        $shop->load([
            'owner',
            'taxInfo',
            'bankInfo',
            'documents',
            'categories',
        ]);

        $owner = $shop->owner;
        $tax = $shop->taxInfo;
        $bank = $shop->bankInfo;

        $documentTypes = $shop->documents
            ->filter(
                fn($document) =>
                filled($document->document_path) &&
                    Storage::disk('verification')
                    ->exists($document->document_path)
            )
            ->pluck('document_type')
            ->all();

        // Mandatory fields: 70%
        $mandatory = [

            // Personal information
            'owner_name' => filled($owner?->name),
            'owner_email' => filled($owner?->email),

            // Shop information
            'shop_name' => filled($shop->shop_name),
            'shop_logo' => filled($shop->shop_logo)
                && Storage::disk('public')->exists($shop->shop_logo),

            'shop_email' => filled($shop->shop_email),
            'shop_phone_code' => filled($shop->shop_phone_code),
            'shop_phone' => filled($shop->shop_phone),
            'business_type' => filled($shop->business_type),
            'shop_address' => filled($shop->shop_address),
            'shop_city' => filled($shop->shop_city),
            'shop_state' => filled($shop->shop_state),
            'shop_country' => filled($shop->shop_country),
            'shop_postal_code' => filled($shop->shop_postal_code),
            'categories' => $shop->categories->isNotEmpty(),

            // Tax information
            'pan_number' => filled($tax?->pan_number),
            'pan_holder_name' => filled($tax?->pan_holder_name),
            'business_registration_date' =>
            filled($tax?->business_registration_date),

            // Bank information
            'account_holder_name' => filled($bank?->account_holder_name),
            'account_number' => filled($bank?->account_number),
            'bank_name' => filled($bank?->bank_name),
            'bank_branch' => filled($bank?->bank_branch),
            'ifsc_code' => filled($bank?->ifsc_code),
            'bank_address' => filled($bank?->bank_address),

            // Mandatory documents
            'pan_card' =>
            in_array('pan_card', $documentTypes, true),

            'cancelled_cheque' =>
            in_array('cancelled_cheque', $documentTypes, true),

            'bank_statement' =>
            in_array('bank_statement', $documentTypes, true),

            'address_proof' =>
            in_array('address_proof', $documentTypes, true),

            'identity_proof' =>
            in_array('identity_proof', $documentTypes, true),
        ];

        // Optional fields: 30%
        $optional = [

            // Shop information
            filled($shop->shop_description),
            filled($shop->shop_banner)
                && Storage::disk('public')->exists($shop->shop_banner),
            filled($shop->shop_whatsapp),
            filled($shop->shop_website),

            // Tax information
            filled($tax?->gst_number),
            filled($tax?->gst_type),
            filled($tax?->gst_registration_date),
            filled($tax?->vat_number),
            filled($tax?->ein_number),
            filled($tax?->tax_id),
            filled($tax?->business_registration_number),
            filled($tax?->business_license_number),

            // Bank information
            filled($bank?->swift_code),
            filled($bank?->routing_number),
            filled($bank?->iban_number),
            filled($bank?->upi_id),
            filled($bank?->paypal_email),
            filled($bank?->stripe_account_id),
            filled($bank?->razorpay_account_id),

            // Optional documents
            in_array('gst_certificate', $documentTypes, true),
            in_array('business_registration', $documentTypes, true),
            in_array('business_license', $documentTypes, true),
            in_array('trade_license', $documentTypes, true),
            in_array('other', $documentTypes, true),
        ];

        $mandatoryCompleted = count(array_filter($mandatory));
        $optionalCompleted = count(array_filter($optional));

        $mandatoryPercentage = (int) floor(
            ($mandatoryCompleted / count($mandatory)) * 70
        );

        $optionalPercentage = (int) floor(
            ($optionalCompleted / count($optional)) * 30
        );

        $isReady = $mandatoryCompleted === count($mandatory);

        return [
            'percentage' => $mandatoryPercentage + $optionalPercentage,

            'mandatory_percentage' => $mandatoryPercentage,

            'optional_percentage' => $optionalPercentage,

            'is_ready' => $isReady,
            'documents_verified' => $shop->documents->isNotEmpty()
                && $shop->documents->every(fn($doc) => $doc->verification_status === 'verified'
                    && filled($doc->document_path) && Storage::disk('verification')->exists($doc->document_path)),

            'missing_fields' => array_keys(
                array_filter($mandatory, fn($value) => !$value)
            ),
        ];
    }
}
