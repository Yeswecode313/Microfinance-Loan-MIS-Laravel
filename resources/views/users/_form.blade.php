<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
    <input type="text" name="name" id="name" value="{{ old('name', $user->name ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
    <input type="email" name="email" id="email" value="{{ old('email', $user->email ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
    <select name="role" id="role" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        @foreach(['admin','branch_manager','field_officer','auditor','viewer'] as $r)<option value="{{{{ $r }}}}" @selected(old('role', $user->role ?? 'viewer') == $r)>{{{{ ucfirst(str_replace('_', ' ', $r)) }}}}</option>@endforeach
    </select>
    @error('role') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="branch_id" class="block text-sm font-medium text-gray-700">Branch</label>
    <select name="branch_id" id="branch_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Head office (no branch)</option>
        @foreach($branches as $branch)<option value="{{{{ $branch->id }}}}" @selected(old('branch_id', $user->branch_id ?? '') == $branch->id)>{{{{ $branch->name }}}} ({{{{ $branch->code }}}})</option>@endforeach
    </select>
    @error('branch_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
    <input type="password" name="password" id="password" value="{{ old('password', ) }}" required placeholder="Leave blank to keep the current password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm Password</label>
    <input type="password" name="password_confirmation" id="password_confirmation" value="{{ old('password_confirmation', ) }}"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('password_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
</div>