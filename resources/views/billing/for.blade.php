@if (auth()->user()->role === 'parent')
    <label>For
        <select name="for" required>
            @foreach (auth()->user()->children as $child) <option value="{{ $child->id }}">{{ $child->name }}</option> @endforeach
        </select>
    </label>
@endif
