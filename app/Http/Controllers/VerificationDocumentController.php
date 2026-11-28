<?php

namespace App\Http\Controllers;

use App\Models\Vendor\ShopDocument;
use Illuminate\Support\Facades\Storage;

class VerificationDocumentController extends Controller
{
    public function adminDownload($id)
    {
        $admin = auth('admin')->user();

        abort_unless(
            $admin && $admin->can('approve_vendors'),
            403
        );

        $document = ShopDocument::findOrFail($id);

        return $this->download($document);
    }

    public function vendorDownload($id)
    {
        $vendor = auth('vendor')->user();

        abort_unless(
            $vendor &&
                $vendor->is_owner &&
                $vendor->is_active &&
                $vendor->shop &&
                $vendor->shop->account_status !== 'suspended',
            403
        );

        $document = ShopDocument::where(
            'shop_id',
            $vendor->shop_id
        )->findOrFail($id);

        return $this->download($document);
    }

    private function download(ShopDocument $document)
    {
        $disk = Storage::disk('verification');

        abort_unless(
            $document->document_path &&
                $disk->exists($document->document_path),
            404,
            'Document not found.'
        );

        return $disk->download(
            $document->document_path,
            basename($document->document_path),
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
