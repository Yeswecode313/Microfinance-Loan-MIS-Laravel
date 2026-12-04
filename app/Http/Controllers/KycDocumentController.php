<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\KycDocument;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KycDocumentController extends Controller
{
    public function store(Request $request, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);

        $data = $request->validate([
            'doc_type' => ['required', 'string', 'max:100'],
            'doc_ref' => ['required', 'string', 'max:255'],
            'document_file' => ['nullable', 'file', 'max:5120'],
            'verified_at' => ['nullable', 'date'],
        ]);

        $filePath = null;
        if ($request->hasFile('document_file')) {
            // Optional upload, stored under storage/app/kyc/ when provided.
            $filePath = $request->file('document_file')->store('kyc');
        }

        $member->kycDocuments()->create([
            'doc_type' => $data['doc_type'],
            'doc_ref' => $data['doc_ref'],
            'file_path' => $filePath,
            'verified_at' => $data['verified_at'] ?? null,
        ]);

        return redirect()->route('members.show', $member)
            ->with('success', 'KYC document added successfully.');
    }

    public function destroy(Member $member, KycDocument $kycDocument): RedirectResponse
    {
        $this->authorize('update', $member);

        abort_unless($kycDocument->member_id === $member->id, 404);

        $kycDocument->delete();

        return redirect()->route('members.show', $member)
            ->with('success', 'KYC document deleted successfully.');
    }
}
