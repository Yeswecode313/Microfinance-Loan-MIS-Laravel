<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="centre_id" class="block text-sm font-medium text-gray-700">Centre</label>
    <select name="centre_id" id="centre_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a centre</option>
        @foreach($centres as $centre)<option value="{{{{ $centre->id }}}}" @selected(old('centre_id', $collectionSheet->centre_id ?? request('centre_id')) == $centre->id)>{{{{ $centre->name }}}} ({{{{ $centre->branch->name ?? '' }}}})</option>@endforeach
    </select>
    @error('centre_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="collection_date" class="block text-sm font-medium text-gray-700">Collection Date</label>
    <input type="date" name="collection_date" id="collection_date" value="{{ old('collection_date', $collectionSheet->collection_date ?? date('Y-m-d')) }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('collection_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="prepared_by" class="block text-sm font-medium text-gray-700">Prepared By</label>
    <input type="text" name="prepared_by" id="prepared_by" value="{{ old('prepared_by', $collectionSheet->prepared_by ?? auth()->user()->name ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('prepared_by') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
</div>