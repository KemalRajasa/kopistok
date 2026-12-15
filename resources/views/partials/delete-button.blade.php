{{-- Expects $action (URL) and $confirm (question shown before deleting). --}}
<form method="POST" action="{{ $action }}" class="d-inline" onsubmit="return confirm(@js($confirm))">
    @csrf @method('DELETE')
    <button class="btn btn-sm btn-outline-danger">Delete</button>
</form>
