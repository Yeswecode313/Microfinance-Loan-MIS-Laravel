<form method="POST" action="{{ route('members.kyc-documents.store', $member) }}" class="mt-4 space-y-4">
    @csrf
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div>
            <label for="doc_type" class="block text-sm font-medium text-gray-700">Document Type</label>
            <select name="doc_type" id="doc_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
                <option value="">Select type</option>
                @foreach(['NID', 'Photo', 'Utility Bill'] as $t)
                    <option value="{{ $t }}" @selected(old('doc_type') == $t)>{{ $t }}</option>
                @endforeach
            </select>
            @error('doc_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="doc_ref" class="block text-sm font-medium text-gray-700">Document Reference</label>
            <input type="text" name="doc_ref" id="doc_ref" value="{{ old('doc_ref') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
            @error('doc_ref') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="verified_at" class="block text-sm font-medium text-gray-700">Verified Date</label>
            <input type="date" name="verified_at" id="verified_at" value="{{ old('verified_at') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
            @error('verified_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Add KYC Document</button>
</form>
