<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Document;
use App\Services\ActivityLogger;
use App\Services\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /**
     * Allowed file extensions and types.
     */
    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];

    /**
     * Display a listing of documents for the active/selected company.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        // Allow explicit company switching if requested and authorized
        if ($request->filled('company_id')) {
            $reqId = $request->integer('company_id');
            abort_if(! $user->hasCompanyAccess($reqId), 403, 'Unauthorized company access.');
            CompanyContext::setSelectedCompanyId($reqId, $user);
        }

        $accessibleCompanies = CompanyContext::getAccessibleCompanies($user);
        $companyId = CompanyContext::getSelectedCompanyId($user);
        $selectedCompany = $companyId ? $accessibleCompanies->firstWhere('id', $companyId) : null;

        // Statistics scoped strictly to active company
        $stats = [
            'total_documents' => 0,
            'pdf_count' => 0,
            'word_count' => 0,
            'excel_count' => 0,
            'image_count' => 0,
            'total_size' => 0,
        ];

        if ($companyId) {
            $baseQuery = Document::where('company_id', $companyId);

            $stats['total_documents'] = (clone $baseQuery)->count();
            $stats['pdf_count'] = (clone $baseQuery)->where('file_type', 'pdf')->count();
            $stats['word_count'] = (clone $baseQuery)->whereIn('file_type', ['doc', 'docx'])->count();
            $stats['excel_count'] = (clone $baseQuery)->whereIn('file_type', ['xls', 'xlsx'])->count();
            $stats['image_count'] = (clone $baseQuery)->whereIn('file_type', ['jpg', 'jpeg', 'png'])->count();
            $stats['total_size'] = (int) (clone $baseQuery)->sum('file_size');
        }

        // Filtered document listing
        $documents = Document::with(['creator', 'company'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->search);
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('original_filename', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('file_type'), function ($q) use ($request) {
                $type = strtolower($request->file_type);
                if ($type === 'word') {
                    $q->whereIn('file_type', ['doc', 'docx']);
                } elseif ($type === 'excel') {
                    $q->whereIn('file_type', ['xls', 'xlsx']);
                } elseif ($type === 'image') {
                    $q->whereIn('file_type', ['jpg', 'jpeg', 'png']);
                } elseif (in_array($type, self::ALLOWED_EXTENSIONS, true)) {
                    $q->where('file_type', $type);
                }
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('documents.index', [
            'companies' => $accessibleCompanies,
            'companyId' => $companyId,
            'selectedCompany' => $selectedCompany,
            'documents' => $documents,
            'stats' => $stats,
            'allowedExtensions' => self::ALLOWED_EXTENSIONS,
        ]);
    }

    /**
     * Store a newly uploaded document for the company.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $companyId = $request->filled('company_id')
            ? $request->integer('company_id')
            : CompanyContext::getSelectedCompanyId($user);

        abort_if(! $companyId, 422, 'Please select a company before uploading documents.');
        abort_if(! $user->hasCompanyAccess($companyId), 403, 'Unauthorized company access.');

        $request->validate([
            'name' => 'required|string|max:255',
            'document_file' => [
                'required',
                'file',
                'max:40960', // Max 40MB
                'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
            ],
            'description' => 'nullable|string|max:1000',
        ], [
            'document_file.mimes' => 'Only PDF, Word (.doc, .docx), Excel (.xls, .xlsx), JPG, and PNG files are allowed.',
            'document_file.max' => 'The document must not be greater than 40MB in size.',
        ]);

        $file = $request->file('document_file');
        $extension = strtolower($file->getClientOriginalExtension());
        $originalFilename = $file->getClientOriginalName();
        $fileSize = $file->getSize();
        $mimeType = $file->getClientMimeType();

        // Store file in private company-partitioned directory: documents/{company_id}/{hash}.{ext}
        $storagePath = $file->store("documents/{$companyId}", 'local');

        $document = Document::create([
            'company_id' => $companyId,
            'created_by' => $user->id,
            'name' => trim($request->name),
            'original_filename' => $originalFilename,
            'file_path' => $storagePath,
            'file_type' => $extension,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'description' => $request->filled('description') ? trim($request->description) : null,
        ]);

        ActivityLogger::log(
            'UPLOAD',
            'Document',
            $document->id,
            $companyId,
            null,
            $document->toArray()
        );

        return redirect()
            ->route('documents.index', ['company_id' => $companyId])
            ->with('success', 'Document "'.e($document->name).'" uploaded successfully.');
    }

    /**
     * Download or view the requested document.
     */
    public function download(Request $request, Document $document): StreamedResponse|BinaryFileResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');
        abort_if(! $user->hasCompanyAccess($document->company_id), 403, 'Unauthorized access to this company document.');

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'The requested document file could not be found on storage.');
        }

        ActivityLogger::log(
            'DOWNLOAD',
            'Document',
            $document->id,
            $document->company_id,
            null,
            ['name' => $document->name, 'filename' => $document->original_filename]
        );

        // Download as original filename with proper headers
        return Storage::disk('local')->download(
            $document->file_path,
            $document->original_filename
        );
    }

    /**
     * Delete an existing document.
     */
    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');
        abort_if(! $user->hasCompanyAccess($document->company_id), 403, 'Unauthorized access to this company document.');

        // Delete underlying file if it exists
        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        $oldData = $document->toArray();
        $companyId = $document->company_id;
        $name = $document->name;

        $document->delete();

        ActivityLogger::log(
            'DELETE',
            'Document',
            $document->id,
            $companyId,
            $oldData,
            null
        );

        return redirect()
            ->route('documents.index', ['company_id' => $companyId])
            ->with('success', 'Document "'.e($name).'" deleted successfully.');
    }
}
