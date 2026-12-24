@props(['summary', 'previous', 'next', 'size'])
<footer>
    <span id="{{ $summary }}" aria-live="polite"></span>
    <label>Rows per page
        <select id="{{ $size }}">
            @foreach ([10, 20, 50, 100] as $limit)
                <option value="{{ $limit }}">{{ $limit }}</option>
            @endforeach
        </select>
    </label>
    <button id="{{ $previous }}" disabled>Previous</button>
    <button id="{{ $next }}" disabled>Next</button>
</footer>
