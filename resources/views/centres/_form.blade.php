<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="branch_id" class="block text-sm font-medium text-gray-700">Branch</label>
    <select name="branch_id" id="branch_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a branch</option>
        @foreach($branches as $branch)<option value="{{{{ $branch->id }}}}" @selected(old('branch_id', $centre->branch_id ?? '') == $branch->id)>{{{{ $branch->name }}}} ({{{{ $branch->code }}}})</option>@endforeach
    </select>
    @error('branch_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="name" class="block text-sm font-medium text-gray-700">Centre Name</label>
    <input type="text" name="name" id="name" value="{{ old('name', $centre->name ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="code" class="block text-sm font-medium text-gray-700">Centre Code</label>
    <input type="text" name="code" id="code" value="{{ old('code', $centre->code ?? '') }}" required placeholder="e.g. DHA-01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="meeting_day" class="block text-sm font-medium text-gray-700">Meeting Day</label>
    <select name="meeting_day" id="meeting_day" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a day</option>
        @foreach(['Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'] as $day)<option value="{{{{ $day }}}}" @selected(old('meeting_day', $centre->meeting_day ?? '') == $day)>{{{{ $day }}}}</option>@endforeach
    </select>
    @error('meeting_day') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="meeting_time" class="block text-sm font-medium text-gray-700">Meeting Time</label>
    <input type="time" name="meeting_time" id="meeting_time" value="{{ old('meeting_time', $centre->meeting_time ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('meeting_time') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
</div>